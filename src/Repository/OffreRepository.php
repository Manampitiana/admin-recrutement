<?php

namespace App\Repository;

use App\Entity\Offre;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Offre>
 */
class OffreRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Offre::class);
    }

    public function save(Offre $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Offre $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Trouver les offres avec filtres
     */
    public function findByFilters(
        ?string $search = null,
        ?string $status = 'all',
        ?int $companyId = null
    ): array {
        $qb = $this->createQueryBuilder('o')
            ->leftJoin('o.company', 'c')
            ->addSelect('c')
            ->orderBy('o.createdAt', 'DESC');

        if ($search) {
            $qb->andWhere('o.titre LIKE :search OR o.reference LIKE :search OR o.lieu LIKE :search OR c.name LIKE :search')
               ->setParameter('search', '%' . $search . '%');
        }

        if ($status !== 'all') {
            $qb->andWhere('o.statut = :status')
               ->setParameter('status', $status);
        }

        if ($companyId) {
            $qb->andWhere('c.id = :companyId')
               ->setParameter('companyId', $companyId);
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Trouver les offres actives (publiées et non expirées)
     */
    public function findActiveOffres(): array
    {
        $now = new \DateTimeImmutable();

        return $this->createQueryBuilder('o')
            ->andWhere('o.statut = :status')
            ->andWhere('o.expiresAt IS NULL OR o.expiresAt > :now')
            ->setParameter('status', 'publiée')
            ->setParameter('now', $now)
            ->orderBy('o.publishedAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouver les offres par entreprise
     */
    public function findByCompany(int $companyId): array
    {
        return $this->createQueryBuilder('o')
            ->leftJoin('o.company', 'c')
            ->andWhere('c.id = :companyId')
            ->setParameter('companyId', $companyId)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Compter le total des vues
     */
    public function getTotalVues(): int
    {
        $result = $this->createQueryBuilder('o')
            ->select('SUM(o.vues) as totalVues')
            ->getQuery()
            ->getSingleScalarResult();

        return $result ? (int) $result : 0;
    }

    /**
     * Compter le total des candidatures
     */
    // public function getTotalCandidatures(): int
    // {
    //     $result = $this->createQueryBuilder('o')
    //         ->select('SUM(o.candidatures) as totalCandidatures')
    //         ->getQuery()
    //         ->getSingleScalarResult();

    //     return $result ? (int) $result : 0;
    // }

    public function getTotalCandidatures(): int
    {
        return $this->createQueryBuilder('o')
            ->select('COUNT(DISTINCT c.id)') // Utilisez COUNT DISTINCT
            ->leftJoin('o.candidatures', 'c') // Assurez-vous que 'candidatures' correspond au nom de la propriété dans l'entité Offre
            ->getQuery()
            ->getSingleScalarResult();
    }
    /**
     * Statistiques par statut
     */
    public function getStatsByStatus(): array
    {
        $stats = $this->createQueryBuilder('o')
            ->select('o.statut, COUNT(o.id) as count')
            ->groupBy('o.statut')
            ->getQuery()
            ->getResult();

        $result = [
            'total' => 0,
            'brouillon' => 0,
            'publiée' => 0,
            'clôturée' => 0,
        ];

        foreach ($stats as $stat) {
            $result[$stat['statut']] = (int) $stat['count'];
            $result['total'] += (int) $stat['count'];
        }

        return $result;
    }

    /**
     * Incrémenter le nombre de vues d'une offre
     */
    public function incrementVues(int $offreId): void
    {
        $this->createQueryBuilder('o')
            ->update()
            ->set('o.vues', 'o.vues + 1')
            ->where('o.id = :id')
            ->setParameter('id', $offreId)
            ->getQuery()
            ->execute();
    }

    /**
     * Incrémenter le nombre de candidatures d'une offre
     */
    public function incrementCandidatures(int $offreId): void
    {
        $this->createQueryBuilder('o')
            ->update()
            ->set('o.candidatures', 'o.candidatures + 1')
            ->where('o.id = :id')
            ->setParameter('id', $offreId)
            ->getQuery()
            ->execute();
    }







   /**
     * Compter les offres actives par entreprises
     */
    public function countActiveOffersByCompanies(array $companyIds): array
    {
        if (empty($companyIds)) {
            return [];
        }
        
        $qb = $this->createQueryBuilder('o');
        
        return $qb
            ->select('IDENTITY(o.company) as company_id, COUNT(o.id) as offers_count')
            ->where($qb->expr()->in('o.company', ':companyIds'))
            ->andWhere('o.statut = :statut') // ✅ Ovay ho 'statut' fa tsy 'status'
            ->andWhere('o.publishedAt IS NOT NULL')
            ->andWhere($qb->expr()->orX(
                'o.expiresAt IS NULL',
                'o.expiresAt > :now'
            ))
            ->setParameter('companyIds', $companyIds)
            ->setParameter('statut', 'publiée') // ✅ 'publiée' fa tsy 'active'
            ->setParameter('now', new \DateTime())
            ->groupBy('o.company')
            ->getQuery()
            ->getResult();
    }
    
    /**
     * Compter toutes les offres actives
     */
    public function countAllActiveOffers(): int
    {
        $qb = $this->createQueryBuilder('o');
        
        return (int) $qb
            ->select('COUNT(o.id)')
            ->where('o.statut = :statut') // ✅ Ovay ho 'statut'
            ->andWhere('o.publishedAt IS NOT NULL')
            ->andWhere($qb->expr()->orX(
                'o.expiresAt IS NULL',
                'o.expiresAt > :now'
            ))
            ->setParameter('statut', 'publiée') // ✅ 'publiée' fa tsy 'active'
            ->setParameter('now', new \DateTime())
            ->getQuery()
            ->getSingleScalarResult();
    }
    
    /**
     * Trouver les offres actives pour une entreprise
     */
    public function findActiveOffersByCompany(int $companyId): array
    {
        $qb = $this->createQueryBuilder('o');
        
        return $qb
            ->where('o.company = :companyId')
            ->andWhere('o.statut = :statut') // ✅ Ovay ho 'statut'
            ->andWhere('o.publishedAt IS NOT NULL')
            ->andWhere($qb->expr()->orX(
                'o.expiresAt IS NULL',
                'o.expiresAt > :now'
            ))
            ->setParameter('companyId', $companyId)
            ->setParameter('statut', 'publiée') // ✅ 'publiée' fa tsy 'active'
            ->setParameter('now', new \DateTime())
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
