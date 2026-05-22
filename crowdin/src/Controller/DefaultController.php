<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Annotation\Route;

final class DefaultController extends AbstractController
{
    #[Route('/', name: 'app_default_redirect')]
    public function index(): RedirectResponse
    {
        // Redirige vers ta page d’accueil "home"
        return $this->redirectToRoute('app_home');
    }
}
