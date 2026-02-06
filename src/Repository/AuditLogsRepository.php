<?php

namespace App\Repository;

use App\Entity\AuditLogs;
use App\Entity\Users;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<AuditLogs>
 */
class AuditLogsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AuditLogs::class);
    }

    /**
     * Récupère les logs d'audit avec pagination
     */
    public function findAllPaginated(int $page = 1, int $limit = 50): array
    {
        $offset = ($page - 1) * $limit;

        return $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')
            ->addSelect('u')
            ->orderBy('a.createdAt', 'DESC')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Compte le nombre total de logs
     */
    public function countAll(): int
    {
        return $this->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Récupère les logs pour un utilisateur spécifique
     */
    public function findByUser(Users $user, int $limit = 100): array
    {
        return $this->createQueryBuilder('a')
            ->where('a.user = :user')
            ->setParameter('user', $user)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les logs pour une entité spécifique
     */
    public function findByEntity(string $entity, int $entityId, int $limit = 50): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')
            ->addSelect('u')
            ->where('a.entity = :entity')
            ->andWhere('a.entityId = :entityId')
            ->setParameter('entity', $entity)
            ->setParameter('entityId', $entityId)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les logs par action
     */
    public function findByAction(string $action, int $limit = 100): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')
            ->addSelect('u')
            ->where('a.action = :action')
            ->setParameter('action', $action)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les logs dans une période donnée
     */
    public function findByDateRange(\DateTimeInterface $startDate, \DateTimeInterface $endDate): array
    {
        return $this->createQueryBuilder('a')
            ->leftJoin('a.user', 'u')
            ->addSelect('u')
            ->where('a.createdAt >= :startDate')
            ->andWhere('a.createdAt <= :endDate')
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->orderBy('a.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les statistiques d'actions par jour
     */
    public function getActionStatsByDay(int $days = 30): array
    {
        $startDate = new \DateTime("-{$days} days");

        return $this->createQueryBuilder('a')
            ->select('DATE(a.createdAt) as date')
            ->addSelect('COUNT(a.id) as count')
            ->addSelect('a.action')
            ->where('a.createdAt >= :startDate')
            ->setParameter('startDate', $startDate)
            ->groupBy('date, a.action')
            ->orderBy('date', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les utilisateurs les plus actifs
     */
    public function getMostActiveUsers(int $limit = 10): array
    {
        return $this->createQueryBuilder('a')
            ->select('u.email')
            ->addSelect('COUNT(a.id) as actionCount')
            ->leftJoin('a.user', 'u')
            ->where('a.user IS NOT NULL')
            ->groupBy('u.id')
            ->orderBy('actionCount', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Nettoie les anciens logs (pour conformité RGPD)
     */
    public function deleteOldLogs(int $daysToKeep = 365): int
    {
        $date = new \DateTime("-{$daysToKeep} days");

        return $this->createQueryBuilder('a')
            ->delete()
            ->where('a.createdAt < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }
}