<?php

namespace App\Controller\Api;

use App\Entity\Source;
use App\Entity\Translation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/api/translations', name: 'api_translations_')]
class TranslationApiController extends AbstractController
{
    #[Route('/source/{id}', name: 'create', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function create(Source $source = null, Request $request, EntityManagerInterface $em): JsonResponse
    {
        if (!$source) {
            return $this->json(['error' => 'Source non trouvée'], 404);
        }

        $data = json_decode($request->getContent(), true);

        if (!isset($data['targetLanguage'], $data['translatedContent'])) {
            return $this->json(['error' => 'Paramètres invalides'], 400);
        }

        $translation = new Translation();
        $translation->setSource($source);
        $translation->setTargetLanguage($data['targetLanguage']);
        $translation->setTranslatedContent($data['translatedContent']);
        $translation->setTranslator($this->getUser());

        $em->persist($translation);
        $em->flush();

        return $this->json(['success' => true, 'id' => $translation->getId()], 201);
    }
}
