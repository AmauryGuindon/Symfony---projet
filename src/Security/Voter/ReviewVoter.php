<?php

namespace App\Security\Voter;

use App\Entity\Event;
use App\Entity\Participation;
use App\Entity\Review;
use App\Entity\User;
use App\Repository\ParticipationRepository;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ReviewVoter extends Voter
{
    public const REVIEW_CREATE = 'REVIEW_CREATE';
    public const REVIEW_EDIT = 'REVIEW_EDIT';
    public const REVIEW_DELETE = 'REVIEW_DELETE';

    private ParticipationRepository $participationRepository;

    public function __construct(ParticipationRepository $participationRepository)
    {
        $this->participationRepository = $participationRepository;
    }

    protected function supports(string $attribute, $subject): bool
    {
        if (self::REVIEW_CREATE === $attribute) {
            return $subject instanceof Event;
        }

        return in_array($attribute, [self::REVIEW_EDIT, self::REVIEW_DELETE], true) && $subject instanceof Review;
    }

    /**
     * @param Event|Review $subject
     */
    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true) && $attribute === self::REVIEW_DELETE) {
            return true;
        }

        if ($attribute === self::REVIEW_CREATE && $subject instanceof Event) {
            if ($subject->getStatus() !== Event::STATUS_COMPLETED) {
                return false;
            }

            $participation = $this->participationRepository->findOneForEventAndUser($subject, $user);

            return $participation instanceof Participation && $participation->getStatus() === Participation::STATUS_CONFIRMED;
        }

        if (($attribute === self::REVIEW_EDIT || $attribute === self::REVIEW_DELETE) && $subject instanceof Review) {
            return $subject->getAuthor() && $subject->getAuthor()->getId() === $user->getId();
        }

        return false;
    }
}
