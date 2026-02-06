<?php

namespace App\Controller\Admin;

use App\Repository\UsersRepository;
use App\Repository\CandidateProfileRepository;
use App\Repository\CompaniesRepository;
use App\Repository\InterestRequestsRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin-dashboard')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'admin_dashboard')]
    public function index(
        UsersRepository $usersRepository,
        CandidateProfileRepository $candidateRepository,
        CompaniesRepository $companyRepository,
        InterestRequestsRepository $interestRepository
    ): Response {
        // ========================================
        // FONCTION HELPER: Compter avec exclusion 'inactive' ET 'deleted'
        // ========================================
        $countByStatus = function($role, $status) use ($usersRepository) {
            $qb = $usersRepository->createQueryBuilder('u')
                ->select('COUNT(u.id)')
                ->where('u.role = :role');
            
            if ($status === null) {
                // ✅ Pour le TOTAL: exclure 'inactive' ET 'deleted'
                $qb->andWhere('u.status NOT IN (:excluded)')
                   ->setParameter('excluded', ['inactive', 'deleted']);
            } else {
                // Pour un statut spécifique
                $qb->andWhere('u.status = :status')
                   ->setParameter('status', $status);
            }
            
            $qb->setParameter('role', $role);
            
            return (int)$qb->getQuery()->getSingleScalarResult();
        };

         // Récupérer toutes les données
         $candidates = $candidateRepository->findAll();
         $companies = $companyRepository->findAll();
         $interests = $interestRepository->findAll();
         
         // Calculer les stats pour les intérêts
         $pendingInterests = array_filter($interests, fn($i) => $i->getStatus() === 'sent');
         $processedInterests = array_filter($interests, fn($i) => in_array($i->getStatus(), ['reviewed', 'approved', 'rejected']));
        
        // ========================================
        // STATISTIQUES RÉELLES
        // ========================================
        $stats = [
            'candidates' => [
                'total' => $countByStatus('CANDIDATE', null),
                'validated' => $countByStatus('CANDIDATE', 'validated'),
                'pending' => $countByStatus('CANDIDATE', 'pending'),
                'rejected' => $countByStatus('CANDIDATE', 'rejected'),
                'incomplete' => $countByStatus('CANDIDATE', 'incomplete'),
            ],
            'companies' => [
                'total' => $countByStatus('COMPANY', null),
                'validated' => $countByStatus('COMPANY', 'validated'),
                'pending' => $countByStatus('COMPANY', 'pending'),
                'rejected' => $countByStatus('COMPANY', 'rejected'),
            ],
            'interests' => [
                'total' => count($interests),
                'pending' => count($pendingInterests),
                'processed' => count($processedInterests),
                // Détails supplémentaires si besoin
                'sent' => count(array_filter($interests, fn($i) => $i->getStatus() === 'sent')),
                'reviewed' => count(array_filter($interests, fn($i) => $i->getStatus() === 'reviewed')),
                'approved' => count(array_filter($interests, fn($i) => $i->getStatus() === 'approved')),
                'rejected' => count(array_filter($interests, fn($i) => $i->getStatus() === 'rejected')),
            ],
        ];
        
        // ========================================
        // ✅ STATISTIQUES SUPPLÉMENTAIRES (optionnel)
        // Pour afficher le nombre de comptes supprimés/inactifs
        // ========================================
        $deletedCounts = [
            'candidates_deleted' => $usersRepository->count([
                'role' => 'CANDIDATE', 
                'status' => 'deleted'
            ]),
            'candidates_inactive' => $usersRepository->count([
                'role' => 'CANDIDATE', 
                'status' => 'inactive'
            ]),
            'companies_deleted' => $usersRepository->count([
                'role' => 'COMPANY', 
                'status' => 'deleted'
            ]),
            'companies_inactive' => $usersRepository->count([
                'role' => 'COMPANY', 
                'status' => 'inactive'
            ]),
        ];
        
        // // ========================================
        // // ACTIVITÉS RÉCENTES (exclure les comptes supprimés)
        // // ========================================
        // $recentActivities = [
        //     ['icon' => 'user-plus', 'color' => 'success', 'text' => 'Nouveau candidat inscrit', 'time' => '10 min'],
        //     ['icon' => 'building', 'color' => 'info', 'text' => 'Entreprise validée', 'time' => '2h'],
        //     ['icon' => 'envelope', 'color' => 'warning', 'text' => 'Nouvelle demande d\'intérêt', 'time' => '5h'],
        //     ['icon' => 'check-circle', 'color' => 'primary', 'text' => '3 profils candidats validés', 'time' => '1j'],
        // ];
        
        // // ✅ Si vous voulez afficher les suppressions dans les activités
        // if ($deletedCounts['candidates_deleted'] > 0 || $deletedCounts['companies_deleted'] > 0) {
        //     $recentActivities[] = [
        //         'icon' => 'user-slash', 
        //         'color' => 'error', 
        //         'text' => 'Comptes anonymisés (RGPD)', 
        //         'time' => '3j'
        //     ];
        // }
    
        // return $this->render('admin/dashboard/dashboard.html.twig', [
        //     'stats' => $stats,
        //     'deleted_counts' => $deletedCounts, // ✅ Optionnel: pour debug
        //     'activities' => $recentActivities,
        // ]);
         
        // ========================================
        // ACTIVITÉS RÉCENTES (Dynamique)
        // ========================================
        $recentActivities = [];
        
        // 1. Derniers candidats inscrits (24 dernières heures)
        $recentCandidates = $candidateRepository->createQueryBuilder('c')
            ->leftJoin('c.user', 'u')
            ->where('u.createdAt >= :last24h')
            ->andWhere('u.status NOT IN (:excluded)')
            ->setParameter('last24h', new \DateTime('-24 hours'))
            ->setParameter('excluded', ['inactive', 'deleted'])
            ->orderBy('u.createdAt', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
        
        foreach ($recentCandidates as $candidate) {
            $timeDiff = $this->getTimeDifference($candidate->getUser()->getCreatedAt());
            $recentActivities[] = [
                'icon' => 'user-plus',
                'color' => 'success',
                'text' => 'Nouveau candidat: ' . $candidate->getFirstName() . ' ' . $candidate->getLastName(),
                'time' => $timeDiff,
                'type' => 'candidate',
                'id' => $candidate->getId()
            ];
        }
        
        // 2. Dernières entreprises inscrites
        $recentCompanies = $companyRepository->createQueryBuilder('c')
            ->leftJoin('c.user', 'u')
            ->where('u.createdAt >= :last24h')
            ->andWhere('u.status NOT IN (:excluded)')
            ->setParameter('last24h', new \DateTime('-24 hours'))
            ->setParameter('excluded', ['inactive', 'deleted'])
            ->orderBy('u.createdAt', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
        
        foreach ($recentCompanies as $company) {
            $timeDiff = $this->getTimeDifference($company->getUser()->getCreatedAt());
            $status = $company->getUser()->getStatus();
            $statusText = $status === 'validated' ? 'validée' : 'en attente';
            $recentActivities[] = [
                'icon' => 'building',
                'color' => $status === 'validated' ? 'info' : 'warning',
                'text' => 'Entreprise ' . $statusText . ': ' . $company->getCompanyName(),
                'time' => $timeDiff,
                'type' => 'company',
                'id' => $company->getId()
            ];
        }
        
        // 3. Dernières demandes d'intérêt
        $recentInterests = $interestRepository->createQueryBuilder('i')
            ->where('i.createdAt >= :last24h')
            ->setParameter('last24h', new \DateTime('-24 hours'))
            ->orderBy('i.createdAt', 'DESC')
            ->setMaxResults(4)
            ->getQuery()
            ->getResult();
        
        foreach ($recentInterests as $interest) {
            $timeDiff = $this->getTimeDifference($interest->getCreatedAt());
            $candidate = $interest->getCandidate();
            $company = $interest->getCompany();
            
            $candidateName = $candidate ? $candidate->getFirstName() . ' ' . $candidate->getLastName() : 'Candidat inconnu';
            $companyName = $company ? $company->getCompanyName() : 'Entreprise inconnue';
            
            $recentActivities[] = [
                'icon' => 'envelope',
                'color' => 'warning',
                'text' => 'Nouvelle demande: ' . $candidateName . ' → ' . $companyName,
                'time' => $timeDiff,
                'type' => 'interest',
                'id' => $interest->getId()
            ];
        }
        
        // 4. Validations récentes
        $recentValidations = $usersRepository->createQueryBuilder('u')
            ->where('u.updatedAt >= :last24h')
            ->andWhere('u.status = :status')
            ->andWhere('u.role IN (:roles)')
            ->setParameter('last24h', new \DateTime('-24 hours'))
            ->setParameter('status', 'validated')
            ->setParameter('roles', ['CANDIDATE', 'COMPANY'])
            ->orderBy('u.updatedAt', 'DESC')
            ->setMaxResults(3)
            ->getQuery()
            ->getResult();
        
        foreach ($recentValidations as $user) {
            $timeDiff = $this->getTimeDifference($user->getUpdatedAt());
            $roleText = $user->getRole() === 'CANDIDATE' ? 'candidat' : 'entreprise';
            $recentActivities[] = [
                'icon' => 'check-circle',
                'color' => 'primary',
                'text' => 'Compte ' . $roleText . ' validé',
                'time' => $timeDiff,
                'type' => 'validation',
                'id' => $user->getId()
            ];
        }
        
        // Trier les activités par date (plus récent en premier)
        usort($recentActivities, function($a, $b) {
            return $this->getTimeValue($b['time']) <=> $this->getTimeValue($a['time']);
        });
        
        // Garder seulement les 8 plus récentes
        $recentActivities = array_slice($recentActivities, 0, 8);
        
        return $this->render('admin/dashboard/dashboard.html.twig', [
            'stats' => $stats,
            'activities' => $recentActivities,
        ]);
    }
    
    /**
     * Helper function pour formater la différence de temps
     */
    private function getTimeDifference(\DateTimeInterface $date): string
    {
        $now = new \DateTime();
        $diff = $now->diff($date);
        
        if ($diff->y > 0) {
            return $diff->y . ' an' . ($diff->y > 1 ? 's' : '');
        } elseif ($diff->m > 0) {
            return $diff->m . ' mois';
        } elseif ($diff->d > 0) {
            return $diff->d . ' jour' . ($diff->d > 1 ? 's' : '');
        } elseif ($diff->h > 0) {
            return $diff->h . ' heure' . ($diff->h > 1 ? 's' : '');
        } elseif ($diff->i > 0) {
            return $diff->i . ' minute' . ($diff->i > 1 ? 's' : '');
        } else {
            return 'À l\'instant';
        }
    }
    
    /**
     * Helper function pour trier par temps
     */
    private function getTimeValue(string $timeString): int
    {
        if (strpos($timeString, 'an') !== false) {
            return (int)$timeString * 365 * 24 * 60;
        } elseif (strpos($timeString, 'mois') !== false) {
            return (int)$timeString * 30 * 24 * 60;
        } elseif (strpos($timeString, 'jour') !== false) {
            return (int)$timeString * 24 * 60;
        } elseif (strpos($timeString, 'heure') !== false) {
            return (int)$timeString * 60;
        } elseif (strpos($timeString, 'minute') !== false) {
            return (int)$timeString;
        } else {
            return 0;
        }
    
    }
}