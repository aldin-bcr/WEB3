<?php

namespace App\Controller\Api;

use App\Entity\Source;
use App\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/sources', name: 'api_sources_')]
class SourceApiController extends AbstractController
{
    #[Route('/project/{id}', name: 'list_by_project', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function listByProject(Project $project = null): JsonResponse
    {
        if (!$project) {
            return $this->json(['error' => 'Projet non trouvé'], 404);
        }

        $sources = $project->getSources()->map(fn(Source $s) => [
            'id' => $s->getId(),
            'key' => $s->getSourceKey(),
            'content' => $s->getContent(),
        ])->toArray();

        return $this->json($sources);
    }

    #[Route('/project/{id}', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Project $project = null, Request $request, EntityManagerInterface $em): JsonResponse
    {
        if (!$project) {
            return $this->json(['error' => 'Projet non trouvé'], 404);
        }

        if ($project->getUser()?->getId() !== $this->getUser()?->getId()) {
            return $this->json(['error' => 'Accès interdit'], 403);
        }

        $data = json_decode($request->getContent(), true);

        if (!isset($data['key'], $data['content'])) {
            return $this->json(['error' => 'Paramètres invalides'], 400);
        }

        $source = new Source();
        $source->setSourceKey($data['key']);
        $source->setContent($data['content']);
        $source->setProject($project);

        $em->persist($source);
        $em->flush();

        return $this->json(['success' => true, 'id' => $source->getId()], 201);
    }
}
