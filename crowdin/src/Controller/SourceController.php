<?php

namespace App\Controller;

use App\Entity\Source;
use App\Entity\Project;
use App\Form\SourceType;
use App\Entity\Translation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SourceController extends AbstractController
{
    #[Route('/project/{id}/source/new', name: 'app_source_new')]
    public function new(Request $request, EntityManagerInterface $em, Project $project): Response
    {
        $source = new Source();
        $form = $this->createForm(SourceType::class, $source);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $source->setProject($project);
            $em->persist($source);
            $em->flush();

            $this->addFlash('success', 'Source ajoutée au projet !');
            return $this->redirectToRoute('app_project_index');
        }

        return $this->render('source/new.html.twig', [
            'form' => $form->createView(),
            'project' => $project,
        ]);
    }

    #[Route('/project/{id}/source/import', name: 'app_source_import')]
    public function import(Request $request, EntityManagerInterface $em, Project $project): Response
    {
        if ($request->isMethod('POST')) {
            /** @var UploadedFile $file */
            $file = $request->files->get('csv_file');

            if ($file && $file->getClientOriginalExtension() === 'csv') {
                if (($handle = fopen($file->getPathname(), 'r')) !== false) {
                    while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                        [$sourceKey, $content] = $data;

                        $source = new Source();
                        $source->setProject($project);
                        $source->setSourceKey($sourceKey);
                        $source->setContent($content);

                        $em->persist($source);
                    }
                    fclose($handle);
                    $em->flush();

                    $this->addFlash('success', 'Sources importées depuis le CSV !');
                    return $this->redirectToRoute('app_project_index');
                }
            }
        }

        // si pas encore de fichier envoyé, on affiche le formulaire
        return $this->render('source/import.html.twig', [
            'project' => $project,
        ]);
    }
    #[Route('/project/{id}/source/export', name: 'app_source_export')]
    public function export(Project $project, EntityManagerInterface $em): Response
    {
        $translations = $em->getRepository(Translation::class)
            ->createQueryBuilder('t')
            ->join('t.source', 's')
            ->where('s.project = :project')
            ->setParameter('project', $project)
            ->getQuery()
            ->getResult();

        $response = new StreamedResponse(function () use ($translations) {
            $handle = fopen('php://output', 'w+');

            // entêtes CSV
            fputcsv($handle, ['name', 'text', 'lang']);

            foreach ($translations as $translation) {
                fputcsv($handle, [
                    $translation->getSource()->getSourceKey(),
                    $translation->getTranslatedContent(),
                    $translation->getTargetLanguage(),
                ]);
            }

            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv; charset=utf-8');
        $response->headers->set('Content-Disposition', 'attachment; filename="export.csv"');

        return $response;
    }
}
