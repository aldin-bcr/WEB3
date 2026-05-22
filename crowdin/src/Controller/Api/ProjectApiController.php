<?php

namespace App\Controller\Api;

use App\Entity\Project;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/projects', name: 'api_projects_')]
class ProjectApiController extends AbstractController
{
    #[Route('', name: 'index', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function index(ProjectRepository $projectRepository): JsonResponse
    {
        $projects = $projectRepository->findAll();

        $data = [];
        foreach ($projects as $project) {
            $data[] = [
                'id' => $project->getId(),
                'name' => $project->getName(),
                'sourceLanguage' => $project->getSourceLanguage(),
                'targetLanguages' => $project->getTargetLanguages(),
                'isLocked' => $project->isLocked(),
                'createdAt' => $project->getCreatedAt()?->format('Y-m-d H:i:s'),
            ];
        }

        return $this->json($data);
    }

    #[Route('', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!$data) {
            return $this->json(['error' => 'Invalid JSON'], 400);
        }

        $project = new Project();
        $project->setName($data['name'] ?? 'Sans titre');
        $project->setSourceLanguage($data['sourceLanguage'] ?? 'en');
        $project->setTargetLanguages($data['targetLanguages'] ?? ['fr']);
        $project->setCreatedAt(new \DateTimeImmutable());
        if (!$this->getUser()) {
            return $this->json(['error' => 'Unauthenticated'], 401);
        }

        $em->persist($project);
        $em->flush();

        return $this->json([
            'status' => 'created',
            'id' => $project->getId(),
            'name' => $project->getName(),
        ], 201);
    }

    #[Route('/{id}', name: 'show', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function show(Project $project): JsonResponse
    {
        $sources = [];
        foreach ($project->getSources() as $source) {
            $sources[] = [
                'id' => $source->getId(),
                'key' => $source->getSourceKey(),
                'content' => $source->getContent(),
                'translations' => array_map(fn($t) => [
                    'id' => $t->getId(),
                    'language' => $t->getTargetLanguage(),
                    'text' => $t->getTranslatedContent(),
                    'translator' => $t->getTranslator()?->getUsername(),
                ], $source->getTranslations()->toArray())
            ];
        }

        $messages = [];
        foreach ($project->getMessages() as $message) {
            $messages[] = [
                'id' => $message->getId(),
                'author' => $message->getUser()?->getUsername(),
                'content' => $message->getContent(),
                'createdAt' => $message->getCreatedAt()?->format('Y-m-d H:i:s'),
            ];
        }

        return $this->json([
            'id' => $project->getId(),
            'name' => $project->getName(),
            'sourceLanguage' => $project->getSourceLanguage(),
            'targetLanguages' => $project->getTargetLanguages(),
            'isLocked' => $project->isLocked(),
            'createdAt' => $project->getCreatedAt()?->format('Y-m-d H:i:s'),
            'sources' => $sources,
            'messages' => $messages,
        ]);
    }
}
