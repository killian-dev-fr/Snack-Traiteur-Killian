<?php

namespace App\Controller;

use App\Entity\Commande;
use App\Entity\Plat;
use App\Enum\StatutCommandeEnum;
use App\Repository\CommandeRepository;
use App\Repository\PlatRepository;
use App\Service\CommandeManager;
use App\Service\HoraireService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;

class ClientController extends AbstractController
{
    private const string SESSION_COMMANDE_KEY = 'last_commande_id';

    public function __construct(
        private readonly PlatRepository $platRepository,
        private readonly CommandeRepository $commandeRepository,
        private readonly HoraireService $horaireService,
        private readonly CommandeManager $commandeManager,
    ) {
    }

    #[Route('/', name: 'app_menu', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $plats = $this->platRepository->findVisibleMenu();
        $serviceActif = $this->horaireService->getServiceActif();
        $bypassActif = $this->isAdminBypassActive($request);
        $serviceEffectif = $serviceActif ?? ($bypassActif ? $this->horaireService->getServiceParDefaut() : null);

        return $this->render('client/menu.html.twig', [
            'plats' => $plats,
            'serviceActif' => $serviceEffectif,
            'horaireOuvert' => $serviceActif !== null,
            'ouvert' => $serviceEffectif !== null,
            'bypassActif' => $bypassActif,
            'messageFermeture' => $this->horaireService->getMessageFermeture(),
            'platsCatalogJson' => $this->serializePlatsCatalog($plats),
        ]);
    }

    #[Route('/plat/{id}', name: 'app_plat_detail', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function detail(Plat $plat, Request $request): Response
    {
        if (!$plat->isEstVisible() && !$this->isGranted('ROLE_ADMIN')) {
            throw $this->createNotFoundException('Plat introuvable.');
        }

        $plats = $this->platRepository->findVisibleMenu();
        $serviceActif = $this->horaireService->getServiceActif();
        $bypassActif = $this->isAdminBypassActive($request);
        $serviceEffectif = $serviceActif ?? ($bypassActif ? $this->horaireService->getServiceParDefaut() : null);

        return $this->render('client/plat_detail.html.twig', [
            'plat' => $plat,
            'serviceActif' => $serviceEffectif,
            'horaireOuvert' => $serviceActif !== null,
            'ouvert' => $serviceEffectif !== null,
            'bypassActif' => $bypassActif,
            'messageFermeture' => $this->horaireService->getMessageFermeture(),
            'platsCatalogJson' => $this->serializePlatsCatalog($plats),
        ]);
    }

    #[Route('/panier', name: 'app_panier', methods: ['GET'])]
    public function panier(Request $request): Response
    {
        $plats = $this->platRepository->findVisibleMenu();
        $serviceActif = $this->horaireService->getServiceActif();
        $bypassActif = $this->isAdminBypassActive($request);
        $serviceEffectif = $serviceActif ?? ($bypassActif ? $this->horaireService->getServiceParDefaut() : null);

        return $this->render('client/panier.html.twig', [
            'serviceActif' => $serviceEffectif,
            'horaireOuvert' => $serviceActif !== null,
            'ouvert' => $serviceEffectif !== null,
            'bypassActif' => $bypassActif,
            'messageFermeture' => $this->horaireService->getMessageFermeture(),
            'platsCatalogJson' => $this->serializePlatsCatalog($plats),
            'formError' => null,
            'oldInput' => ['nom' => '', 'prenom' => '', 'telephone' => ''],
        ]);
    }

    #[Route('/commande', name: 'app_commande_creer', methods: ['POST'])]
    public function creerCommande(
        Request $request,
        #[Autowire(service: 'limiter.commande_creation')]
        RateLimiterFactoryInterface $commandeCreationLimiter,
    ): Response {
        $plats = $this->platRepository->findVisibleMenu();
        $serviceActif = $this->horaireService->getServiceActif();
        $bypassActif = $this->isAdminBypassActive($request);
        $serviceEffectif = $serviceActif ?? ($bypassActif ? $this->horaireService->getServiceParDefaut() : null);

        $nom = (string) $request->request->get('nom', '');
        $prenom = (string) $request->request->get('prenom', '');
        $telephone = (string) $request->request->get('telephone', '');

        $renderError = fn (string $message, int $status = Response::HTTP_UNPROCESSABLE_ENTITY): Response => $this->render(
            'client/panier.html.twig',
            [
                'serviceActif' => $serviceEffectif,
                'horaireOuvert' => $serviceActif !== null,
                'ouvert' => $serviceEffectif !== null,
                'bypassActif' => $bypassActif,
                'messageFermeture' => $this->horaireService->getMessageFermeture(),
                'platsCatalogJson' => $this->serializePlatsCatalog($plats),
                'formError' => $message,
                'oldInput' => [
                    'nom' => $nom,
                    'prenom' => $prenom,
                    'telephone' => $telephone,
                ],
            ],
            new Response(status: $status)
        );

        if (!$this->isCsrfTokenValid('commande_creation', (string) $request->request->get('_token', ''))) {
            return $renderError('Jeton de sécurité invalide. Veuillez réessayer.', Response::HTTP_FORBIDDEN);
        }

        $limiter = $commandeCreationLimiter->create($request->getClientIp() ?? 'anonymous');
        if (!$limiter->consume(1)->isAccepted()) {
            return $renderError('Trop de commandes envoyées récemment. Veuillez patienter quelques minutes.', Response::HTTP_TOO_MANY_REQUESTS);
        }

        $rawItems = $request->request->all('items');
        $items = [];
        foreach ($rawItems as $platId => $quantite) {
            if (is_array($quantite)) {
                $items[] = [
                    'platId' => (int) ($quantite['platId'] ?? $platId),
                    'quantite' => (int) ($quantite['quantite'] ?? 0),
                ];
            } else {
                $items[] = [
                    'platId' => (int) $platId,
                    'quantite' => (int) $quantite,
                ];
            }
        }

        try {
            $commande = $this->commandeManager->creerCommande($nom, $prenom, $telephone, $items, $bypassActif);
        } catch (\DomainException $e) {
            return $renderError($e->getMessage());
        }

        $request->getSession()->set(self::SESSION_COMMANDE_KEY, $commande->getId());

        return $this->redirectToRoute('app_commande_confirmation');
    }

    #[Route('/commande/confirmation', name: 'app_commande_confirmation', methods: ['GET'])]
    public function confirmation(Request $request): Response
    {
        $commandeId = $request->getSession()->get(self::SESSION_COMMANDE_KEY);
        if (!is_int($commandeId)) {
            return $this->redirectToRoute('app_menu');
        }

        $commande = $this->commandeRepository->find($commandeId);
        if (!$commande instanceof Commande) {
            return $this->redirectToRoute('app_menu');
        }

        return $this->render('client/confirmation.html.twig', [
            'commande' => $commande,
        ]);
    }

    #[Route('/commande/{id}/annuler', name: 'app_commande_annuler', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function annuler(Commande $commande, Request $request): Response
    {
        $sessionCommandeId = $request->getSession()->get(self::SESSION_COMMANDE_KEY);
        if ($sessionCommandeId !== $commande->getId()) {
            throw $this->createAccessDeniedException('Action non autorisée.');
        }

        if (!$this->isCsrfTokenValid('annuler_commande_'.$commande->getId(), (string) $request->request->get('_token', ''))) {
            $this->addFlash('error', 'Jeton de sécurité invalide.');

            return $this->redirectToRoute('app_commande_confirmation');
        }

        if ($commande->getStatut() === StatutCommandeEnum::EN_ATTENTE) {
            $this->commandeManager->changerStatut($commande, StatutCommandeEnum::ANNULEE);
            $this->addFlash('success', 'Votre commande a bien été annulée.');
        }

        return $this->redirectToRoute('app_commande_confirmation');
    }

    private function isAdminBypassActive(Request $request): bool
    {
        if (!$this->isGranted('ROLE_ADMIN')) {
            return false;
        }

        return $request->hasSession() && $request->getSession()->get('admin_bypass_horaires', false) === true;
    }

    /**
     * @param list<Plat> $plats
     */
    private function serializePlatsCatalog(array $plats): string
    {
        $catalog = [];
        foreach ($plats as $plat) {
            $catalog[$plat->getId()] = [
                'id' => $plat->getId(),
                'nom' => $plat->getNom(),
                'description' => $plat->getDescription() ?? '',
                'prix' => (float) $plat->getPrix(),
                'prixCents' => $plat->getPrixCents(),
                'photo' => $plat->getPhoto(),
                'allergenes' => $plat->getAllergenesList(),
                'allergenesAffichage' => $plat->getAllergenesAffichage(),
                'commandable' => $plat->isCommandable(),
                'stockRestant' => $plat->getStockRestant(),
            ];
        }

        return json_encode($catalog, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }
}
