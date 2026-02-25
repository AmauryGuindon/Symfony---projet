<?php

namespace App\Repository;

use App\Entity\Event;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Event>
 */
class EventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Event::class);
    }

    public function add(Event $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Event $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return Event[]
     */
    public function search(array $filters = []): array
    {
        $qb = $this->createQueryBuilder('e')
            ->leftJoin('e.category', 'c')
            ->addSelect('c')
            ->orderBy('e.startDate', 'ASC');

        if (!empty($filters['q'])) {
            $qb->andWhere('e.title LIKE :q OR e.description LIKE :q')
                ->setParameter('q', '%'.$filters['q'].'%');
        }

        if (!empty($filters['category'])) {
            $qb->andWhere('c.slug = :slug')
                ->setParameter('slug', $filters['category']);
        }

        if (!empty($filters['status'])) {
            $qb->andWhere('e.status = :status')
                ->setParameter('status', $filters['status']);
        }

        if (!empty($filters['period'])) {
            $now = new \DateTimeImmutable();
            if ($filters['period'] === 'today') {
                $start = $now->setTime(0, 0, 0);
                $end = $start->setTime(23, 59, 59);
                $qb->andWhere('e.startDate BETWEEN :start AND :end')
                    ->setParameter('start', $start)
                    ->setParameter('end', $end);
            }
            if ($filters['period'] === 'week') {
                $start = $now->modify('monday this week')->setTime(0, 0, 0);
                $end = $start->modify('+6 days')->setTime(23, 59, 59);
                $qb->andWhere('e.startDate BETWEEN :startWeek AND :endWeek')
                    ->setParameter('startWeek', $start)
                    ->setParameter('endWeek', $end);
            }
            if ($filters['period'] === 'month') {
                $start = $now->modify('first day of this month')->setTime(0, 0, 0);
                $end = $now->modify('last day of this month')->setTime(23, 59, 59);
                $qb->andWhere('e.startDate BETWEEN :startMonth AND :endMonth')
                    ->setParameter('startMonth', $start)
                    ->setParameter('endMonth', $end);
            }
        }

        if (($filters['price'] ?? null) === 'free') {
            $qb->andWhere('e.price IS NULL OR e.price = 0');
        }

        if (($filters['price'] ?? null) === 'paid') {
            $qb->andWhere('e.price > 0');
        }

        if (!empty($filters['available']) && filter_var($filters['available'], FILTER_VALIDATE_BOOLEAN)) {
            $qb->andWhere('e.maxParticipants IS NULL OR SIZE(e.participants) < e.maxParticipants');
        }

        $sort = $filters['sort'] ?? 'date';
        if ($sort === 'popularity') {
            $qb->leftJoin('e.participants', 'p')
                ->addSelect('COUNT(p.id) AS HIDDEN participantsCount')
                ->groupBy('e.id')
                ->orderBy('participantsCount', 'DESC')
                ->addOrderBy('e.startDate', 'ASC');
        }
        if ($sort === 'rating') {
            $qb->leftJoin('e.reviews', 'r')
                ->addSelect('AVG(r.rating) AS HIDDEN averageRating')
                ->groupBy('e.id')
                ->orderBy('averageRating', 'DESC')
                ->addOrderBy('e.startDate', 'ASC');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return Event[]
     */
    public function findUpcoming(int $limit = 10): array
    {
        return $this->createQueryBuilder('e')
            ->andWhere('e.startDate >= :now')
            ->andWhere('e.status = :status')
            ->setParameter('now', new \DateTimeImmutable())
            ->setParameter('status', Event::STATUS_PUBLISHED)
            ->orderBy('e.startDate', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Event[]
     */
    public function findPopular(int $limit = 10): array
    {
        return $this->createQueryBuilder('e')
            ->leftJoin('e.participants', 'p')
            ->addSelect('COUNT(p.id) AS HIDDEN participantsCount')
            ->andWhere('e.status = :status')
            ->setParameter('status', Event::STATUS_PUBLISHED)
            ->groupBy('e.id')
            ->orderBy('participantsCount', 'DESC')
            ->addOrderBy('e.startDate', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return array<int, array{event: Event, participants: string, revenue: string}>
     */
    public function findOrganizerStatsData(User $organizer): array
    {
        $rows = $this->createQueryBuilder('e')
            ->leftJoin('e.participants', 'p')
            ->select('e, COUNT(p.id) AS participants')
            ->andWhere('e.organizer = :organizer')
            ->setParameter('organizer', $organizer)
            ->groupBy('e.id')
            ->orderBy('e.startDate', 'DESC')
            ->getQuery()
            ->getResult();

        return array_map(
            static function (array $row): array {
                /** @var Event $event */
                $event = $row[0];
                $participantCount = (int) $row['participants'];
                $price = (float) ($event->getPrice() ?? 0);

                return [
                    'event' => $event,
                    'participants' => (string) $participantCount,
                    'revenue' => (string) round($participantCount * $price, 2),
                ];
            },
            $rows
        );
    }
}
