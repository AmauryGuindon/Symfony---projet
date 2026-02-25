<?php

namespace App\Event;

use App\Entity\Event;
use Symfony\Contracts\EventDispatcher\Event as BaseEvent;

class EventPublishedEvent extends BaseEvent
{
    public const NAME = 'app.event.published';

    private Event $event;

    public function __construct(Event $event)
    {
        $this->event = $event;
    }

    public function getEvent(): Event
    {
        return $this->event;
    }
}
