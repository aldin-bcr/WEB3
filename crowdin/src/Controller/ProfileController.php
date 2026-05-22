<?php

namespace App\Controller;

use App\Entity\Translation;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProfileController extends AbstractController
{
    #[Route('/profile', name: 'app_profile')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        $translationCount = $entityManager->getRepository(Translation::class)->count([
            'translator' => $user,
        ]);

        return $this->render('profile/index.html.twig', [
            'user' => $user,
            'translationCount' => $translationCount,
        ]);
    }
}
