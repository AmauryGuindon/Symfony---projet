<?php

namespace App\EventSubscriber;

use App\Event\EventPublishedEvent;
use App\Repository\UserRepository;
use App\Service\NotificationService;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class CategoryNotificationSubscriber implements EventSubscriberInterface
{
    private UserRepository $userRepository;
    private NotificationService $notificationService;

    public function __construct(UserRepository $userRepository, NotificationService $notificationService)
    {
        $this->userRepository = $userRepository;
        $this->notificationService = $notificationService;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            EventPublishedEvent::NAME => 'onPublished',
        ];
    }

    public function onPublished(EventPublishedEvent $publishedEvent): void
    {
        $event = $publishedEvent->getEvent();
        $category = $event->getCategory();
        if (!$category || !$category->getId()) {
            return;
        }

        $subscribers = $this->userRepository->findSubscribedToCategory($category->getId());
        foreach ($subscribers as $subscriber) {
            $this->notificationService->sendCategoryPublication($subscriber, $event);
        }
    }
}
