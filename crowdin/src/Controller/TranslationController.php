<?php

namespace App\Controller;

use App\Entity\Source;
use App\Entity\Project;
use App\Entity\Translation;
use App\Form\TranslationType;
use App\Repository\TranslationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class TranslationController extends AbstractController
{
    #[Route('/translate', name: 'app_translation_dashboard')]
    public function index(EntityManagerInterface $em): Response
    {
        $user = $this->getUser();

        if (!$user) {
            throw $this->createAccessDeniedException('Utilisateur non connecté.');
        }

        $userLanguages = $user->getLanguages(); // ex: ['fr', 'en']

        $qb = $em->getRepository(Project::class)->createQueryBuilder('p');

        // Exclure les projets de l'utilisateur connecté
        $qb->where('p.user != :user')
            ->setParameter('user', $user);

        $projects = $qb->getQuery()->getResult();

        // ⚠️ Filtrage côté PHP si logique trop complexe pour DQL
        $filteredProjects = array_filter($projects, function (Project $project) use ($userLanguages) {
            return in_array($project->getSourceLanguage(), $userLanguages)
                && count(array_intersect($project->getTargetLanguages(), $userLanguages)) > 0;
        });

        return $this->render('translation/index.html.twig', [
            'projects' => $filteredProjects,
        ]);
    }

    #[Route('/source/{id}/translate', name: 'app_translation_new')]
    public function new(
        Request $request,
        Source $source,
        EntityManagerInterface $em,
        MailerInterface $mailer,
        TranslationRepository $translationRepository
    ): Response {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $user = $this->getUser();
        $userLanguages = $user->getLanguages();

        $project = $source->getProject();
        $sourceLang = $project->getSourceLanguage();
        $targetLangs = $project->getTargetLanguages();

        // ⚠️ Vérifie si l'utilisateur peut traduire cette source
        if (!in_array($sourceLang, $userLanguages) || empty(array_intersect($targetLangs, $userLanguages))) {
            throw $this->createAccessDeniedException('Vous ne pouvez pas traduire ce projet : langues non compatibles.');
        }

        $translation = new Translation();
        $translation->setSource($source);
        $translation->setContent($source->getContent());

        $form = $this->createForm(TranslationType::class, $translation, [
            'languages' => array_values(array_intersect($targetLangs, $userLanguages)), // ne proposer que les langues valides
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $translation->setTranslator($user);
            $em->persist($translation);
            $em->flush();

            // ✅ Vérifier progression avec le repository
            $progress = $translationRepository->getProgress($project);

            if ($progress === 100) {
                $owner = $project->getUser();
                if ($owner && $owner->getEmail()) {
                    $email = (new Email())
                        ->from('no-reply@crowdin.local')
                        ->to($owner->getEmail())
                        ->subject("🎉 Ton projet est traduit à 100% : " . $project->getName())
                        ->html("
                            <p>Félicitations 🎉 ! Toutes les sources du projet <b>{$project->getName()}</b> sont traduites.</p>
                            <p><a href='http://127.0.0.1:8000/project/{$project->getId()}'>Voir le projet</a></p>
                        ");
                    $mailer->send($email);
                }
            }

            $this->addFlash('success', 'Traduction enregistrée !');
            return $this->redirectToRoute('app_project_index', ['id' => $project->getId()]);
        }

        return $this->render('translation/new.html.twig', [
            'form' => $form->createView(),
            'source' => $source,
        ]);
    }
}
