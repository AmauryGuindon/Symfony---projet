<?php

namespace App\Service;

use App\Entity\Event;
use App\Entity\User;
use App\Repository\EventRepository;
use App\Repository\ParticipationRepository;
use App\Repository\ReviewRepository;

class StatisticsService
{
    private EventRepository $eventRepository;
    private ParticipationRepository $participationRepository;
    private ReviewRepository $reviewRepository;

    public function __construct(
        EventRepository $eventRepository,
        ParticipationRepository $participationRepository,
        ReviewRepository $reviewRepository
    ) {
        $this->eventRepository = $eventRepository;
        $this->participationRepository = $participationRepository;
        $this->reviewRepository = $reviewRepository;
    }

    /**
     * @return array<string, mixed>
     */
    public function getOrganizerStats(User $organizer): array
    {
        $eventsData = $this->eventRepository->findOrganizerStatsData($organizer);
        $totalEvents = count($eventsData);
        $totalParticipants = 0;
        $totalRevenue = 0.0;

        foreach ($eventsData as $row) {
            $totalParticipants += (int) $row['participants'];
            $totalRevenue += (float) $row['revenue'];
        }

        return [
            'totalEvents' => $totalEvents,
            'totalParticipants' => $totalParticipants,
            'totalRevenue' => round($totalRevenue, 2),
            'events' => $eventsData,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getEventStats(Event $event): array
    {
        $participantsCount = $this->participationRepository->countConfirmedForEvent($event);

        return [
            'participants' => $participantsCount,
            'maxParticipants' => $event->getMaxParticipants(),
            'availableSpots' => $event->getMaxParticipants() === null ? null : max($event->getMaxParticipants() - $participantsCount, 0),
            'averageRating' => $this->reviewRepository->getAverageRatingForEvent($event),
            'reviewCount' => $event->getReviews()->count(),
        ];
    }

    /**
     * @return Event[]
     */
    public function getPopularEvents(int $limit = 10): array
    {
        return $this->eventRepository->findPopular($limit);
    }

    /**
     * @return Event[]
     */
    public function getUpcomingEvents(int $limit = 10): array
    {
        return $this->eventRepository->findUpcoming($limit);
    }
}
