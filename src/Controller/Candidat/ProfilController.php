<?php

namespace App\Controller\Candidat;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfilController extends AbstractController
{
    #[Route('/candidat/profil', name: 'app_candidat_profil')]
    public function index(): Response
    {
        return $this->render('candidat/profil/index.html.twig', [
            'controller_name' => 'Candidat/ProfilController',
        ]);
    }
}
