<?php

namespace App\Controller\Api;

use App\Entity\Event;
use App\Entity\User;
use App\Repository\CategoryRepository;
use App\Repository\EventRepository;
use App\Service\EventManager;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/api/events")
 */
class EventApiController extends AbstractController
{
    /**
     * @Route("", name="api_events_index", methods={"GET"})
     */
    public function index(EventRepository $eventRepository): JsonResponse
    {
        $events = $eventRepository->search([
            'status' => Event::STATUS_PUBLISHED,
            'sort' => 'date',
        ]);

        return $this->json(array_map([$this, 'normalizeEventPublic'], $events));
    }

    /**
     * @Route("/{id}", name="api_events_show", methods={"GET"})
     */
    public function show(Event $event): JsonResponse
    {
        return $this->json($this->normalizeEventDetail($event));
    }

    /**
     * @Route("", name="api_events_create", methods={"POST"})
     */
    public function create(
        Request $request,
        EntityManagerInterface $entityManager,
        CategoryRepository $categoryRepository
    ): JsonResponse {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $user */
        $user = $this->getUser();

        $payload = json_decode((string) $request->getContent(), true);
        if (!is_array($payload)) {
            return $this->json(['error' => 'JSON invalide'], 400);
        }

        $category = null;
        if (!empty($payload['categoryId'])) {
            $category = $categoryRepository->find((int) $payload['categoryId']);
        }

        if (!$category || empty($payload['title']) || empty($payload['startDate']) || empty($payload['endDate']) || empty($payload['location']) || empty($payload['description'])) {
            return $this->json(['error' => 'Champs obligatoires manquants'], 422);
        }

        try {
            $startDate = new \DateTimeImmutable((string) $payload['startDate']);
            $endDate = new \DateTimeImmutable((string) $payload['endDate']);
        } catch (\Exception $exception) {
            return $this->json(['error' => 'Format de date invalide'], 422);
        }

        $event = new Event();
        $event->setTitle((string) $payload['title']);
        $event->setDescription((string) $payload['description']);
        $event->setLocation((string) $payload['location']);
        $event->setStartDate($startDate);
        $event->setEndDate($endDate);
        $event->setMaxParticipants(isset($payload['maxParticipants']) ? (int) $payload['maxParticipants'] : null);
        $event->setPrice(isset($payload['price']) ? (string) $payload['price'] : null);
        $event->setStatus((string) ($payload['status'] ?? Event::STATUS_DRAFT));
        $event->setCategory($category);
        $event->setOrganizer($user);

        $entityManager->persist($event);
        $entityManager->flush();

        return $this->json($this->normalizeEventDetail($event), 201);
    }

    /**
     * @Route("/{id}/register", name="api_events_register", methods={"POST"})
     */
    public function register(Event $event, EventManager $eventManager): JsonResponse
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $user */
        $user = $this->getUser();

        try {
            $participation = $eventManager->register($event, $user);
        } catch (\DomainException $exception) {
            return $this->json(['error' => $exception->getMessage()], 422);
        }

        return $this->json([
            'id' => $participation->getId(),
            'status' => $participation->getStatus(),
            'paymentStatus' => $participation->getPaymentStatus(),
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeEventPublic(Event $event): array
    {
        return [
            'id' => $event->getId(),
            'title' => $event->getTitle(),
            'startDate' => $event->getStartDate() ? $event->getStartDate()->format(DATE_ATOM) : null,
            'endDate' => $event->getEndDate() ? $event->getEndDate()->format(DATE_ATOM) : null,
            'status' => $event->getStatus(),
            'category' => $event->getCategory() ? $event->getCategory()->getName() : null,
            'image' => $event->getImage(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizeEventDetail(Event $event): array
    {
        return [
            'id' => $event->getId(),
            'title' => $event->getTitle(),
            'description' => $event->getDescription(),
            'location' => $event->getLocation(),
            'startDate' => $event->getStartDate() ? $event->getStartDate()->format(DATE_ATOM) : null,
            'endDate' => $event->getEndDate() ? $event->getEndDate()->format(DATE_ATOM) : null,
            'maxParticipants' => $event->getMaxParticipants(),
            'price' => $event->getPrice(),
            'status' => $event->getStatus(),
            'createdAt' => $event->getCreatedAt()->format(DATE_ATOM),
            'category' => $event->getCategory() ? [
                'id' => $event->getCategory()->getId(),
                'name' => $event->getCategory()->getName(),
                'slug' => $event->getCategory()->getSlug(),
                'color' => $event->getCategory()->getColor(),
            ] : null,
            'organizer' => $event->getOrganizer() ? [
                'id' => $event->getOrganizer()->getId(),
                'email' => $event->getOrganizer()->getEmail(),
                'firstName' => $event->getOrganizer()->getFirstName(),
                'lastName' => $event->getOrganizer()->getLastName(),
            ] : null,
            'participantsCount' => $event->getParticipants()->count(),
            'averageRating' => $event->getAverageRating(),
            'image' => $event->getImage(),
        ];
    }
}
