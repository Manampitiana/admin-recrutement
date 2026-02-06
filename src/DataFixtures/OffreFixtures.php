<?php

namespace App\DataFixtures;

use App\Entity\Offre;
use App\Entity\Companies;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Faker\Factory;

class OffreFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        
        // Récupérer toutes les entreprises
        $companies = $manager->getRepository(Companies::class)->findAll();
        
        if (empty($companies)) {
            throw new \Exception('Aucune entreprise trouvée. Veuillez exécuter CompaniesFixtures d\'abord.');
        }

        // Options disponibles
        $typesContrat = ['CDI', 'CDD', 'Stage', 'Alternance', 'Freelance'];
        $lieux = ['Paris', 'Lyon', 'Marseille', 'Toulouse', 'Nantes', 'Bordeaux', 'Lille', 'Strasbourg'];
        $statuts = ['brouillon', 'publiée', 'clôturée'];
        
        // Créer 20 offres
        for ($i = 1; $i <= 20; $i++) {
            $offre = new Offre();
            
            // Sélectionner une entreprise aléatoire
            $company = $companies[array_rand($companies)];
            
            
            $offre->setTitre($this->generateTitre($faker, $i));
            $offre->setDescription($this->generateDescription($faker));
            $offre->setTypeContrat($typesContrat[array_rand($typesContrat)]);
            $offre->setLieu($lieux[array_rand($lieux)]);
            
            // Générer référence unique
            $offre->setReference("JOB-" . date('Y') . "-" . str_pad($i, 3, '0', STR_PAD_LEFT));
            
            // Statut aléatoire
            $statut = $statuts[array_rand($statuts)];
            $offre->setStatut($statut);
            
            // Dates
            $dateCreation = $faker->dateTimeBetween('-3 months', 'now');
            $offre->setCreatedAt(\DateTimeImmutable::createFromMutable($dateCreation));
            
            // Si publiée, ajouter une date de publication
            if ($statut === 'publiée') {
                $offre->setPublishedAt(\DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween($dateCreation, 'now')
                ));
                
                // Date d'expiration pour les offres publiées
                if (method_exists($offre, 'setExpiresAt')) {
                    $offre->setExpiresAt(\DateTimeImmutable::createFromMutable(
                        $faker->dateTimeBetween('+15 days', '+60 days')
                    ));
                }
            }
            
            // Si clôturée, ajouter une date de clôture
            if ($statut === 'clôturée' && method_exists($offre, 'setClosedAt')) {
                $offre->setClosedAt(\DateTimeImmutable::createFromMutable(
                    $faker->dateTimeBetween($dateCreation, 'now')
                ));
            }
            
            // Nombre de vues aléatoire (uniquement pour les offres publiées)
            if (method_exists($offre, 'setVues')) {
                $offre->setVues($statut === 'publiée' ? $faker->numberBetween(50, 500) : 0);
            }
            
            // Utiliser l'entreprise
            $offre->setCompany($company);
            
            // Salaire (si la méthode existe)
            if (method_exists($offre, 'setSalaire')) {
                $offre->setSalaire($faker->numberBetween(25000, 70000));
            }
            
            // Si la méthode setSalaireMin existe (ancienne version)
            if (method_exists($offre, 'setSalaireMin')) {
                $offre->setSalaireMin('30000');
                $offre->setSalaireMax('45000');
            }
            
            // Expérience requise - CORRECTION ICI : utiliser un entier
            $offre->setExperienceRequise($faker->numberBetween(0, 5)); // 0 à 5 années
            
            // Secteurs (si la méthode existe)
            if (method_exists($offre, 'setSecteurs')) {
                $secteurs = ['Informatique', 'Finance', 'Santé', 'Commerce', 'Industrie'];
                $offre->setSecteurs([$secteurs[array_rand($secteurs)]]);
            }
            
            // Domaine (alternative à secteurs)
            if (method_exists($offre, 'setDomaine')) {
                $domaines = ['Informatique', 'Finance', 'Construction', 'Santé', 'Commerce'];
                $offre->setDomaine($domaines[array_rand($domaines)]);
            }
            
            // Compétences requises
            if (method_exists($offre, 'setCompetences')) {
                $competences = ['PHP', 'Symfony', 'JavaScript', 'React', 'Vue.js', 'MySQL', 'Git', 'Docker'];
                shuffle($competences);
                $selected = array_slice($competences, 0, rand(3, 6));
                $offre->setCompetences(implode(', ', $selected));
            }
            
            // Télétravail possible
            if (method_exists($offre, 'setTeletravailPossible')) {
                $offre->setTeletravailPossible(rand(0, 1) === 1);
            }
            
            // Niveau d'étude
            if (method_exists($offre, 'setNiveauEtude')) {
                $niveaux = ['BAC', 'BAC+2', 'BAC+3', 'BAC+5'];
                $offre->setNiveauEtude($niveaux[array_rand($niveaux)]);
            }
            
            // Avantages
            if (method_exists($offre, 'setAvantages')) {
                $avantages = [
                    'Télétravail partiel',
                    'Tickets restaurant',
                    'Mutuelle',
                    'Formation continue',
                    'Évolution rapide',
                    'Prime d\'intéressement'
                ];
                $offre->setAvantages($avantages[array_rand($avantages)]);
            }
            
            $manager->persist($offre);
            
            // Ajouter référence pour CandidatureFixtures
            $this->addReference('offre_' . $i, $offre);
        }
        
        $manager->flush();
        
        echo sprintf("✓ %d offres créées\n", 20);
    }
    
    private function generateTitre($faker, $index): string
    {
        $titres = [
            'Développeur Symfony Senior',
            'Ingénieur DevOps',
            'Chef de Projet Digital',
            'Développeur Full Stack',
            'Administrateur Système',
            'Data Analyst',
            'UX/UI Designer',
            'Responsable Marketing Digital',
            'Commercial B2B',
            'Comptable',
            'Responsable RH',
            'Technicien Support',
            'Architecte Cloud',
            'Expert Cybersécurité',
            'Product Owner',
            'Scrum Master',
            'Développeur Mobile',
            'Consultant SAP',
            'Analyste Financier',
            'Ingénieur Réseau'
        ];
        
        return $titres[($index - 1) % count($titres)] . ' - Offre ' . $index;
    }
    
    private function generateDescription($faker): string
    {
        $paragraphs = [];
        
        // Introduction
        $paragraphs[] = $faker->sentence(15);
        
        // Mission
        $paragraphs[] = "<h4>Mission :</h4>";
        $paragraphs[] = $faker->paragraph(3);
        
        // Profil recherché
        $paragraphs[] = "<h4>Profil recherché :</h4>";
        $paragraphs[] = $faker->paragraph(4);
        
        // Avantages
        $paragraphs[] = "<h4>Avantages :</h4>";
        $paragraphs[] = $faker->paragraph(2);
        
        return implode("\n\n", $paragraphs);
    }
    
    public function getDependencies(): array
    {
        return [
            CompaniesFixtures::class,
        ];
    }
}