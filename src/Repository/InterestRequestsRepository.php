<?php

namespace App\Repository;

use App\Entity\InterestRequests;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class InterestRequestsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, InterestRequests::class);
    }
    
    public function findWithFilters(?string $status = null)
    {
        $qb = $this->createQueryBuilder('i')
            ->leftJoin('i.candidate', 'c')
            ->leftJoin('i.company', 'co')
            ->addSelect('c', 'co')
            ->orderBy('i.createdAt', 'DESC');
            
        if ($status && $status !== 'all') {
            $qb->andWhere('i.status = :status')
               ->setParameter('status', $status);
        }
        
        return $qb->getQuery()->getResult();
    }
    
    public function findRecent(int $limit = 10)
    {
        return $this->createQueryBuilder('i')
            ->leftJoin('i.candidate', 'c')
            ->leftJoin('i.company', 'co')
            ->addSelect('c', 'co')
            ->orderBy('i.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
    
    public function findByCompany($companyId)
    {
        return $this->createQueryBuilder('i')
            ->leftJoin('i.candidate', 'c')
            ->leftJoin('i.company', 'co')
            ->where('co.id = :companyId')
            ->setParameter('companyId', $companyId)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
    
    public function findByCandidate($candidateId)
    {
        return $this->createQueryBuilder('i')
            ->leftJoin('i.candidate', 'c')
            ->leftJoin('i.company', 'co')
            ->where('c.id = :candidateId')
            ->setParameter('candidateId', $candidateId)
            ->orderBy('i.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}