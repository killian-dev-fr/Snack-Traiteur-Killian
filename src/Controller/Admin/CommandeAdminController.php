<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Enum\StatutCommandeEnum;
use App\Repository\CommandeRepository;
use App\Service\CommandeManager;
use App\Service\HoraireService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class CommandeAdminController extends AbstractController
{
    public function __construct(
        private readonly CommandeRepository $commandeRepository,
        private readonly CommandeManager $commandeManager,
        private readonly HoraireService $horaireService,
    ) {
    }

    #[Route('', name: 'app_admin_home', methods: ['GET'])]
    public function home(): Response
    {
        return $this->redirectToRoute('app_admin_commandes');
    }

    #[Route('/commandes', name: 'app_admin_commandes', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $today = $this->horaireService->now();
        $commandesEnAttente = $this->commandeRepository->findCommandesDuJour($today, StatutCommandeEnum::EN_ATTENTE);
        $toutesCommandes = $this->commandeRepository->findCommandesDuJour($today);
        $commandesTraitees = array_values(array_filter(
            $toutesCommandes,
            static fn (Commande $commande): bool => $commande->getStatut() !== StatutCommandeEnum::EN_ATTENTE
        ));
        $totauxBarquettes = $this->commandeRepository->getTotauxBarquettesEnAttenteDuJour($today);
        $pendingIds = array_map(static fn (Commande $commande): int => (int) $commande->getId(), $commandesEnAttente);
        $bypassActif = $request->hasSession() && $request->getSession()->get('admin_bypass_horaires', false) === true;

        return $this->render('admin/commandes/index.html.twig', [
            'commandesEnAttente' => $commandesEnAttente,
            'commandesTraitees' => $commandesTraitees,
            'totauxBarquettes' => $totauxBarquettes,
            'pendingIdsJson' => json_encode($pendingIds, JSON_THROW_ON_ERROR),
            'today' => $today,
            'bypassActif' => $bypassActif,
        ]);
    }

    #[Route('/bypass-horaires', name: 'app_admin_bypass_horaires', methods: ['POST'])]
    public function toggleBypassHoraires(Request $request): Response
    {
        if (!$this->isCsrfTokenValid('admin_bypass_horaires', (string) $request->request->get('_token', ''))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_admin_commandes');
        }

        $session = $request->getSession();
        $actif = !($session->get('admin_bypass_horaires', false) === true);
        $session->set('admin_bypass_horaires', $actif);

        $this->addFlash('success', $actif
            ? 'Bypass des horaires activé pour votre session administrateur.'
            : 'Bypass des horaires désactivé.');

        $redirect = (string) $request->request->get('_redirect', '');
        if ($redirect !== '' && str_starts_with($redirect, '/') && !str_starts_with($redirect, '//')) {
            return $this->redirect($redirect);
        }

        return $this->redirectToRoute('app_admin_commandes');
    }

    #[Route('/commandes/check', name: 'app_admin_commandes_check', methods: ['GET'])]
    public function check(): JsonResponse
    {
        $today = $this->horaireService->now();
        $pendingIds = $this->commandeRepository->findIdsEnAttenteDuJour($today);
        $commandesEnAttente = $this->commandeRepository->findCommandesDuJour($today, StatutCommandeEnum::EN_ATTENTE);
        $totauxBarquettes = $this->commandeRepository->getTotauxBarquettesEnAttenteDuJour($today);

        return $this->json([
            'pendingIds' => $pendingIds,
            'count' => count($pendingIds),
            'ordersHtml' => $this->renderView('admin/commandes/_orders_list.html.twig', [
                'commandesEnAttente' => $commandesEnAttente,
            ]),
            'totauxHtml' => $this->renderView('admin/commandes/_totaux_list.html.twig', [
                'totauxBarquettes' => $totauxBarquettes,
            ]),
        ]);
    }

    #[Route('/commandes/{id}/statut', name: 'app_admin_commande_statut', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function changerStatut(Commande $commande, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('commande_statut_'.$commande->getId(), (string) $request->request->get('_token', ''))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_admin_commandes');
        }

        $statutRaw = (string) $request->request->get('statut', '');
        $nouveauStatut = StatutCommandeEnum::tryFrom($statutRaw);

        if (!in_array($nouveauStatut, [StatutCommandeEnum::RETIREE, StatutCommandeEnum::NON_RETIREE], true)) {
            $this->addFlash('error', 'Statut de commande invalide.');

            return $this->redirectToRoute('app_admin_commandes');
        }

        $this->commandeManager->changerStatut($commande, $nouveauStatut);
        $this->addFlash('success', sprintf(
            'Commande n° %d marquée comme « %s ».',
            $commande->getId(),
            $nouveauStatut->label()
        ));

        return $this->redirectToRoute('app_admin_commandes');
    }
}
