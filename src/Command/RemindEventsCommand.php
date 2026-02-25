<?php

namespace App\Command;

use App\Entity\Event;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class RemindEventsCommand extends Command
{
    protected static $defaultName = 'app:event:remind';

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
        $this->setDescription('Envoyer les emails de rappel pour les événements de demain');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $start = (new \DateTimeImmutable('tomorrow'))->setTime(0, 0, 0);
        $end = $start->setTime(23, 59, 59);

        $events = $this->entityManager->getRepository(Event::class)->createQueryBuilder('e')
            ->andWhere('e.startDate BETWEEN :start AND :end')
            ->andWhere('e.status = :status')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->setParameter('status', Event::STATUS_PUBLISHED)
            ->getQuery()
            ->getResult();

        foreach ($events as $event) {
            $this->notificationService->sendEventReminder($event);
        }

        $io->success(sprintf('Rappels envoyés pour %d événement(s).', count($events)));

        return Command::SUCCESS;
    }
}
