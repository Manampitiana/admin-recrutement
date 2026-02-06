<?php

namespace App\Repository;

use App\Entity\GDPRRequests;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<GDPRRequests>
 */
class GDPRRequestsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, GDPRRequests::class);
    }

    /**
     * Trouve les demandes en attente
     */
    public function findPendingRequests(): array
    {
        return $this->createQueryBuilder('g')
            ->where('g.status = :status')
            ->setParameter('status', GDPRRequests::STATUS_PENDING)
            ->orderBy('g.requestDate', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte les demandes par statut
     */
    public function countByStatus(string $status): int
    {
        return $this->count(['status' => $status]);
    }

    /**
     * Compte les demandes par type
     */
    public function countByType(string $type): int
    {
        return $this->count(['requestType' => $type]);
    }

    /**
     * Trouve les demandes en retard
     */
    public function findOverdueRequests(): array
    {
        $now = new \DateTimeImmutable();
        
        return $this->createQueryBuilder('g')
            ->where('g.deadline < :now')
            ->andWhere('g.status = :status')
            ->setParameter('now', $now)
            ->setParameter('status', GDPRRequests::STATUS_PENDING)
            ->orderBy('g.deadline', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Statistiques générales
     */
    public function getStats(): array
    {
        return [
            'total' => $this->count([]),
            'pending' => $this->countByStatus(GDPRRequests::STATUS_PENDING),
            'processing' => $this->countByStatus(GDPRRequests::STATUS_PROCESSING),
            'completed' => $this->countByStatus(GDPRRequests::STATUS_COMPLETED),
            'rejected' => $this->countByStatus(GDPRRequests::STATUS_REJECTED),
            'overdue' => count($this->findOverdueRequests()),
            'by_type' => [
                'access' => $this->countByType(GDPRRequests::TYPE_ACCESS),
                'deletion' => $this->countByType(GDPRRequests::TYPE_DELETION),
                'modification' => $this->countByType(GDPRRequests::TYPE_MODIFICATION),
                'portability' => $this->countByType(GDPRRequests::TYPE_PORTABILITY),
                'objection' => $this->countByType(GDPRRequests::TYPE_OBJECTION),
                'limitation' => $this->countByType(GDPRRequests::TYPE_LIMITATION),
            ]
        ];
    }

    /**
     * Trouve les demandes d'un utilisateur
     */
    public function findByUser(int $userId): array
    {
        return $this->createQueryBuilder('g')
            ->where('g.user = :userId')
            ->setParameter('userId', $userId)
            ->orderBy('g.requestDate', 'DESC')
            ->getQuery()
            ->getResult();
    }
}