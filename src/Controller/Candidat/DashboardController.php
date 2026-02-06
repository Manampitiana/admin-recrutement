<?php

namespace App\Controller\Candidat;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class DashboardController extends AbstractController
{
    #[Route('/candidat/dashboard', name: 'app_candidat_dashboard')]
    public function index(): Response
    {
        return $this->render('candidat/dashboard/index.html.twig', [
            'controller_name' => 'Candidat/DashboardController',
        ]);
    }
}
