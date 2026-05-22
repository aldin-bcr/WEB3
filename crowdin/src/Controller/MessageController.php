<?php

namespace App\Controller;

use App\Entity\Message;
use App\Entity\Project;
use App\Form\MessageType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class MessageController extends AbstractController
{
    #[Route('/project/{id}/messages', name: 'app_message_index')]
    public function index(Project $project): Response
    {
        $messages = $project->getMessages()->toArray();
        usort($messages, fn($a, $b) => $b->getCreatedAt() <=> $a->getCreatedAt());

        return $this->render('message/index.html.twig', [
            'project' => $project,
            'messages' => $messages,
        ]);
    }

    #[Route('/project/{id}/messages/new', name: 'app_message_new')]
    public function new(Request $request, Project $project, EntityManagerInterface $em, MailerInterface $mailer): Response
    {
        $message = new Message();
        $form = $this->createForm(MessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $message->setUser($this->getUser());
            $message->setProject($project);
            $message->setCreatedAt(new \DateTimeImmutable());

            $em->persist($message);
            $em->flush();

            // 📧 Envoi d'un email au propriétaire du projet
            $projectOwner = $project->getUser();   // relation Project -> User
            if ($projectOwner && $projectOwner->getEmail()) {
                $email = (new Email())
                    ->from('no-reply@crowdin.local')
                    ->to($projectOwner->getEmail())
                    ->subject("💬 Nouveau message sur ton projet : " . $project->getName())
                    ->html("
                        <p>Un nouvel utilisateur a posté un message sur ton projet <b>{$project->getName()}</b>.</p>
                        <p><b>Message :</b> {$message->getContent()}</p>
                        <p><a href='http://127.0.0.1:8000/project/{$project->getId()}/messages'>Voir la discussion</a></p>
                    ");
                dump("Mail prêt à être envoyé à " . $projectOwner->getEmail());
                $mailer->send($email);
            }

            return $this->redirectToRoute('app_message_index', ['id' => $project->getId()]);
        }

        return $this->render('message/new.html.twig', [
            'form' => $form->createView(),
            'project' => $project,
        ]);
    }
}
