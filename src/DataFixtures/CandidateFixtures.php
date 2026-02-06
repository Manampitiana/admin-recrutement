<?php

namespace App\DataFixtures;

use App\Entity\Users;
use App\Entity\CandidateProfile;
use App\Entity\CandidateContacts;
use App\Entity\CandidateProfessionalPreferences;
use App\Entity\CandidateQualifications;
use App\Entity\CandidateLanguage;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class CandidateFixtures extends Fixture
{
    private $passwordHasher;
    
    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }
    
    public function load(ObjectManager $manager): void
    {
        $candidates = [
            [
                'email' => 'nguyen.van.a@example.com',
                'password' => 'password123',
                'firstName' => 'Nguyen',
                'lastName' => 'Van A',
                'birthDate' => new \DateTime('1990-05-15'),
                'gender' => 'male',
                'phone' => '+84 123 456 789',
                'searchType' => 'skilled',
                'educationLevel' => 'Bachelor en Informatique',
                'workExperience' => '5 ans en développement web',
                'germanLevel' => 'b1',
                'status' => 'pending'
            ],
            [
                'email' => 'tran.thi.b@example.com',
                'password' => 'password123',
                'firstName' => 'Tran',
                'lastName' => 'Thi B',
                'birthDate' => new \DateTime('1992-08-20'),
                'gender' => 'female',
                'phone' => '+84 987 654 321',
                'searchType' => 'apprenticeship',
                'educationLevel' => 'Baccalauréat',
                'workExperience' => 'Pas d\'expérience',
                'germanLevel' => 'a2',
                'englishLevel' => 'b1',
                'status' => 'validated'
            ],
            [
                'email' => 'le.van.c@example.com',
                'password' => 'password123',
                'firstName' => 'Le',
                'lastName' => 'Van C',
                'birthDate' => new \DateTime('1988-11-30'),
                'gender' => 'male',
                'phone' => '+84 555 123 456',
                'searchType' => 'unskilled',
                'educationLevel' => 'Formation professionnelle',
                'workExperience' => '3 ans en restauration',
                'germanLevel' => 'a1',
                'status' => 'rejected'
            ],
            [
                'email' => 'pham.thi.d@example.com',
                'password' => 'password123',
                'firstName' => 'Pham',
                'lastName' => 'Thi D',
                'birthDate' => new \DateTime('1995-03-10'),
                'gender' => 'female',
                'phone' => '+84 333 444 555',
                'searchType' => 'skilled',
                'educationLevel' => 'Master en Commerce',
                'workExperience' => '4 ans en vente internationale',
                'germanLevel' => 'b2',
                'englishLevel' => 'c1',
                'status' => 'validated'
            ],
            [
                'email' => 'hoang.van.e@example.com',
                'password' => 'password123',
                'firstName' => 'Hoang',
                'lastName' => 'Van E',
                'birthDate' => new \DateTime('1993-07-25'),
                'gender' => 'male',
                'phone' => '+84 666 777 888',
                'searchType' => 'apprenticeship',
                'educationLevel' => 'Lycée technique',
                'workExperience' => 'Stage en mécanique',
                'germanLevel' => 'a2',
                'status' => 'pending'
            ]
        ];
        
        foreach ($candidates as $candidateData) {
            // Créer l'utilisateur
            $user = new Users();
            $user->setEmail($candidateData['email']);
            $user->setPassword($this->passwordHasher->hashPassword($user, $candidateData['password']));
            $user->setRole('CANDIDATE');
            $user->setStatus($candidateData['status']);
            $user->setLanguage('vi');
            $user->setCreatedAt(new \DateTimeImmutable());
            $user->setUpdatedAt(new \DateTimeImmutable());
            
            $manager->persist($user);
            
            // Créer le profil candidat
            $profile = new CandidateProfile();
            $profile->setUser($user);
            $profile->setFirstName($candidateData['firstName']);
            $profile->setLastName($candidateData['lastName']);
            $profile->setBirthDate($candidateData['birthDate']);
            $profile->setGender($candidateData['gender']);
            $profile->setNationality('Vietnam');
            $profile->setResidence('Vietnam');
            $profile->setCreatedAt(new \DateTimeImmutable());
            $profile->setUpdatedAt(new \DateTimeImmutable());
            
            $manager->persist($profile);
            
            // Créer les contacts
            $contacts = new CandidateContacts();
            $contacts->setCandidateProfile($profile);
            $contacts->setPhone($candidateData['phone']);
            $contacts->setWhatsapp($candidateData['phone']);
            
            $manager->persist($contacts);
            
            // Créer les préférences professionnelles
            $preferences = new CandidateProfessionalPreferences();
            $preferences->setCandidateProfile($profile);
            $preferences->setSearchType($candidateData['searchType']);
            
            $manager->persist($preferences);
            
            // Créer les qualifications
            $qualifications = new CandidateQualifications();
            $qualifications->setCandidateProfile($profile);
            $qualifications->setEducationLevel($candidateData['educationLevel']);
            $qualifications->setWorkExperience($candidateData['workExperience']);
            
            $manager->persist($qualifications);
            
            // Créer les langues
            $germanLanguage = new CandidateLanguage();
            $germanLanguage->setCandidateProfile($profile);
            $germanLanguage->setLanguage('german');
            $germanLanguage->setLevel($candidateData['germanLevel']);
            
            $manager->persist($germanLanguage);
            
            // Ajouter l'anglais si spécifié
            if (isset($candidateData['englishLevel'])) {
                $englishLanguage = new CandidateLanguage();
                $englishLanguage->setCandidateProfile($profile);
                $englishLanguage->setLanguage('english');
                $englishLanguage->setLevel($candidateData['englishLevel']);
                
                $manager->persist($englishLanguage);
            }
        }
        
        $manager->flush();
    }
}