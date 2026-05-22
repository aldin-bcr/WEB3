<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Routing\Annotation\Route;

class LogController extends AbstractController
{
    #[Route('/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(Request $request, EntityManagerInterface $em, SessionInterface $session): Response
    {
        if ($request->isMethod('POST')) {
            $email = $request->request->get('email');
            $password = $request->request->get('password');

            $user = $em->getRepository(User::class)->findOneBy(['email' => $email]);

            if (!$user) {
                return $this->render('log/index.html.twig', [
                    'error' => 'Utilisateur introuvable.',
                    'last_username' => $email,
                ]);
            }

            // Vérifie le mot de passe (si hashé avec password_hash)
            if (!password_verify($password, $user->getPassword())) {
                return $this->render('log/index.html.twig', [
                    'error' => 'Mot de passe incorrect.',
                    'last_username' => $email,
                ]);
            }

            // Stocke l'utilisateur en session
            $session->set('user_id', $user->getId());
            $session->set('user_email', $user->getEmail());

            return $this->redirectToRoute('app_home');
        }

        return $this->render('log/index.html.twig', [
            'last_username' => '',
            'error' => null,
        ]);
    }

    #[Route('/logout', name: 'app_logout')]
    public function logout(SessionInterface $session): Response
    {
        $session->clear();
        return $this->redirectToRoute('app_login');
    }
}
