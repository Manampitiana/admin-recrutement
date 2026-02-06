<?php
namespace App\Service;

use App\Entity\Users;
use Doctrine\ORM\EntityManagerInterface;

class AdminStatsService
{
    public function __construct(
        private EntityManagerInterface $entityManager
    ) {}
    
    /**
     * Haka statistiques feno ho an'ny admin iray
     */
    public function getAdminStats(Users $admin, string $period = 'month'): array
    {
        $startDate = $this->getStartDate($period);
        
        return [
            'totalActions' => $this->getTotalActions($admin, $startDate),
            'jobsCreated' => $this->getJobsCreated($admin, $startDate),
            'companiesApproved' => $this->getCompaniesApproved($admin, $startDate),
            'applicationsProcessed' => $this->getApplicationsProcessed($admin, $startDate),
            'activityChart' => $this->getActivityChartData($admin, $period),
            'distributionChart' => $this->getDistributionChartData($admin, $startDate),
            'topActions' => $this->getTopActions($admin, $startDate),
            'recentActivities' => $this->getRecentActivities($admin, 10),
        ];
    }
    
    /**
     * Haka total actions
     */
    private function getTotalActions(Users $admin, \DateTime $startDate): int
    {
        try {
            $qb = $this->entityManager->createQueryBuilder();
            
            return (int) $qb->select('COUNT(a.id)')
                ->from('App\Entity\AuditLogs', 'a')
                ->where('a.user = :admin')
                ->andWhere('a.createdAt >= :startDate')
                ->setParameter('admin', $admin)
                ->setParameter('startDate', $startDate)
                ->getQuery()
                ->getSingleScalarResult();
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    /**
     * Haka offres créées
     */
    private function getJobsCreated(Users $admin, \DateTime $startDate): int
    {
        try {
            $qb = $this->entityManager->createQueryBuilder();
            
            // Haka offres avy @ companies an'ity admin ity
            return (int) $qb->select('COUNT(o.id)')
                ->from('App\Entity\Offre', 'o')
                ->join('o.company', 'c') // Raha misy relation
                ->join('c.user', 'u')    // Companies -> User
                ->where('u.id = :admin')
                ->andWhere('o.created_at >= :startDate')
                ->setParameter('admin', $admin->getId())
                ->setParameter('startDate', $startDate)
                ->getQuery()
                ->getSingleScalarResult();
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    /**
     * Haka entreprises validées
     */
    private function getCompaniesApproved(Users $admin, \DateTime $startDate): int
    {
        try {
            $qb = $this->entityManager->createQueryBuilder();
            
            // Simple version: haka companies rehetra created @ period
            return (int) $qb->select('COUNT(c.id)')
                ->from('App\Entity\Companies', 'c')
                ->where('c.created_at >= :startDate')
                ->setParameter('startDate', $startDate)
                ->getQuery()
                ->getSingleScalarResult();
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    /**
     * Haka candidatures traitées
     */
    private function getApplicationsProcessed(Users $admin, \DateTime $startDate): int
    {
        try {
            $qb = $this->entityManager->createQueryBuilder();
            
            // Raha misy Candidature entity
            return (int) $qb->select('COUNT(c.id)')
                ->from('App\Entity\Candidature', 'c')
                ->where('c.datePostulation >= :startDate')
                ->setParameter('startDate', $startDate)
                ->getQuery()
                ->getSingleScalarResult();
        } catch (\Exception $e) {
            return 0;
        }
    }
    
    /**
     * Haka data ho an'ny activity chart
     */
    private function getActivityChartData(Users $admin, string $period): array
    {
        $days = $period === 'week' ? 7 : ($period === 'month' ? 30 : 365);
        $labels = [];
        $data = [];
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = new \DateTime("-{$i} days");
            $startOfDay = clone $date;
            $startOfDay->setTime(0, 0, 0);
            $endOfDay = clone $date;
            $endOfDay->setTime(23, 59, 59);
            
            // Label
            if ($period === 'week') {
                $labels[] = $date->format('D'); // Lun, Mar, etc.
            } elseif ($period === 'month') {
                $labels[] = $date->format('d'); // 1, 2, 3, etc.
            } else {
                $labels[] = $date->format('M'); // Jan, Fév, etc.
            }
            
            // Count actions for this day
            try {
                $qb = $this->entityManager->createQueryBuilder();
                $count = (int) $qb->select('COUNT(a.id)')
                    ->from('App\Entity\AuditLogs', 'a')
                    ->where('a.user = :admin')
                    ->andWhere('a.createdAt BETWEEN :start AND :end')
                    ->setParameter('admin', $admin)
                    ->setParameter('start', $startOfDay)
                    ->setParameter('end', $endOfDay)
                    ->getQuery()
                    ->getSingleScalarResult();
                
                $data[] = $count;
            } catch (\Exception $e) {
                $data[] = 0;
            }
        }
        
        return [
            'labels' => $labels,
            'data' => $data
        ];
    }
    
    /**
     * Haka répartition des actions
     */
    private function getDistributionChartData(Users $admin, \DateTime $startDate): array
    {
        $jobs = $this->getJobsCreated($admin, $startDate);
        $companies = $this->getCompaniesApproved($admin, $startDate);
        $applications = $this->getApplicationsProcessed($admin, $startDate);
        // $messages = $this->getMessagesCount($admin, $startDate);
        $others = $this->getOtherActionsCount($admin, $startDate);
        
        return [
            'labels' => [
                'Offres créées', 
                'Entreprises validées', 
                'Candidatures', 
                'Messages', 
                'Autres'
            ],
            'data' => [$jobs, $companies, $applications, $others]
        ];
    }
    
    /**
     * Haka top actions
     */
    private function getTopActions(Users $admin, \DateTime $startDate): array
    {
        $jobs = $this->getJobsCreated($admin, $startDate);
        $companies = $this->getCompaniesApproved($admin, $startDate);
        $applications = $this->getApplicationsProcessed($admin, $startDate);
        // $messages = $this->getMessagesCount($admin, $startDate);
        
        $actions = [
            [
                'name' => 'Création d\'offres',
                'description' => 'Nouvelles offres d\'emploi',
                'count' => $jobs,
                'icon' => 'briefcase',
                'color' => 'blue'
            ],
            [
                'name' => 'Validation entreprises',
                'description' => 'Entreprises approuvées',
                'count' => $companies,
                'icon' => 'building',
                'color' => 'green'
            ],
            [
                'name' => 'Traitement candidatures',
                'description' => 'Candidatures examinées',
                'count' => $applications,
                'icon' => 'users',
                'color' => 'purple'
            ],
            // [
            //     'name' => 'Envoi de messages',
            //     'description' => 'Messages aux utilisateurs',
            //     // 'count' => $messages,
            //     'icon' => 'envelope',
            //     'color' => 'yellow'
            // ]
        ];
        
        // Trier par count descending
        usort($actions, fn($a, $b) => $b['count'] <=> $a['count']);
        
        return array_slice($actions, 0, 4);
    }
    
    
    /**
     * Haka activités récentes
     */
    private function getRecentActivities(Users $admin, int $limit = 10): array
    {
        $qb = $this->entityManager->createQueryBuilder();
        
        $logs = $qb->select('a')
            ->from('App\Entity\AuditLogs', 'a')
            ->where('a.user = :admin')
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setParameter('admin', $admin)
            ->getQuery()
            ->getResult();
        
        $activities = [];
        
        foreach ($logs as $log) {
            $activities[] = [
                'description' => $this->formatActivityDescription($log),
                'date' => $log->getCreatedAt(),
                'icon' => $this->getActivityIcon($log->getAction()),
                'color' => $this->getActivityColor($log->getAction()),
                'status' => $this->getActivityStatus($log),
                'statusColor' => $this->getActivityStatusColor($log)
            ];
        }
        
        return $activities;
    }
    
    // Helper methods
    
    private function getStartDate(string $period): \DateTime
    {
        return match($period) {
            'week' => new \DateTime('-7 days'),
            'month' => new \DateTime('-30 days'),
            'year' => new \DateTime('-1 year'),
            default => new \DateTime('-30 days')
        };
    }
    
    // private function getMessagesCount(Users $admin, \DateTime $startDate): int
    // {
    //     // Raha misy Message entity
    //     $qb = $this->entityManager->createQueryBuilder();
        
    //     return (int) $qb->select('COUNT(m.id)')
    //         ->from('App\Entity\Message', 'm')
    //         ->where('m.sender = :admin')
    //         ->andWhere('m.sentAt >= :startDate')
    //         ->setParameter('admin', $admin)
    //         ->setParameter('startDate', $startDate)
    //         ->getQuery()
    //         ->getSingleScalarResult();
    // }
    
    private function getOtherActionsCount(Users $admin, \DateTime $startDate): int
    {
        // Autres actions tsy voatanisa
        $total = $this->getTotalActions($admin, $startDate);
        $jobs = $this->getJobsCreated($admin, $startDate);
        $companies = $this->getCompaniesApproved($admin, $startDate);
        $applications = $this->getApplicationsProcessed($admin, $startDate);
        // $messages = $this->getMessagesCount($admin, $startDate);
        
        return max(0, $total - $jobs - $companies - $applications);
    }
    
    private function formatActivityDescription($log): string
    {
        // Format description araka ny action type
        return match($log->getAction()) {
            'job_created' => sprintf('Création de l\'offre "%s"', $log->getDetails()['title'] ?? 'Sans titre'),
            'company_approved' => sprintf('Validation de l\'entreprise "%s"', $log->getDetails()['name'] ?? ''),
            'application_processed' => 'Traitement de candidatures',
            default => $log->getAction()
        };
    }
    
    private function getActivityIcon(string $action): string
    {
        return match($action) {
            'job_created' => 'plus',
            'company_approved' => 'check',
            'application_processed' => 'file-alt',
            'permissions_updated' => 'user-shield',
            'report_generated' => 'chart-bar',
            default => 'circle'
        };
    }
    
    private function getActivityColor(string $action): string
    {
        return match($action) {
            'job_created' => 'blue',
            'company_approved' => 'green',
            'application_processed' => 'purple',
            'permissions_updated' => 'purple',
            'report_generated' => 'yellow',
            default => 'gray'
        };
    }
    
    private function getActivityStatus($log): string
    {
        return match($log->getAction()) {
            'job_created' => 'Publié',
            'company_approved' => 'Approuvé',
            'application_processed' => 'Traité',
            default => 'Complété'
        };
    }
    
    private function getActivityStatusColor($log): string
    {
        return match($log->getAction()) {
            'job_created' => 'green',
            'company_approved' => 'green',
            'application_processed' => 'blue',
            default => 'green'
        };
    }
}