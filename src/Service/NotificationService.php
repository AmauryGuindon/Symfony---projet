<?php

namespace App\Service;

use App\Entity\Event;
use App\Entity\Participation;
use App\Entity\User;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

class NotificationService
{
    private MailerInterface $mailer;
    private LoggerInterface $logger;

    public function __construct(MailerInterface $mailer, LoggerInterface $logger)
    {
        $this->mailer = $mailer;
        $this->logger = $logger;
    }

    public function sendRegistrationConfirmation(Participation $participation): void
    {
        $event = $participation->getEvent();
        $user = $participation->getUser();
        if (!$event || !$user) {
            return;
        }

        $this->send(
            $user,
            sprintf('Confirmation inscription: %s', $event->getTitle()),
            sprintf(
                "Bonjour %s,\n\nVotre inscription à l'événement \"%s\" est confirmée.\nDate: %s\nLieu: %s\n\nÀ bientôt.",
                $user->getFirstName(),
                $event->getTitle(),
                $event->getStartDate() ? $event->getStartDate()->format('d/m/Y H:i') : 'N/A',
                $event->getLocation()
            )
        );
    }

    public function sendEventReminder(Event $event): void
    {
        foreach ($event->getParticipants() as $participant) {
            $this->send(
                $participant,
                sprintf('Rappel événement: %s', $event->getTitle()),
                sprintf(
                    "Bonjour %s,\n\nRappel: l'événement \"%s\" commence le %s à %s.",
                    $participant->getFirstName(),
                    $event->getTitle(),
                    $event->getStartDate() ? $event->getStartDate()->format('d/m/Y') : '',
                    $event->getLocation()
                )
            );
        }
    }

    public function sendEventCancellation(Event $event): void
    {
        foreach ($event->getParticipants() as $participant) {
            $this->send(
                $participant,
                sprintf('Annulation événement: %s', $event->getTitle()),
                sprintf(
                    "Bonjour %s,\n\nL'événement \"%s\" a été annulé.",
                    $participant->getFirstName(),
                    $event->getTitle()
                )
            );
        }
    }

    public function sendReviewRequest(Participation $participation): void
    {
        $event = $participation->getEvent();
        $user = $participation->getUser();
        if (!$event || !$user) {
            return;
        }

        $this->send(
            $user,
            sprintf('Votre avis sur %s', $event->getTitle()),
            sprintf(
                "Bonjour %s,\n\nMerci de laisser un avis sur \"%s\".",
                $user->getFirstName(),
                $event->getTitle()
            )
        );
    }

    public function sendCategoryPublication(User $user, Event $event): void
    {
        $this->send(
            $user,
            sprintf('Nouvel événement publié en catégorie %s', $event->getCategory() ? $event->getCategory()->getName() : ''),
            sprintf("Un nouvel événement vient d'être publié: %s", $event->getTitle())
        );
    }

    private function send(User $user, string $subject, string $body): void
    {
        if (!$user->getEmail()) {
            return;
        }

        $email = (new Email())
            ->from('no-reply@events.local')
            ->to($user->getEmail())
            ->subject($subject)
            ->text($body);

        try {
            $this->mailer->send($email);
        } catch (TransportExceptionInterface $exception) {
            $this->logger->warning('Échec envoi mail', [
                'subject' => $subject,
                'to' => $user->getEmail(),
                'error' => $exception->getMessage(),
            ]);
        }
    }
}
