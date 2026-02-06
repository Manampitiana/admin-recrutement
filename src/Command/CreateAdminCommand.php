<?php

namespace App\Command;

use App\Entity\Users;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Crée le compte administrateur principal',
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setHelp('Cette commande crée le compte admin principal. Exemple: app:create-admin')
        ;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // Paramètres par défaut
        $defaultEmail = 'admin@recrutement.de';
        $defaultPassword = 'Admin123!';
        
        $io->title('Création du compte administrateur');
        
        // Vérifie si admin existe déjà
        $existingAdmin = $this->entityManager->getRepository(Users::class)
            ->findOneBy(['role' => 'ADMIN']);
        
        if ($existingAdmin) {
            $io->warning('Un admin existe déjà:');
            $io->table(['Email', 'Role', 'Status'], [[
                $existingAdmin->getEmail(),
                $existingAdmin->getRole(),
                $existingAdmin->getStatus()
            ]]);
            return Command::SUCCESS;
        }
        
        // Propose les valeurs par défaut
        $email = $io->ask('Email admin', $defaultEmail);
        
        $io->note('Mot de passe proposé: ' . $defaultPassword);
        $useDefault = $io->confirm('Utiliser le mot de passe par défaut?', true);
        
        if ($useDefault) {
            $password = $defaultPassword;
        } else {
            // Saisie manuelle
            $io->writeln('<comment>Saisie du mot de passe (le texte sera masqué)</comment>');
            $password = $io->askHidden('Mot de passe');
            
            if (strlen($password) < 6) {
                $io->error('Mot de passe trop court (min 6 caractères)');
                return Command::FAILURE;
            }
        }
        
        // Crée l'admin
        $admin = new Users();
        $admin->setEmail($email);
        $admin->setRole('ADMIN');
        $admin->setStatus('validated');
        $admin->setLanguage('de');
        $admin->setCreatedAt(new \DateTimeImmutable());
        $admin->setUpdatedAt(new \DateTimeImmutable());
        
        $hashedPassword = $this->passwordHasher->hashPassword($admin, $password);
        $admin->setPassword($hashedPassword);
        $admin->setEmailVerifiedAt(new \DateTimeImmutable());
        
        $this->entityManager->persist($admin);
        $this->entityManager->flush();
        
        $io->success('✅ Admin créé avec succès !');
        $io->table(
            ['Champ', 'Valeur'],
            [
                ['Email', $email],
                ['Mot de passe', str_repeat('*', strlen($password))],
                ['Role', 'ADMIN'],
                ['Status', 'validated']
            ]
        );
        
        return Command::SUCCESS;
    }
}