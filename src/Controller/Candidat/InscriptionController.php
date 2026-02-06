<?php

namespace App\Controller\Candidat;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class InscriptionController extends AbstractController
{
    #[Route('/candidat/inscription', name: 'app_candidat_inscription')]
    public function index(): Response
    {
        return $this->render('candidat/inscription/index.html.twig', [
            'controller_name' => 'Candidat/InscriptionController',
        ]);
    }
}
