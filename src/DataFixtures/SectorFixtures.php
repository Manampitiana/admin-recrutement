<?php
// src/DataFixtures/SectorFixtures.php

namespace App\DataFixtures;

use App\Entity\Sector;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class SectorFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $sectors = [
            [
                'fr' => 'Informatique',
                'en' => 'Information Technology',
                'de' => 'Informationstechnologie',
                'vi' => 'Công nghệ thông tin'
            ],
            [
                'fr' => 'Finance',
                'en' => 'Finance',
                'de' => 'Finanzen',
                'vi' => 'Tài chính'
            ],
            [
                'fr' => 'Construction',
                'en' => 'Construction',
                'de' => 'Bauwesen',
                'vi' => 'Xây dựng'
            ],
            [
                'fr' => 'Santé',
                'en' => 'Healthcare',
                'de' => 'Gesundheitswesen',
                'vi' => 'Y tế'
            ],
            [
                'fr' => 'Éducation',
                'en' => 'Education',
                'de' => 'Bildung',
                'vi' => 'Giáo dục'
            ],
            [
                'fr' => 'Commerce',
                'en' => 'Commerce',
                'de' => 'Handel',
                'vi' => 'Thương mại'
            ],
            [
                'fr' => 'Restauration',
                'en' => 'Restoration',
                'de' => 'Gastronomie',
                'vi' => 'Nhà hàng'
            ],
            [
                'fr' => 'Transport',
                'en' => 'Transport',
                'de' => 'Transport',
                'vi' => 'Vận tải'
            ],
            [
                'fr' => 'Industrie',
                'en' => 'Industry',
                'de' => 'Industrie',
                'vi' => 'Công nghiệp'
            ],
            [
                'fr' => 'Communication',
                'en' => 'Communication',
                'de' => 'Kommunikation',
                'vi' => 'Truyền thông'
            ],
            [
                'fr' => 'Environnement',
                'en' => 'Environment',
                'de' => 'Umwelt',
                'vi' => 'Môi trường'
            ],
            [
                'fr' => 'Artisanat',
                'en' => 'Craftsmanship',
                'de' => 'Handwerk',
                'vi' => 'Thủ công'
            ],
        ];
        
        foreach ($sectors as $index => $sectorData) {
            $sector = new Sector();
            
            // Utiliser les setters disponibles
            if (method_exists($sector, 'setNameFr')) {
                $sector->setNameFr($sectorData['fr'] ?? $sectorData['en']);
            }
            
            if (method_exists($sector, 'setNameEn')) {
                $sector->setNameEn($sectorData['en']);
            }
            
            if (method_exists($sector, 'setNameDe')) {
                $sector->setNameDe($sectorData['de'] ?? $sectorData['en']);
            }
            
            if (method_exists($sector, 'setNameVi')) {
                $sector->setNameVi($sectorData['vi'] ?? $sectorData['en']);
            }
            
            // Essayer la méthode générique setName
            if (method_exists($sector, 'setName')) {
                $sector->setName($sectorData['fr'] ?? $sectorData['en']);
            }
            
            $manager->persist($sector);
            $this->addReference('sector_' . $index, $sector);
            
            echo "Secteur créé : " . ($sectorData['fr'] ?? $sectorData['en']) . "\n";
        }
        
        $manager->flush();
        echo "\n✅ " . count($sectors) . " secteurs créés!\n";
    }
}