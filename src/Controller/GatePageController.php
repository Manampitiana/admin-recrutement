<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GatePageController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function index(): Response
    {
        return $this->render('gate_page/index.html.twig', [
            'page_title' => 'Plateforme Recrutement Vietnam → Allemagne'
        ]);
    }
    
    #[Route('/candidat/inscription', name: 'candidat_inscription')]
    public function candidatInscription(): Response
    {
        return $this->render('gate_page/candidat_inscription.html.twig', [
            'page_title' => 'Inscription Candidat'
        ]);
    }
    
    #[Route('/entreprise/inscription', name: 'entreprise_inscription')]
    public function entrepriseInscription(): Response
    {
        return $this->render('gate_page/entreprise_inscription.html.twig', [
            'page_title' => 'Inscription Entreprise'
        ]);
    }
}