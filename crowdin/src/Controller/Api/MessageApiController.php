<?php

namespace App\Controller\Api;

use App\Entity\Message;
use App\Entity\Project;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/messages', name: 'api_messages_')]
class MessageApiController extends AbstractController
{
    #[Route('/project/{id}', name: 'list_by_project', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function listByProject(Project $project = null): JsonResponse
    {
        if (!$project) {
            return $this->json(['error' => 'Projet non trouvé'], 404);
        }

        $messages = $project->getMessages()->map(fn(Message $m) => [
            'id' => $m->getId(),
            'author' => $m->getUser()?->getUsername(),
            'content' => $m->getContent(),
            'createdAt' => $m->getCreatedAt()?->format('Y-m-d H:i:s'),
        ])->toArray();

        return $this->json($messages);
    }

    #[Route('/project/{id}', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Project $project = null, Request $request, EntityManagerInterface $em): JsonResponse
    {
        if (!$project) {
            return $this->json(['error' => 'Projet non trouvé'], 404);
        }

        $data = json_decode($request->getContent(), true);

        if (!isset($data['content'])) {
            return $this->json(['error' => 'Paramètres invalides'], 400);
        }

        $message = new Message();
        $message->setProject($project);
        $message->setUser($this->getUser());
        $message->setContent($data['content']);
        $message->setCreatedAt(new \DateTimeImmutable());

        $em->persist($message);
        $em->flush();

        return $this->json(['success' => true, 'id' => $message->getId()], 201);
    }
}
