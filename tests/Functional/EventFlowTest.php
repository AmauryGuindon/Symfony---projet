<?php

namespace App\Tests\Functional;

use App\Entity\Category;
use App\Entity\Event;
use App\Entity\Participation;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class EventFlowTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::ensureKernelShutdown();
        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get(EntityManagerInterface::class);
        $this->initializeSchema();
        $this->purgeDatabase();
        $this->seedData();
    }

    public function testUserCanRegisterToEvent(): void
    {
        /** @var User $participant */
        $participant = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'participant@tests.local']);
        /** @var Event $event */
        $event = $this->entityManager->getRepository(Event::class)->findOneBy(['title' => 'Open Event']);

        $this->client->loginUser($participant);
        $this->client->request('POST', '/event/'.$event->getId().'/register');
        self::assertResponseRedirects();

        $this->entityManager->clear();
        $event = $this->entityManager->getRepository(Event::class)->find($event->getId());
        self::assertNotNull($event);
        self::assertCount(1, $event->getParticipants());
    }

    public function testUserCannotRegisterTwice(): void
    {
        /** @var User $participant */
        $participant = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'participant@tests.local']);
        /** @var Event $event */
        $event = $this->entityManager->getRepository(Event::class)->findOneBy(['title' => 'Open Event']);

        $this->client->loginUser($participant);
        $this->client->request('POST', '/event/'.$event->getId().'/register');
        $this->client->followRedirect();
        $this->client->request('POST', '/event/'.$event->getId().'/register');
        $this->client->followRedirect();

        $count = (int) $this->entityManager->getRepository(Participation::class)
            ->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->andWhere('p.event = :event')
            ->andWhere('p.user = :user')
            ->andWhere('p.status != :cancelled')
            ->setParameter('event', $event)
            ->setParameter('user', $participant)
            ->setParameter('cancelled', Participation::STATUS_CANCELLED)
            ->getQuery()
            ->getSingleScalarResult();

        self::assertSame(1, $count);
    }

    public function testFullEventRefusesRegistrations(): void
    {
        /** @var User $newUser */
        $newUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'newcomer@tests.local']);
        /** @var Event $fullEvent */
        $fullEvent = $this->entityManager->getRepository(Event::class)->findOneBy(['title' => 'Full Event']);

        $this->client->loginUser($newUser);
        $this->client->request('POST', '/event/'.$fullEvent->getId().'/register');
        $this->client->followRedirect();

        $participation = $this->entityManager->getRepository(Participation::class)->findOneBy([
            'event' => $fullEvent,
            'user' => $newUser,
        ]);

        self::assertNull($participation);
    }

    public function testOnlyOrganizerCanEditEvent(): void
    {
        /** @var User $participant */
        $participant = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'participant@tests.local']);
        /** @var User $organizer */
        $organizer = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'organizer@tests.local']);
        /** @var Event $event */
        $event = $this->entityManager->getRepository(Event::class)->findOneBy(['title' => 'Open Event']);

        $this->client->loginUser($participant);
        $this->client->request('GET', '/event/'.$event->getId().'/edit');
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($organizer);
        $this->client->request('GET', '/event/'.$event->getId().'/edit');
        self::assertResponseIsSuccessful();
    }

    public function testReviewRequiresCompletedEventAndParticipation(): void
    {
        /** @var User $participant */
        $participant = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'participant@tests.local']);
        /** @var User $newUser */
        $newUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'newcomer@tests.local']);
        /** @var Event $openEvent */
        $openEvent = $this->entityManager->getRepository(Event::class)->findOneBy(['title' => 'Open Event']);
        /** @var Event $completedEvent */
        $completedEvent = $this->entityManager->getRepository(Event::class)->findOneBy(['title' => 'Completed Event']);

        $this->client->loginUser($participant);
        $this->client->request('GET', '/event/'.$openEvent->getId().'/review/new');
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', '/event/'.$completedEvent->getId().'/review/new');
        self::assertResponseIsSuccessful();

        $this->client->loginUser($newUser);
        $this->client->request('GET', '/event/'.$completedEvent->getId().'/review/new');
        self::assertResponseStatusCodeSame(403);
    }

    private function initializeSchema(): void
    {
        $connection = $this->entityManager->getConnection();
        $tables = $connection->executeQuery("SELECT name FROM sqlite_master WHERE type='table'")->fetchFirstColumn();
        if (!empty($tables)) {
            return;
        }

        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);
        $schemaTool->createSchema($metadata);
    }

    private function purgeDatabase(): void
    {
        $connection = $this->entityManager->getConnection();
        $platform = $connection->getDatabasePlatform();
        $connection->executeStatement('PRAGMA foreign_keys = OFF');

        foreach (['review', 'participation', 'event_participants', 'favorite', 'event', 'category', 'user'] as $table) {
            if (in_array($table, $connection->createSchemaManager()->listTableNames(), true)) {
                $connection->executeStatement($platform->getTruncateTableSQL($table, true));
            }
        }

        $connection->executeStatement('PRAGMA foreign_keys = ON');
    }

    private function seedData(): void
    {
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);

        $category = new Category();
        $category->setName('Conferences');
        $category->setSlug('conferences');
        $category->setColor('#0d6efd');

        $organizer = new User();
        $organizer->setEmail('organizer@tests.local');
        $organizer->setFirstName('Org');
        $organizer->setLastName('Anizer');
        $organizer->setRoles(['ROLE_USER']);
        $organizer->setPassword($hasher->hashPassword($organizer, 'password'));

        $participant = new User();
        $participant->setEmail('participant@tests.local');
        $participant->setFirstName('Part');
        $participant->setLastName('Icipant');
        $participant->setRoles(['ROLE_USER']);
        $participant->setPassword($hasher->hashPassword($participant, 'password'));

        $newcomer = new User();
        $newcomer->setEmail('newcomer@tests.local');
        $newcomer->setFirstName('New');
        $newcomer->setLastName('Comer');
        $newcomer->setRoles(['ROLE_USER']);
        $newcomer->setPassword($hasher->hashPassword($newcomer, 'password'));

        $openEvent = new Event();
        $openEvent->setTitle('Open Event');
        $openEvent->setDescription('Open event description');
        $openEvent->setLocation('Paris');
        $openEvent->setStartDate(new \DateTimeImmutable('+5 days'));
        $openEvent->setEndDate(new \DateTimeImmutable('+5 days +2 hours'));
        $openEvent->setStatus(Event::STATUS_PUBLISHED);
        $openEvent->setCategory($category);
        $openEvent->setOrganizer($organizer);
        $openEvent->setMaxParticipants(10);

        $fullEvent = new Event();
        $fullEvent->setTitle('Full Event');
        $fullEvent->setDescription('Full event description');
        $fullEvent->setLocation('Lyon');
        $fullEvent->setStartDate(new \DateTimeImmutable('+6 days'));
        $fullEvent->setEndDate(new \DateTimeImmutable('+6 days +2 hours'));
        $fullEvent->setStatus(Event::STATUS_PUBLISHED);
        $fullEvent->setCategory($category);
        $fullEvent->setOrganizer($organizer);
        $fullEvent->setMaxParticipants(1);
        $fullEvent->addParticipant($participant);

        $fullParticipation = new Participation();
        $fullParticipation->setUser($participant);
        $fullParticipation->setEvent($fullEvent);
        $fullParticipation->setStatus(Participation::STATUS_CONFIRMED);
        $fullParticipation->setPaymentStatus(Participation::PAYMENT_PAID);

        $completedEvent = new Event();
        $completedEvent->setTitle('Completed Event');
        $completedEvent->setDescription('Completed event description');
        $completedEvent->setLocation('Marseille');
        $completedEvent->setStartDate(new \DateTimeImmutable('-5 days'));
        $completedEvent->setEndDate(new \DateTimeImmutable('-5 days +2 hours'));
        $completedEvent->setStatus(Event::STATUS_COMPLETED);
        $completedEvent->setCategory($category);
        $completedEvent->setOrganizer($organizer);
        $completedEvent->setMaxParticipants(10);
        $completedEvent->addParticipant($participant);

        $completedParticipation = new Participation();
        $completedParticipation->setUser($participant);
        $completedParticipation->setEvent($completedEvent);
        $completedParticipation->setStatus(Participation::STATUS_CONFIRMED);
        $completedParticipation->setPaymentStatus(Participation::PAYMENT_PAID);

        $this->entityManager->persist($category);
        $this->entityManager->persist($organizer);
        $this->entityManager->persist($participant);
        $this->entityManager->persist($newcomer);
        $this->entityManager->persist($openEvent);
        $this->entityManager->persist($fullEvent);
        $this->entityManager->persist($completedEvent);
        $this->entityManager->persist($fullParticipation);
        $this->entityManager->persist($completedParticipation);
        $this->entityManager->flush();

        $this->entityManager->clear();
    }
}
