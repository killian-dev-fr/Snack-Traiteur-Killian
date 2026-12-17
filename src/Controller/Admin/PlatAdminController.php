<?php

namespace App\Controller\Admin;

use App\Entity\Plat;
use App\Form\PlatType;
use App\Repository\PlatRepository;
use App\Service\ImageUploadService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/plats')]
#[IsGranted('ROLE_ADMIN')]
class PlatAdminController extends AbstractController
{
    public function __construct(
        private readonly PlatRepository $platRepository,
        private readonly EntityManagerInterface $em,
        private readonly ImageUploadService $imageUploadService,
    ) {
    }

    #[Route('', name: 'app_admin_plats', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('admin/plats/index.html.twig', [
            'plats' => $this->platRepository->findAllOrdered(),
        ]);
    }

    #[Route('/nouveau', name: 'app_admin_plat_new', methods: ['GET', 'POST'])]
    public function nouveau(Request $request): Response
    {
        $plat = new Plat();
        $form = $this->createForm(PlatType::class, $plat, ['is_edit' => false]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $photoFile */
            $photoFile = $form->get('photoFile')->getData();
            if ($photoFile instanceof UploadedFile) {
                try {
                    $plat->setPhoto($this->imageUploadService->upload($photoFile));
                } catch (\Throwable $e) {
                    $this->addFlash('error', $e->getMessage());

                    return $this->render('admin/plats/form.html.twig', [
                        'form' => $form,
                        'plat' => $plat,
                        'isEdit' => false,
                    ]);
                }
            }

            if ($plat->getStockRestant() === 0) {
                $plat->setEstDisponible(false);
            }

            $this->em->persist($plat);
            $this->em->flush();

            $this->addFlash('success', sprintf('Le plat « %s » a été ajouté au menu.', $plat->getNom()));

            return $this->redirectToRoute('app_admin_plats');
        }

        return $this->render('admin/plats/form.html.twig', [
            'form' => $form,
            'plat' => $plat,
            'isEdit' => false,
        ]);
    }

    #[Route('/{id}/modifier', name: 'app_admin_plat_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function modifier(Plat $plat, Request $request): Response
    {
        $anciennePhoto = $plat->getPhoto();
        $form = $this->createForm(PlatType::class, $plat, ['is_edit' => true]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var UploadedFile|null $photoFile */
            $photoFile = $form->get('photoFile')->getData();
            if ($photoFile instanceof UploadedFile) {
                try {
                    $nouvellePhoto = $this->imageUploadService->upload($photoFile);
                    $plat->setPhoto($nouvellePhoto);
                    $this->imageUploadService->delete($anciennePhoto);
                } catch (\Throwable $e) {
                    $this->addFlash('error', $e->getMessage());

                    return $this->render('admin/plats/form.html.twig', [
                        'form' => $form,
                        'plat' => $plat,
                        'isEdit' => true,
                    ]);
                }
            }

            if ($plat->getStockRestant() === 0) {
                $plat->setEstDisponible(false);
            }

            $this->em->flush();

            $this->addFlash('success', sprintf('Le plat « %s » a été mis à jour.', $plat->getNom()));

            return $this->redirectToRoute('app_admin_plats');
        }

        return $this->render('admin/plats/form.html.twig', [
            'form' => $form,
            'plat' => $plat,
            'isEdit' => true,
        ]);
    }

    #[Route('/{id}/toggle-disponibilite', name: 'app_admin_plat_toggle_dispo', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleDisponibilite(Plat $plat, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('toggle_dispo_'.$plat->getId(), (string) $request->request->get('_token', ''))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_admin_plats');
        }

        $nouvelleDispo = !$plat->isEstDisponible();
        $plat->setEstDisponible($nouvelleDispo);
        if ($nouvelleDispo && $plat->getStockRestant() === 0) {
            $plat->setStockRestant(null);
        }

        $this->em->flush();

        $this->addFlash('success', sprintf(
            '« %s » est maintenant %s.',
            $plat->getNom(),
            $nouvelleDispo ? 'disponible' : 'épuisé'
        ));

        return $this->redirectToRoute('app_admin_plats');
    }

    #[Route('/{id}/toggle-visibilite', name: 'app_admin_plat_toggle_visibilite', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function toggleVisibilite(Plat $plat, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('toggle_visibilite_'.$plat->getId(), (string) $request->request->get('_token', ''))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_admin_plats');
        }

        $nouvelleVisibilite = !$plat->isEstVisible();
        $plat->setEstVisible($nouvelleVisibilite);
        $this->em->flush();

        $this->addFlash('success', sprintf(
            '« %s » est maintenant %s.',
            $plat->getNom(),
            $nouvelleVisibilite ? 'visible sur la carte' : 'masqué'
        ));

        return $this->redirectToRoute('app_admin_plats');
    }
}
