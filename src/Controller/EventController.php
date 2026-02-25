<?php

namespace App\Controller;

use App\Entity\Event;
use App\Entity\User;
use App\Event\EventPublishedEvent;
use App\Form\EventType;
use App\Security\Voter\EventVoter;
use App\Service\EventManager;
use App\Service\NotificationService;
use App\Service\StatisticsService;
use Doctrine\ORM\EntityManagerInterface;
use Dompdf\Dompdf;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

/**
 * @Route("/event")
 */
class EventController extends AbstractController
{
    /**
     * @Route("/new", name="event_new", methods={"GET", "POST"})
     */
    public function new(
        Request $request,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');

        $event = new Event();
        /** @var User $user */
        $user = $this->getUser();
        $event->setOrganizer($user);

        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form->get('imageFile')->getData(), $event, $slugger);

            $entityManager->persist($event);
            $entityManager->flush();

            $this->addFlash('success', 'Événement créé avec succès.');

            return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
        }

        return $this->render('event/new.html.twig', [
            'event' => $event,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/{id}", name="event_show", methods={"GET"})
     */
    public function show(Event $event, StatisticsService $statisticsService): Response
    {
        return $this->render('event/show.html.twig', [
            'event' => $event,
            'stats' => $statisticsService->getEventStats($event),
        ]);
    }

    /**
     * @Route("/{id}/edit", name="event_edit", methods={"GET", "POST"})
     */
    public function edit(
        Request $request,
        Event $event,
        EntityManagerInterface $entityManager,
        SluggerInterface $slugger
    ): Response {
        $this->denyAccessUnlessGranted(EventVoter::EVENT_EDIT, $event);

        $form = $this->createForm(EventType::class, $event);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->handleImageUpload($form->get('imageFile')->getData(), $event, $slugger);
            $entityManager->flush();

            $this->addFlash('success', 'Événement mis à jour.');

            return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
        }

        return $this->render('event/edit.html.twig', [
            'event' => $event,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/{id}/delete", name="event_delete", methods={"POST"})
     */
    public function delete(Request $request, Event $event, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(EventVoter::EVENT_DELETE, $event);

        if ($this->isCsrfTokenValid('delete_event_'.$event->getId(), (string) $request->request->get('_token'))) {
            $entityManager->remove($event);
            $entityManager->flush();
            $this->addFlash('success', 'Événement supprimé.');
        }

        return $this->redirectToRoute('event_index');
    }

    /**
     * @Route("/{id}/register", name="event_register", methods={"POST"})
     */
    public function register(Event $event, EventManager $eventManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $user */
        $user = $this->getUser();

        try {
            $eventManager->register($event, $user);
            $this->addFlash('success', 'Inscription confirmée.');
        } catch (\DomainException $exception) {
            $this->addFlash('error', $exception->getMessage());
        }

        return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
    }

    /**
     * @Route("/{id}/unregister", name="event_unregister", methods={"POST"})
     */
    public function unregister(Event $event, EventManager $eventManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $user */
        $user = $this->getUser();

        $eventManager->unregister($event, $user);
        $this->addFlash('success', 'Désinscription effectuée.');

        return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
    }

    /**
     * @Route("/{id}/status/{status}", name="event_change_status", methods={"POST"})
     */
    public function changeStatus(
        Event $event,
        string $status,
        EntityManagerInterface $entityManager,
        EventDispatcherInterface $dispatcher,
        NotificationService $notificationService
    ): Response {
        $this->denyAccessUnlessGranted(EventVoter::EVENT_PUBLISH, $event);

        $allowed = [Event::STATUS_DRAFT, Event::STATUS_PUBLISHED, Event::STATUS_CANCELLED, Event::STATUS_COMPLETED];
        if (!in_array($status, $allowed, true)) {
            throw $this->createNotFoundException('Statut invalide');
        }

        $event->setStatus($status);
        $entityManager->flush();

        if ($status === Event::STATUS_PUBLISHED) {
            $dispatcher->dispatch(new EventPublishedEvent($event), EventPublishedEvent::NAME);
        }

        if ($status === Event::STATUS_CANCELLED) {
            $notificationService->sendEventCancellation($event);
        }

        $this->addFlash('success', 'Statut mis à jour.');

        return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
    }

    /**
     * @Route("/{id}/participants", name="event_participants", methods={"GET"})
     */
    public function participants(Event $event): Response
    {
        $this->denyAccessUnlessGranted(EventVoter::EVENT_VIEW_PARTICIPANTS, $event);

        return $this->render('event/participants.html.twig', [
            'event' => $event,
            'participants' => $event->getParticipants(),
        ]);
    }

    /**
     * @Route("/{id}/participants/export.csv", name="event_participants_csv", methods={"GET"})
     */
    public function exportCsv(Event $event): StreamedResponse
    {
        $this->denyAccessUnlessGranted(EventVoter::EVENT_VIEW_PARTICIPANTS, $event);

        $response = new StreamedResponse(function () use ($event): void {
            $handle = fopen('php://output', 'w+');
            fputcsv($handle, ['ID', 'Email', 'Nom', 'Prénom']);
            foreach ($event->getParticipants() as $participant) {
                fputcsv($handle, [
                    $participant->getId(),
                    $participant->getEmail(),
                    $participant->getLastName(),
                    $participant->getFirstName(),
                ]);
            }
            fclose($handle);
        });

        $response->headers->set('Content-Type', 'text/csv');
        $response->headers->set('Content-Disposition', ResponseHeaderBag::DISPOSITION_ATTACHMENT.'; filename="participants_'.$event->getId().'.csv"');

        return $response;
    }

    /**
     * @Route("/{id}/ticket", name="event_ticket_pdf", methods={"GET"})
     */
    public function ticket(Event $event): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $user */
        $user = $this->getUser();

        if (!$event->hasParticipant($user) && ($event->getOrganizer() ? $event->getOrganizer()->getId() !== $user->getId() : true)) {
            throw $this->createAccessDeniedException();
        }

        $ticketCode = sprintf('EVT-%d-USR-%d', (int) $event->getId(), (int) $user->getId());
        $html = $this->renderView('event/ticket.html.twig', [
            'event' => $event,
            'user' => $user,
            'ticketCode' => $ticketCode,
        ]);

        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4');
        $dompdf->render();

        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="ticket_'.$event->getId().'_'.$user->getId().'.pdf"',
        ]);
    }

    /**
     * @Route("/{id}/favorite", name="event_toggle_favorite", methods={"POST"})
     */
    public function toggleFavorite(Event $event, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $user */
        $user = $this->getUser();

        if ($user->getFavoriteEvents()->contains($event)) {
            $user->removeFavoriteEvent($event);
            $this->addFlash('success', 'Retiré des favoris.');
        } else {
            $user->addFavoriteEvent($event);
            $this->addFlash('success', 'Ajouté aux favoris.');
        }

        $entityManager->flush();

        return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
    }

    /**
     * @param mixed $imageFile
     */
    private function handleImageUpload($imageFile, Event $event, SluggerInterface $slugger): void
    {
        if (!$imageFile) {
            return;
        }

        $originalFilename = pathinfo((string) $imageFile->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = $slugger->slug($originalFilename);
        $newFilename = $safeFilename.'-'.uniqid('', true).'.'.$imageFile->guessExtension();

        try {
            $imageFile->move($this->getParameter('kernel.project_dir').'/public/uploads/events', $newFilename);
            $event->setImage('/uploads/events/'.$newFilename);
        } catch (FileException $exception) {
            $this->addFlash('error', 'Image non envoyée: '.$exception->getMessage());
        }
    }
}
