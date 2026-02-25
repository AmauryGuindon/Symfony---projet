<?php

namespace App\Service;

use App\Entity\Event;
use App\Entity\Participation;
use App\Entity\User;
use App\Event\UserRegisteredToEvent;
use App\Repository\ParticipationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class EventManager
{
    private ParticipationRepository $participationRepository;
    private EntityManagerInterface $entityManager;
    private EventDispatcherInterface $dispatcher;

    public function __construct(
        ParticipationRepository $participationRepository,
        EntityManagerInterface $entityManager,
        EventDispatcherInterface $dispatcher
    ) {
        $this->participationRepository = $participationRepository;
        $this->entityManager = $entityManager;
        $this->dispatcher = $dispatcher;
    }

    public function canRegister(Event $event, User $user): bool
    {
        if ($event->getStatus() !== Event::STATUS_PUBLISHED) {
            return false;
        }

        if ($event->getOrganizer() && $event->getOrganizer()->getId() === $user->getId()) {
            return false;
        }

        if ($event->getStartDate() && $event->getStartDate() <= new \DateTimeImmutable()) {
            return false;
        }

        $existing = $this->participationRepository->findOneForEventAndUser($event, $user);
        if ($existing && $existing->getStatus() !== Participation::STATUS_CANCELLED) {
            return false;
        }

        if ($this->isEventFull($event)) {
            return false;
        }

        return true;
    }

    public function register(Event $event, User $user): Participation
    {
        if (!$this->canRegister($event, $user)) {
            throw new \DomainException('Cet utilisateur ne peut pas s\'inscrire à cet événement.');
        }

        $participation = $this->participationRepository->findOneForEventAndUser($event, $user);
        if (!$participation) {
            $participation = new Participation();
            $participation->setEvent($event);
            $participation->setUser($user);
        }

        $participation->setStatus(Participation::STATUS_CONFIRMED);
        $participation->setPaymentStatus(
            ($event->getPrice() !== null && (float) $event->getPrice() > 0)
                ? Participation::PAYMENT_PENDING
                : Participation::PAYMENT_PAID
        );

        $event->addParticipant($user);
        $event->addParticipation($participation);

        $this->entityManager->persist($participation);
        $this->entityManager->flush();

        $this->dispatcher->dispatch(new UserRegisteredToEvent($participation), UserRegisteredToEvent::NAME);

        return $participation;
    }

    public function unregister(Event $event, User $user): void
    {
        $participation = $this->participationRepository->findOneForEventAndUser($event, $user);
        if (!$participation) {
            return;
        }

        $participation->setStatus(Participation::STATUS_CANCELLED);
        $event->removeParticipant($user);

        $this->entityManager->flush();
    }

    public function getAvailableSpots(Event $event): int
    {
        if ($event->getMaxParticipants() === null) {
            return PHP_INT_MAX;
        }

        $count = $this->participationRepository->countConfirmedForEvent($event);

        return max($event->getMaxParticipants() - $count, 0);
    }

    public function isEventFull(Event $event): bool
    {
        if ($event->getMaxParticipants() === null) {
            return false;
        }

        return $this->getAvailableSpots($event) <= 0;
    }
}
