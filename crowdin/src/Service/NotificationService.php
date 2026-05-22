<?php

namespace App\Service;

use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class NotificationService
{
    private MailerInterface $mailer;

    public function __construct(MailerInterface $mailer)
    {
        $this->mailer = $mailer;
    }

    public function sendNewMessageNotification(string $to, string $projectName, string $author): void
    {
        $email = (new Email())
            ->from('conrade.society@gmail.com')
            ->to($to)
            ->subject('💬 Nouveau message sur le projet ' . $projectName)
            ->html("<p><strong>$author</strong> a publié un nouveau message sur le projet <strong>$projectName</strong>.</p>");

        $this->mailer->send($email);
    }

    public function sendProjectCompletedNotification(string $to, string $projectName): void
    {
        $email = (new Email())
            ->from('conrade.society@gmail.com')
            ->to($to)
            ->subject('✅ Projet traduit complètement : ' . $projectName)
            ->html("<p>Le projet <strong>$projectName</strong> est maintenant <strong>100% traduit</strong> 🎉</p>");

        $this->mailer->send($email);
    }
}
