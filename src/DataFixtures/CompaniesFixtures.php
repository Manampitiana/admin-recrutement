<?php
// src/DataFixtures/CompaniesFixtures.php

namespace App\DataFixtures;

use App\Entity\Companies;
use App\Entity\Users;
use App\Entity\Sector;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Faker\Factory;

class CompaniesFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');
        
        // Récupérer les secteurs existants
        $sectors = $manager->getRepository(Sector::class)->findAll();
        
        // Si pas de secteurs, en créer
        if (empty($sectors)) {
            $sectors = [];
            $sectorNames = [
                ['fr' => 'Informatique', 'en' => 'Information Technology'],
                ['fr' => 'Finance', 'en' => 'Finance'],
                ['fr' => 'Construction', 'en' => 'Construction'],
                ['fr' => 'Santé', 'en' => 'Healthcare'],
                ['fr' => 'Éducation', 'en' => 'Education'],
                ['fr' => 'Commerce', 'en' => 'Commerce'],
                ['fr' => 'Restauration', 'en' => 'Restoration'],
                ['fr' => 'Transport', 'en' => 'Transport'],
            ];
            
            foreach ($sectorNames as $index => $nameData) {
                $sector = new Sector();
                if (method_exists($sector, 'setNameFr')) {
                    $sector->setNameFr($nameData['fr']);
                } elseif (method_exists($sector, 'setName')) {
                    $sector->setName($nameData['fr']);
                }
                $manager->persist($sector);
                $sectors[] = $sector;
            }
            $manager->flush();
        }
        
        // Noms d'entreprises réalistes
        $companyNames = [
            'TechCorp Solutions', 'GreenEnergy', 'Avenir BTP', 'Digital Innovations',
            'Alpha Finance', 'MediCare Services', 'EduVision', 'LogiTrans',
            'FoodExpress', 'BuildConstruct', 'SoftDev Agency', 'MarketPro',
            'AutoMeca', 'BioPharma', 'EcoSolutions', 'NetServices'
        ];
        
        // Statuts possibles
        $statuses = ['pending', 'validated', 'rejected'];
        
        // Créer 15 entreprises AVEC user tokana isaky ny company
        for ($i = 1; $i <= 15; $i++) {
            // 1. MAMORONA USER VAOVAO isaky ny company
            $user = new Users();
            $user->setEmail($faker->unique()->companyEmail());
            $user->setPassword(password_hash('password123', PASSWORD_DEFAULT));
            $user->setRole('COMPANY');
            
            // Statut aléatoire avec pondération
            $statusWeights = [
                'validated' => 6,
                'pending' => 2,
                'rejected' => 2
            ];
            $status = $this->getWeightedRandom($statusWeights);
            $user->setStatus($status);
            $user->setCreatedAt(new \DateTimeImmutable());
            
            $manager->persist($user);
            
            // 2. MAMORONA COMPANY
            $company = new Companies();
            
            // Assigner le user vaovao
            $company->setUser($user);
            
            // Nom de l'entreprise
            $companyName = $companyNames[$i % count($companyNames)] . ($i >= count($companyNames) ? " {$i}" : "");
            $company->setCompanyName($companyName);
            if (method_exists($company, 'setName')) {
                $company->setName($companyName);
            }
            
            // Informations de contact
            $company->setContactPerson($faker->name());
            $company->setPhone($faker->phoneNumber());
            $company->setAddress($faker->address());
            
            // Site web
            $company->setWebsite('https://www.' . strtolower(str_replace(' ', '', $companyName)) . '.com');
            
            // Description
            $company->setDescription($faker->paragraph(3));
            
            // Secteur aléatoire
            $sector = $sectors[array_rand($sectors)];
            $company->setSector($sector);
            
            // Status - mitovy amin'ny user
            $company->setStatus($status);
            
            // Dates
            $createdAt = $faker->dateTimeBetween('-2 years', 'now');
            $company->setCreatedAt(\DateTimeImmutable::createFromMutable($createdAt));
            
            // Si validée, mettre validatedAt
            if ($status === 'validated') {
                $validatedAt = clone $createdAt;
                $validatedAt->modify('+' . rand(1, 30) . ' days');
                $company->setValidatedAt(\DateTimeImmutable::createFromMutable($validatedAt));
            }
            
            // UpdatedAt
            $updatedAt = clone $createdAt;
            $updatedAt->modify('+' . rand(0, 180) . ' days');
            $company->setUpdatedAt(\DateTimeImmutable::createFromMutable($updatedAt));
            
            // Référence
            $this->addReference('company_' . $i, $company);
            
            $manager->persist($company);
            
            echo "Entreprise créée : {$companyName} ({$status}) avec user: {$user->getEmail()}\n";
        }
        
        $manager->flush();
        
        echo "\n✅ 15 entreprises créées avec succès!\n";
    }
    /**
     * Fonction pour obtenir un élément aléatoire avec pondération
     */
    private function getWeightedRandom(array $weightedValues)
    {
        $total = array_sum($weightedValues);
        $rand = mt_rand(1, $total);
        
        foreach ($weightedValues as $key => $weight) {
            $rand -= $weight;
            if ($rand <= 0) {
                return $key;
            }
        }
        
        return array_key_first($weightedValues);
    }
    
    public function getDependencies(): array
    {
        return [
            // UsersFixtures::class,  // S'assurer que les utilisateurs sont créés d'abord
            SectorFixtures::class, // S'assurer que les secteurs sont créés d'abord
        ];
    }
}