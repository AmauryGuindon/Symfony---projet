<?php

namespace App\Command;

use App\Entity\Event;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class CompleteEventsCommand extends Command
{
    protected static $defaultName = 'app:event:complete';

    private EntityManagerInterface $entityManager;
    private NotificationService $notificationService;

    public function __construct(EntityManagerInterface $entityManager, NotificationService $notificationService)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->notificationService = $notificationService;
    }

    protected function configure(): void
    {
        $this->setDescription('Marquer automatiquement les événements passés comme completed');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = new \DateTimeImmutable();

        $events = $this->entityManager->getRepository(Event::class)->createQueryBuilder('e')
            ->andWhere('e.endDate < :now')
            ->andWhere('e.status IN (:statuses)')
            ->setParameter('now', $now)
            ->setParameter('statuses', [Event::STATUS_PUBLISHED, Event::STATUS_DRAFT])
            ->getQuery()
            ->getResult();

        $count = 0;
        foreach ($events as $event) {
            $event->setStatus(Event::STATUS_COMPLETED);
            foreach ($event->getParticipations() as $participation) {
                $this->notificationService->sendReviewRequest($participation);
            }
            ++$count;
        }

        $this->entityManager->flush();
        $io->success(sprintf('%d événement(s) marqués comme completed.', $count));

        return Command::SUCCESS;
    }
}
