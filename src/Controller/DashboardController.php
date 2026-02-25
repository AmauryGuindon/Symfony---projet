<?php

namespace App\Controller;

use App\Entity\User;
use App\Service\StatisticsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class DashboardController extends AbstractController
{
    /**
     * @Route("/organizer/dashboard", name="organizer_dashboard", methods={"GET"})
     */
    public function index(StatisticsService $statisticsService): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('dashboard/index.html.twig', [
            'stats' => $statisticsService->getOrganizerStats($user),
        ]);
    }
}
