<?php
// src/DataFixtures/CandidatureFixtures.php

namespace App\DataFixtures;

use App\Entity\Candidature;
use App\Entity\Offre;
use App\Entity\CandidateProfile;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class CandidatureFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        echo "🔥 Manomboka mamorona candidatures...\n";
        
        // Créer des candidatures UNIQUEMENT pour les offres publiées
        $offres = $manager->getRepository(Offre::class)->findBy(
            ['statut' => 'publiée']
        );
        
        if (empty($offres)) {
            echo "⚠️ Tsy misy offre publiée.\n";
            return;
        }
        
        echo sprintf("✅ Nahita offre publiée: %d\n", count($offres));
        
        $candidateProfiles = $manager->getRepository(CandidateProfile::class)->findAll();
        
        if (empty($candidateProfiles)) {
            echo "⚠️ Tsy misy profil kandidà.\n";
            return;
        }
        
        echo sprintf("✅ Nahita profil kandidà: %d\n", count($candidateProfiles));
        
        $faker = Factory::create('fr_FR');
        $statuts = ['envoyée', 'en cours'];
        $totalCandidatures = 0;
        
        // Créer un mapping pour éviter les doublons globaux
        $candidaturesCreees = [];
        
        foreach ($offres as $offre) {
            echo sprintf("  ➤ Offre: %s\n", substr($offre->getTitre(), 0, 25));
            
            // Rafraîchir l'offre pour s'assurer qu'elle est managée
            $manager->refresh($offre);
            
            // Créer 2-5 candidatures par offre publiée
            $nbCandidatures = rand(2, 5);
            $nbCreated = 0;
            $tentatives = 0;
            $maxTentatives = $nbCandidatures * 3; // Pour éviter les boucles infinies
            
            while ($nbCreated < $nbCandidatures && $tentatives < $maxTentatives) {
                $tentatives++;
                
                if (empty($candidateProfiles)) break;
                
                $profile = $candidateProfiles[array_rand($candidateProfiles)];
                
                // Rafraîchir le profile pour s'assurer qu'il est managé
                $manager->refresh($profile);
                
                // Créer une clé unique pour éviter les doublons
                $cle = $offre->getId() . '-' . $profile->getId();
                if (isset($candidaturesCreees[$cle])) {
                    continue; // Déjà créé, passer au suivant
                }
                
                try {
                    $candidature = new Candidature();
                    $candidature->setOffre($offre);
                    
                    // Essayer différentes méthodes pour lier le candidat
                    if (method_exists($candidature, 'setCandidateProfile')) {
                        $candidature->setCandidateProfile($profile);
                    } elseif (method_exists($candidature, 'setCandidate')) {
                        $candidature->setCandidate($profile);
                    } else {
                        // Si aucune méthode, passer au suivant
                        continue;
                    }
                    
                    // Date de candidature
                    $minDate = $offre->getPublishedAt() ?: $offre->getCreatedAt();
                    $datePostulation = $faker->dateTimeBetween(
                        $minDate->format('Y-m-d H:i:s'),
                        'now'
                    );
                    $candidature->setDatePostulation(\DateTimeImmutable::createFromMutable($datePostulation));
                    
                    // Statut
                    $candidature->setStatut($faker->randomElement($statuts));
                    
                    // Lettre de motivation (50% de chance)
                    if (rand(0, 100) < 50) {
                        $candidature->setLettreMotivation("Je suis intéressé par cette offre car...");
                    }
                    
                    $manager->persist($candidature);
                    $candidaturesCreees[$cle] = true; // Marquer comme créé
                    $totalCandidatures++;
                    $nbCreated++;
                    
                } catch (\Exception $e) {
                    echo "    ⚠️ Erreur: " . $e->getMessage() . "\n";
                    continue;
                }
            }
            
            echo sprintf("    ✓ %d candidatures\n", $nbCreated);
        }
        
        // Flush une seule fois à la fin
        $manager->flush();
        
        echo sprintf("\n🎉 Vita! Total: %d candidatures\n", $totalCandidatures);
    }
    
    public function getDependencies(): array
    {
        return [
            OffreFixtures::class,
            CandidateFixtures::class,
        ];
    }
}