<?php

namespace App\Command;

use App\Entity\Event;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class CleanupEventsCommand extends Command
{
    protected static $defaultName = 'app:event:cleanup';

    private EntityManagerInterface $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
    }

    protected function configure(): void
    {
        $this->setDescription('Supprimer les événements en draft de plus de 30 jours');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $threshold = (new \DateTimeImmutable())->modify('-30 days');

        $events = $this->entityManager->getRepository(Event::class)->createQueryBuilder('e')
            ->andWhere('e.status = :status')
            ->andWhere('e.createdAt < :threshold')
            ->setParameter('status', Event::STATUS_DRAFT)
            ->setParameter('threshold', $threshold)
            ->getQuery()
            ->getResult();

        $count = count($events);
        foreach ($events as $event) {
            $this->entityManager->remove($event);
        }
        $this->entityManager->flush();

        $io->success(sprintf('%d événement(s) brouillon supprimés.', $count));

        return Command::SUCCESS;
    }
}
