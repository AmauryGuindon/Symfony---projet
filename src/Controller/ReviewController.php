<?php

namespace App\Controller;

use App\Entity\Event;
use App\Entity\Review;
use App\Entity\User;
use App\Form\ReviewType;
use App\Repository\ReviewRepository;
use App\Security\Voter\ReviewVoter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ReviewController extends AbstractController
{
    /**
     * @Route("/event/{id}/review/new", name="review_new", methods={"GET", "POST"})
     */
    public function new(
        Event $event,
        Request $request,
        EntityManagerInterface $entityManager,
        ReviewRepository $reviewRepository
    ): Response {
        $this->denyAccessUnlessGranted('ROLE_USER');
        $this->denyAccessUnlessGranted(ReviewVoter::REVIEW_CREATE, $event);
        /** @var User $user */
        $user = $this->getUser();

        if ($reviewRepository->hasReviewForEventAndAuthor($event, $user)) {
            $this->addFlash('error', 'Vous avez déjà déposé un avis.');

            return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
        }

        $review = new Review();
        $review->setAuthor($user);
        $review->setEvent($event);

        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($review);
            $entityManager->flush();
            $this->addFlash('success', 'Avis enregistré.');

            return $this->redirectToRoute('event_show', ['id' => $event->getId()]);
        }

        return $this->render('review/new.html.twig', [
            'event' => $event,
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/review/{id}/edit", name="review_edit", methods={"GET", "POST"})
     */
    public function edit(Review $review, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(ReviewVoter::REVIEW_EDIT, $review);
        $form = $this->createForm(ReviewType::class, $review);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            $this->addFlash('success', 'Avis modifié.');

            return $this->redirectToRoute('event_show', ['id' => $review->getEvent() ? $review->getEvent()->getId() : null]);
        }

        return $this->render('review/edit.html.twig', [
            'form' => $form->createView(),
            'review' => $review,
        ]);
    }

    /**
     * @Route("/review/{id}/delete", name="review_delete", methods={"POST"})
     */
    public function delete(Review $review, Request $request, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted(ReviewVoter::REVIEW_DELETE, $review);

        if ($this->isCsrfTokenValid('delete_review_'.$review->getId(), (string) $request->request->get('_token'))) {
            $eventId = $review->getEvent() ? $review->getEvent()->getId() : null;
            $entityManager->remove($review);
            $entityManager->flush();
            $this->addFlash('success', 'Avis supprimé.');

            return $this->redirectToRoute('event_show', ['id' => $eventId]);
        }

        return $this->redirectToRoute('app_home');
    }
}
