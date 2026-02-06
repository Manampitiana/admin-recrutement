<?php

namespace App\Repository;

use App\Entity\LegalContent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LegalContent>
 */
class LegalContentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LegalContent::class);
    }

    /**
     * Trouve tous les contenus légaux groupés par type
     * 
     * @return array<string, array<LegalContent>>
     */
    public function findAllGroupedByType(): array
    {
        $contents = $this->findAll();
        
        $grouped = [];
        foreach ($contents as $content) {
            $type = $content->getType();
            if (!isset($grouped[$type])) {
                $grouped[$type] = [];
            }
            $grouped[$type][] = $content;
        }
        
        return $grouped;
    }

    /**
     * Trouve un contenu légal actif par type et langue
     */
    public function findActiveByTypeAndLanguage(string $type, string $language): ?LegalContent
    {
        return $this->findOneBy([
            'type' => $type,
            'language' => $language,
            'isActive' => true
        ]);
    }

    /**
     * Trouve tous les contenus actifs d'un type donné
     * 
     * @return LegalContent[]
     */
    public function findActiveByType(string $type): array
    {
        return $this->findBy([
            'type' => $type,
            'isActive' => true
        ], ['language' => 'ASC']);
    }

    /**
     * Vérifie si un contenu existe pour un type et une langue
     */
    public function existsForTypeAndLanguage(string $type, string $language): bool
    {
        $count = $this->count([
            'type' => $type,
            'language' => $language
        ]);
        
        return $count > 0;
    }
    public function countActiveConsents(): int
    {
        return (int) $this->createQueryBuilder('lc')
            ->select('COUNT(lc.id)')
            ->where('lc.isActive = true')
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function getAvailableLanguages(): array
    {
        $result = $this->createQueryBuilder('lc')
            ->select('DISTINCT lc.language')
            ->where('lc.isActive = true')
            ->getQuery()
            ->getResult();

        // Le résultat est un tableau de tableaux avec la clé 'language'
        return array_map(function($item) {
            return $item['language'];
        }, $result);
    }

    public function findAvailableLanguagesForType(string $type): array
    {
        $allowedLanguages = match($type) {
            'mentions_legales' => ['de'],
            'terms_conditions' => ['de'],
            'privacy_policy' => ['de', 'vi', 'en'],
            'cookies' => ['de', 'vi', 'en'],
            default => [],
        };
        
        $existingLanguages = $this->createQueryBuilder('l')
            ->select('DISTINCT l.language')
            ->where('l.type = :type')
            ->andWhere('l.isActive = true')
            ->setParameter('type', $type)
            ->getQuery()
            ->getSingleColumnResult();
        
        return array_diff($allowedLanguages, $existingLanguages);
    }

    public function getLastUpdated(): ?\DateTimeInterface
    {
        $result = $this->createQueryBuilder('lc')
            ->select('MAX(lc.updatedAt) as lastUpdate')
            ->getQuery()
            ->getSingleScalarResult();

        if ($result === null) {
            return null;
        }

        return new \DateTimeImmutable($result);
    }

    public function getDocumentsGroupedByType(): array
    {
        return $this->createQueryBuilder('lc')
            ->where('lc.isActive = true')
            ->orderBy('lc.type', 'ASC')
            ->addOrderBy('lc.version', 'DESC') // 👈 Trier par version DESC
            ->addOrderBy('lc.language', 'ASC')
            ->getQuery()
            ->getResult();
    }
    public function createDocument(LegalContent $document): LegalContent
    {
        // Makà version ambony indrindra amin'ny type
        $lastVersion = $this->createQueryBuilder('l')
            ->select('l.version')
            ->where('l.type = :type')
            ->setParameter('type', $document->getType())
            ->orderBy('l.createdAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        
        // Raha tsy misy version teo aloha
        if (!$lastVersion) {
            $document->setVersion('v1.0');
        } else {
            // Increment version
            $current = $lastVersion['version'];
            $document->setVersion($this->incrementVersion($current));
        }
        
        $this->_em->persist($document);
        $this->_em->flush();
        
        return $document;
    }

    private function incrementVersion(string $currentVersion): string
    {
        // Esory ny 'v' raha misy
        if (str_starts_with($currentVersion, 'v')) {
            $currentVersion = substr($currentVersion, 1);
        }
        
        $parts = explode('.', $currentVersion);
        $major = (int)($parts[0] ?? 0);
        $minor = (int)($parts[1] ?? 0);
        
        // Increment minor
        $minor++;
        
        // Raha minor >= 10, increment major
        if ($minor >= 10) {
            $major++;
            $minor = 0;
        }
        
        return 'v' . $major . '.' . $minor;
    }
}