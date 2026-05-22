<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\Message;
use App\Form\ProjectType;
use App\Form\MessageType;
use App\Repository\ProjectRepository;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;

class ProjectController extends AbstractController
{
    #[Route('/projects', name: 'app_project_index')]
    public function index(ProjectRepository $projectRepository): Response
    {
        $user = $this->getUser();
        $projects = $projectRepository->findProjectsByUser($user->getId());

        return $this->render('project/index.html.twig', [
            'projects' => $projects,
        ]);
    }

    #[Route('/project/new', name: 'app_project_new')]
    public function new(Request $request, EntityManagerInterface $entityManager, Security $security): Response
    {
        $project = new Project();
        $form = $this->createForm(ProjectType::class, $project);

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $sourceLang = $project->getSourceLanguage();
            $targetLangs = $project->getTargetLanguages();

            if (in_array($sourceLang, $targetLangs)) {
                $form->get('targetLanguages')->addError(new FormError(
                    'La langue source ne peut pas être une langue cible.'
                ));
            }

            if ($form->isValid()) {
                $project->setUser($security->getUser());
                $project->setCreatedAt(new \DateTimeImmutable());

                foreach ($project->getSources() as $source) {
                    $source->setProject($project);
                }

                $entityManager->persist($project);
                $entityManager->flush();

                $this->addFlash('success', 'Projet créé avec succès !');
                return $this->redirectToRoute('app_project_index');
            }
        }

        return $this->render('project/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/project/{id}', name: 'app_project_show')]
    public function show(Project $project, Request $request, EntityManagerInterface $entityManager, NotificationService $notifier ): Response
    {
        // Formulaire de message
        $message = new Message();
        $form = $this->createForm(MessageType::class, $message);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $message->setUser($this->getUser());
            $message->setProject($project);
            $message->setCreatedAt(new \DateTimeImmutable());

            $entityManager->persist($message);
            $entityManager->flush();

            $author = $this->getUser()->getUsername();
            $projectName = $project->getName();

            $notifier->sendNewMessagenotification(
                $project->getUser()->getEmail(),
                $projectName,
                $author
            );

            $this->addFlash('success', 'Message envoyé !');
            return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
        }

        // --- Stats pour le dashboard ---
        $sources   = $project->getSources();
        $messages  = $project->getMessages();

        $totalSources       = count($sources);
        $totalTranslations  = 0;
        $translationsByLang = [];
        $pending            = 0;

        foreach ($sources as $source) {
            $sourceTranslationsCount = count($source->getTranslations());
            if ($sourceTranslationsCount === 0) {
                $pending++;
            }
            foreach ($source->getTranslations() as $t) {
                $totalTranslations++;
                $lang = $t->getTargetLanguage();
                $translationsByLang[$lang] = ($translationsByLang[$lang] ?? 0) + 1;
            }
        }

        $stats = [
            'totalSources'        => $totalSources,
            'totalTranslations'   => $totalTranslations,
            'pending'             => $pending,
            'messages'            => count($messages),
            'translationsByLang'  => $translationsByLang,
        ];

        return $this->render('project/show.html.twig', [
            'project'       => $project,
            'sources'       => $sources,
            'userLanguages' => $this->getUser()?->getLanguages() ?? [],
            'messageForm'   => $form->createView(),
            'stats'         => $stats,
        ]);
    }

    #[Route('/project/{id}/edit', name: 'app_project_edit')]
    public function edit(Request $request, Project $project, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        if ($project->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $form = $this->createForm(ProjectType::class, $project);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $sourceLang = $project->getSourceLanguage();
            $targetLangs = $project->getTargetLanguages();

            if (in_array($sourceLang, $targetLangs)) {
                $form->get('targetLanguages')->addError(new FormError(
                    'La langue source ne peut pas être une langue cible.'
                ));
            }

            if ($form->isValid()) {
                $entityManager->flush();

                $this->addFlash('success', 'Projet modifié avec succès !');
                return $this->redirectToRoute('app_project_index');
            }
        }

        return $this->render('project/edit.html.twig', [
            'form' => $form->createView(),
            'project' => $project,
        ]);
    }

    #[Route('/project/delete/{id}', name: 'app_project_delete', methods: ['POST'])]
    public function delete(Request $request, Project $project, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        if ($project->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if ($this->isCsrfTokenValid('delete' . $project->getId(), $request->request->get('_token'))) {
            $entityManager->remove($project);
            $entityManager->flush();

            $this->addFlash('success', 'Projet supprimé.');
        }

        return $this->redirectToRoute('app_project_index');
    }

    #[Route('/dashboard', name: 'project_dashboard')]
    public function dashboard(ProjectRepository $projectRepository): Response
    {
        $projects = $projectRepository->findAll();

        $totalProjects = count($projects);
        $totalSources = 0;
        $totalTranslations = 0;
        $translationsByLang = [];
        $totalMessages = 0;
        $pendingTranslations = 0;

        foreach ($projects as $project) {
            foreach ($project->getSources() as $source) {
                $totalSources++;
                $sourceTranslationsCount = count($source->getTranslations());
                if ($sourceTranslationsCount === 0) {
                    $pendingTranslations++;
                }
                foreach ($source->getTranslations() as $t) {
                    $totalTranslations++;
                    $lang = $t->getTargetLanguage();
                    $translationsByLang[$lang] = ($translationsByLang[$lang] ?? 0) + 1;
                }
            }
            $totalMessages += count($project->getMessages());
        }

        // Calcul du pourcentage d'avancement global
        $progressPercentage = $totalSources > 0 ? round(($totalTranslations / $totalSources) * 100) : 0;

        $stats = [
            'totalProjects' => $totalProjects,
            'totalSources' => $totalSources,
            'totalTranslations' => $totalTranslations,
            'pending' => $pendingTranslations,
            'messages' => $totalMessages,
            'translationsByLang' => $translationsByLang,
            'progressPercentage' => $progressPercentage,
            'projects' => $projects, // Pour les détails des projets
        ];

        return $this->render('project/dashboard.html.twig', [
            'stats' => $stats,
        ]);
    }


    #[Route('/project/{id}/toggle-lock', name: 'app_project_toggle_lock', methods: ['POST'])]
    public function toggleLock(Project $project, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        // ✅ CSRF
        if (!$this->isCsrfTokenValid('toggle_lock_'.$project->getId(), $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        // ✅ Comparer par ID (les objets Doctrine/Sécurité peuvent être des instances différentes)
        $currentUser = $this->getUser();
        if (!$currentUser || $project->getUser()?->getId() !== $currentUser->getId()) {
            throw $this->createAccessDeniedException('Seul le propriétaire peut bloquer/débloquer ce projet.');
        }

        $project->setIsLocked(!$project->isLocked());
        $entityManager->flush();

        $this->addFlash('success', $project->isLocked()
            ? '🔒 Le projet est maintenant bloqué pour traduction.'
            : '🔓 Le projet est de nouveau ouvert aux traductions.'
        );

        return $this->redirectToRoute('app_project_show', ['id' => $project->getId()]);
    }
}