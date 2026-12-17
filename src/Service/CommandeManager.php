<?php

namespace App\Service;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Plat;
use App\Enum\StatutCommandeEnum;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CommandeManager
{
    public const int MAX_BARQUETTES = 10;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly HoraireService $horaireService,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * @param array<int, array{platId: int, quantite: int}> $items
     */
    public function creerCommande(string $nom, string $prenom, string $telephone, array $items, bool $bypassHoraires = false): Commande
    {
        $service = $this->horaireService->getServiceActif();
        if ($service === null) {
            if (!$bypassHoraires) {
                throw new \DomainException($this->horaireService->getMessageFermeture() ?? 'Les commandes sont actuellement fermées.');
            }
            $service = $this->horaireService->getServiceParDefaut();
        }

        $quantitesParPlat = [];
        $totalBarquettes = 0;

        foreach ($items as $item) {
            $platId = (int) ($item['platId'] ?? 0);
            $quantite = (int) ($item['quantite'] ?? 0);
            if ($platId <= 0 || $quantite <= 0) {
                continue;
            }

            $quantitesParPlat[$platId] = ($quantitesParPlat[$platId] ?? 0) + $quantite;
            $totalBarquettes += $quantite;
        }

        if ($quantitesParPlat === []) {
            throw new \DomainException('Votre panier est vide.');
        }

        if ($totalBarquettes > self::MAX_BARQUETTES) {
            throw new \DomainException(sprintf('Une commande contient au plus %d barquettes.', self::MAX_BARQUETTES));
        }

        return $this->em->wrapInTransaction(function () use ($nom, $prenom, $telephone, $service, $quantitesParPlat): Commande {
            $commande = new Commande();
            $commande->setClientNom($nom)
                ->setClientPrenom($prenom)
                ->setClientTelephone($telephone)
                ->setService($service)
                ->setStatut(StatutCommandeEnum::EN_ATTENTE);

            $violations = $this->validator->validate($commande);
            if (count($violations) > 0) {
                throw new \DomainException((string) $violations->get(0)->getMessage());
            }

            $totalCents = 0;

            foreach ($quantitesParPlat as $platId => $quantite) {
                $plat = $this->em->find(Plat::class, $platId, LockMode::PESSIMISTIC_WRITE);
                if (!$plat instanceof Plat || !$plat->isEstVisible()) {
                    throw new \DomainException('Un plat sélectionné n\'est plus proposé à la carte.');
                }

                if (!$plat->isEstDisponible()) {
                    throw new \DomainException(sprintf('Le plat « %s » est épuisé.', $plat->getNom()));
                }

                $stockRestant = $plat->getStockRestant();
                if ($stockRestant !== null) {
                    if ($quantite > $stockRestant) {
                        throw new \DomainException(sprintf(
                            'Stock insuffisant pour « %s » (%d disponible(s)).',
                            $plat->getNom(),
                            $stockRestant
                        ));
                    }

                    $nouveauStock = $stockRestant - $quantite;
                    $plat->setStockRestant($nouveauStock);
                    if ($nouveauStock === 0) {
                        $plat->setEstDisponible(false);
                    }
                }

                $ligne = new LigneCommande();
                $ligne->setPlat($plat)
                    ->setQuantite($quantite)
                    ->setPrixUnitaire($plat->getPrix());

                $commande->addLigne($ligne);
                $totalCents += $ligne->getSousTotalCents();
            }

            $commande->setMontantTotal(number_format($totalCents / 100, 2, '.', ''));

            $this->em->persist($commande);
            $this->em->flush();

            return $commande;
        });
    }

    public function changerStatut(Commande $commande, StatutCommandeEnum $nouveauStatut): void
    {
        $ancienStatut = $commande->getStatut();
        if ($ancienStatut === $nouveauStatut) {
            return;
        }

        $this->em->wrapInTransaction(function () use ($commande, $ancienStatut, $nouveauStatut): void {
            if ($nouveauStatut === StatutCommandeEnum::ANNULEE && $ancienStatut !== StatutCommandeEnum::ANNULEE) {
                foreach ($commande->getLignes() as $ligne) {
                    $plat = $ligne->getPlat();
                    if ($plat === null || $plat->getStockRestant() === null) {
                        continue;
                    }

                    $platRestaure = $plat->getStockRestant() + $ligne->getQuantite();
                    $plat->setStockRestant($platRestaure);
                    if ($platRestaure > 0) {
                        $plat->setEstDisponible(true);
                    }
                }
            }

            $commande->setStatut($nouveauStatut);
            $this->em->flush();
        });
    }
}
