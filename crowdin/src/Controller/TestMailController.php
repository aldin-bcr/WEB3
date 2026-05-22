<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class TestMailController extends AbstractController
{
    #[Route('/mail/test', name: 'app_mail_test')]
    public function test(MailerInterface $mailer): Response
    {
        $email = (new Email())
            ->from('conrade.society@gmail.com')      // 👈 expéditeur validé chez Brevo
            ->to('becirovicaldin02@gmail.com')       // 👈 destinataire
            ->subject('🚀 Test réel via Brevo')
            ->html('<p>Félicitations 🎉 ton premier mail Symfony via Brevo est bien parti !</p>');

        $mailer->send($email);

        return new Response('📨 E-mail envoyé ! Vérifie ta boîte Gmail !!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!!.');
    }
}
