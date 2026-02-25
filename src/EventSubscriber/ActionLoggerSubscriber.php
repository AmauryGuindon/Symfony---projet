<?php

namespace App\EventSubscriber;

use App\Event\EventPublishedEvent;
use App\Event\UserRegisteredToEvent;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class ActionLoggerSubscriber implements EventSubscriberInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            UserRegisteredToEvent::NAME => 'onUserRegistered',
            EventPublishedEvent::NAME => 'onEventPublished',
        ];
    }

    public function onUserRegistered(UserRegisteredToEvent $event): void
    {
        $participation = $event->getParticipation();
        $this->logger->info('Nouvelle inscription événement', [
            'event_id' => $participation->getEvent() ? $participation->getEvent()->getId() : null,
            'user_id' => $participation->getUser() ? $participation->getUser()->getId() : null,
        ]);
    }

    public function onEventPublished(EventPublishedEvent $event): void
    {
        $this->logger->info('Événement publié', [
            'event_id' => $event->getEvent()->getId(),
            'category_id' => $event->getEvent()->getCategory() ? $event->getEvent()->getCategory()->getId() : null,
        ]);
    }
}
