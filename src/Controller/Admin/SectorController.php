<?php

namespace App\Controller\Admin;

use App\Entity\Sector;
use App\Form\SectorType;
use App\Repository\SectorRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/secteurs')]
#[IsGranted('ROLE_ADMIN')]
class SectorController extends AbstractController
{
    #[Route('/', name: 'admin_sectors_index', methods: ['GET'])]
    public function index(
        SectorRepository $sectorRepository, 
        PaginatorInterface $paginator,
        Request $request
    ): Response
    {
        $search = $request->query->get('search', '');
        
        $queryBuilder = $sectorRepository->createQueryBuilder('s')
            ->orderBy('s.nameEn', 'ASC');
        
        // Filtre par recherche
        if ($search) {
            $queryBuilder->andWhere(
                $queryBuilder->expr()->orX(
                    $queryBuilder->expr()->like('s.nameEn', ':search'),
                    $queryBuilder->expr()->like('s.nameDe', ':search'),
                    $queryBuilder->expr()->like('s.nameVi', ':search')
                )
            )->setParameter('search', '%' . $search . '%');
        }
        
        $pagination = $paginator->paginate(
            $queryBuilder,
            $request->query->getInt('page', 1),
            10
        );
        
        return $this->render('admin/sector/index.html.twig', [
            'pagination' => $pagination,
            'search' => $search,
        ]);
    }
    #[Route('/nouveau', name: 'admin_sectors_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $sector = new Sector();
        $form = $this->createForm(SectorType::class, $sector);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($sector);
            $entityManager->flush();

            $this->addFlash('success', 'Secteur ajouté avec succès');
            return $this->redirectToRoute('admin_sectors_index');
        }

        return $this->render('admin/sector/new.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/editer', name: 'admin_sectors_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Sector $sector, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(SectorType::class, $sector);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Secteur modifié avec succès');
            return $this->redirectToRoute('admin_sectors_index');
        }

        return $this->render('admin/sector/edit.html.twig', [
            'form' => $form->createView(),
            'sector' => $sector,
        ]);
    }

    #[Route('/{id}', name: 'admin_sectors_delete', methods: ['POST'])]
    public function delete(Request $request, Sector $sector, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$sector->getId(), $request->request->get('_token'))) {
            $entityManager->remove($sector);
            $entityManager->flush();
            
            $this->addFlash('success', 'Secteur supprimé avec succès');
        }

        return $this->redirectToRoute('admin_sectors_index');
    }
}