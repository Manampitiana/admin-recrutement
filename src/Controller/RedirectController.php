<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class RedirectController extends AbstractController
{
    #[Route('/company', name: 'old_company_redirect')]
    public function redirectToAdminCompanies(): Response
    {
        return $this->redirectToRoute('admin_companies_index', [], 301);
    }
    
    #[Route('/candidat', name: 'old_candidat_redirect')]
    public function redirectToCandidatInscription(): Response
    {
        return $this->redirectToRoute('app_home', [], 301);
    }
}