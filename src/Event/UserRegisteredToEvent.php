<?php

namespace App\Event;

use App\Entity\Participation;
use Symfony\Contracts\EventDispatcher\Event as BaseEvent;

class UserRegisteredToEvent extends BaseEvent
{
    public const NAME = 'app.event.registered';

    private Participation $participation;

    public function __construct(Participation $participation)
    {
        $this->participation = $participation;
    }

    public function getParticipation(): Participation
    {
        return $this->participation;
    }
}
