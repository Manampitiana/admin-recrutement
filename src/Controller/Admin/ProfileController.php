<?php
namespace App\Controller\Admin;

use App\Form\AdminProfileType;
use App\Form\ChangePasswordType;
use App\Repository\AuditLogsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/profile')]
#[IsGranted('ROLE_ADMIN')]
class ProfileController extends AbstractController
{
    #[Route('/', name: 'admin_profile')]
    public function index(
        AuditLogsRepository $auditLogsRepo
    ): Response {
        /** @var Users $admin */
        $admin = $this->getUser();
        
        // ========================================
        // STATISTIQUES DYNAMIQUES pour cet admin
        // ========================================
        
        // 1. Compter les offres créées par cet admin
        $offresCreatedByAdmin = $auditLogsRepo->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.user = :user')
            ->andWhere('a.entity = :entity')
            ->andWhere('a.action = :action')
            ->setParameter('user', $admin)
            ->setParameter('entity', 'App\Entity\Offre')
            ->setParameter('action', 'created')
            ->getQuery()
            ->getSingleScalarResult();
        
        // 2. Compter les entreprises validées par cet admin
        $companiesValidatedByAdmin = $auditLogsRepo->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.user = :user')
            ->andWhere('a.entity = :entity')
            ->andWhere('a.action = :action')
            ->setParameter('user', $admin)
            ->setParameter('entity', 'App\Entity\Users')
            ->setParameter('action', 'validate_company')
            ->getQuery()
            ->getSingleScalarResult();
        
        // 3. Compter les candidatures traitées par cet admin
        $candidaturesProcessedByAdmin = $auditLogsRepo->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.user = :user')
            ->andWhere('a.entity = :entity')
            ->andWhere('a.action IN (:actions)')
            ->setParameter('user', $admin)
            ->setParameter('entity', 'App\Entity\Candidature')
            ->setParameter('actions', ['updated', 'candidature_status_updated'])
            ->getQuery()
            ->getSingleScalarResult();
        
        // 4. Compter toutes les actions de cet admin
        $totalActionsCount = $auditLogsRepo->createQueryBuilder('a')
            ->select('COUNT(a.id)')
            ->where('a.user = :user')
            ->setParameter('user', $admin)
            ->getQuery()
            ->getSingleScalarResult();
        
        $stats = [
            'offres_created' => (int) $offresCreatedByAdmin,
            'companies_validated' => (int) $companiesValidatedByAdmin,
            'candidatures_processed' => (int) $candidaturesProcessedByAdmin,
            'total_actions' => (int) $totalActionsCount,
        ];
        
        // ========================================
        // ACTIVITÉS RÉCENTES de cet admin (10 dernières)
        // ========================================
        $recentActivities = $auditLogsRepo->createQueryBuilder('a')
            ->where('a.user = :user')
            ->setParameter('user', $admin)
            ->orderBy('a.createdAt', 'DESC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
        
        return $this->render('admin/profile/index.html.twig', [
            'admin' => $admin,
            'stats' => $stats,
            'activities' => $recentActivities,
        ]);
    }
    
    #[Route('/edit', name: 'admin_profile_edit', methods: ['GET', 'POST'])]
    public function edit(
        Request $request, 
        EntityManagerInterface $entityManager
    ): Response {
        /** @var Users $admin */
        $admin = $this->getUser();
        
        $form = $this->createForm(AdminProfileType::class, $admin);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            // Gérer l'upload de l'image
            $profileImageFile = $form->get('profileImage')->getData();
            
            if ($profileImageFile) {
                $newFilename = uniqid().'.'.$profileImageFile->guessExtension();
                
                // Déplacer le fichier
                $profileImageFile->move(
                    $this->getParameter('profile_images_directory'),
                    $newFilename
                );
                
                // Supprimer l'ancienne image si elle existe
                if ($admin->getProfileImage()) {
                    $oldImagePath = $this->getParameter('profile_images_directory').'/'.$admin->getProfileImage();
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
                
                $admin->setProfileImage($newFilename);
            }
            
            $admin->setUpdatedAt(new \DateTimeImmutable());
            $entityManager->flush();
            
            $this->addFlash('success', 'Profil mis à jour avec succès');
            return $this->redirectToRoute('admin_profile');
        }
        
        return $this->render('admin/profile/edit.html.twig', [
            'form' => $form->createView(),
            'admin' => $admin,
        ]);
    }
    
    #[Route('/change-password', name: 'admin_change_password', methods: ['GET', 'POST'])]
    public function changePassword(
        Request $request,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager
    ): Response {
        /** @var Users $user */
        $user = $this->getUser();
        
        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            $oldPassword = $form->get('oldPassword')->getData();
            $newPassword = $form->get('newPassword')->getData();
            
            // Vérifier l'ancien mot de passe
            if (!$passwordHasher->isPasswordValid($user, $oldPassword)) {
                $this->addFlash('error', 'L\'ancien mot de passe est incorrect');
            } else {
                // Hasher et sauvegarder le nouveau mot de passe
                $hashedPassword = $passwordHasher->hashPassword($user, $newPassword);
                $user->setPassword($hashedPassword);
                
                $entityManager->flush();
                
                $this->addFlash('success', 'Mot de passe modifié avec succès');
                return $this->redirectToRoute('admin_profile');
            }
        }
        
        return $this->render('admin/profile/change_password.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}