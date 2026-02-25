<?php

namespace App\Security\Voter;

use App\Entity\Event;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class EventVoter extends Voter
{
    public const EVENT_EDIT = 'EVENT_EDIT';
    public const EVENT_DELETE = 'EVENT_DELETE';
    public const EVENT_PUBLISH = 'EVENT_PUBLISH';
    public const EVENT_VIEW_PARTICIPANTS = 'EVENT_VIEW_PARTICIPANTS';

    protected function supports(string $attribute, $subject): bool
    {
        return in_array($attribute, [
            self::EVENT_EDIT,
            self::EVENT_DELETE,
            self::EVENT_PUBLISH,
            self::EVENT_VIEW_PARTICIPANTS,
        ], true) && $subject instanceof Event;
    }

    /**
     * @param Event $subject
     */
    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        return $subject->getOrganizer() && $subject->getOrganizer()->getId() === $user->getId();
    }
}
