<?php
// src/Repository/CandidatureRepository.php
namespace App\Repository;

use App\Entity\Candidature;
use App\Entity\CandidateProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class CandidatureRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Candidature::class);
    }

    /**
     * Récupérer les candidatures pour une offre
     */
    public function findByOffre(int $offreId): array
{
    // D'abord, on récupère le nom de la classe de l'entité Candidature
    $metadata = $this->getEntityManager()->getClassMetadata('App\Entity\Candidature');
    $fieldNames = $metadata->getAssociationNames();
    
    $qb = $this->createQueryBuilder('c')
        ->where('c.offre = :offreId')
        ->setParameter('offreId', $offreId)
        ->orderBy('c.datePostulation', 'DESC');
    
    // Si la propriété s'appelle 'candidate' (relation vers CandidateProfile)
    if (in_array('candidate', $fieldNames)) {
        $qb->leftJoin('c.candidate', 'cp')
           ->leftJoin('cp.user', 'u')
           ->addSelect('cp', 'u');
    }
    // Si la propriété s'appelle 'candidateProfile'
    elseif (in_array('candidateProfile', $fieldNames)) {
        $qb->leftJoin('c.candidateProfile', 'cp')
           ->leftJoin('cp.user', 'u')
           ->addSelect('cp', 'u');
    }
    // Si la propriété s'appelle 'user' (relation directe vers Users)
    elseif (in_array('user', $fieldNames)) {
        $qb->leftJoin('c.user', 'u')
           ->addSelect('u');
    }
    
    return $qb->getQuery()->getResult();
}

    /**
     * Statistiques pour une offre
     */
    public function getStatsForOffre(int $offreId): array
    {
        $qb = $this->createQueryBuilder('c')
            ->select('c.statut, COUNT(c.id) as count')
            ->where('c.offre = :offreId')
            ->setParameter('offreId', $offreId)
            ->groupBy('c.statut');

        $results = $qb->getQuery()->getResult();

        $stats = [
            'total' => 0,
            'new' => 0,
            'inProgress' => 0,
            'accepted' => 0,
            'rejected' => 0,
        ];

        foreach ($results as $row) {
            $stats['total'] += $row['count'];
            switch ($row['statut']) {
                case 'envoyée': $stats['new'] = $row['count']; break;
                case 'en cours': $stats['inProgress'] = $row['count']; break;
                case 'acceptée': $stats['accepted'] = $row['count']; break;
                case 'rejetée': $stats['rejected'] = $row['count']; break;
            }
        }

        return $stats;
    }

    /**
     * Candidatures récentes
     */
    public function findRecentCandidatures(int $limit = 10): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.offre', 'o')
            ->leftJoin('c.candidateProfile', 'cp')
            ->leftJoin('cp.user', 'u')
            ->addSelect('o', 'cp', 'u')
            ->orderBy('c.datePostulation', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }
}