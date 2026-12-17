<?php

namespace App\Tests\Controller;

use App\Entity\Commande;
use App\Entity\Plat;
use App\Enum\ServiceEnum;
use App\Enum\StatutCommandeEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;

class ClientFlowTest extends WebTestCase
{
    use ClockSensitiveTrait;

    private KernelBrowser $client;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::mockTime(new \DateTimeImmutable('2026-12-17 10:00:00', new \DateTimeZone('Indian/Reunion')));
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $this->cleanDatabase();
    }

    private function cleanDatabase(): void
    {
        $this->em->createQuery('DELETE FROM App\Entity\LigneCommande l')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\Commande c')->execute();
        $this->em->createQuery('DELETE FROM App\Entity\Plat p')->execute();
    }

    public function testMenuDisplaysDishesAllergensAndExhaustedState(): void
    {
        $cariPoulet = (new Plat())
            ->setNom('Cari poulet')
            ->setDescription('Poulet, tomates, curcuma')
            ->setPrix('9.00')
            ->setAllergenes(null)
            ->setEstDisponible(true)
            ->setEstVisible(true);

        $cariPoisson = (new Plat())
            ->setNom('Cari poisson')
            ->setDescription('Poisson frais et riz')
            ->setPrix('10.00')
            ->setAllergenes('Poisson')
            ->setEstDisponible(false)
            ->setEstVisible(true);

        $platMasque = (new Plat())
            ->setNom('Plat secret')
            ->setDescription('Masqué')
            ->setPrix('8.00')
            ->setEstDisponible(true)
            ->setEstVisible(false);

        $this->em->persist($cariPoulet);
        $this->em->persist($cariPoisson);
        $this->em->persist($platMasque);
        $this->em->flush();

        $crawler = $this->client->request('GET', '/');
        $this->assertResponseIsSuccessful();

        $content = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Cari poulet', $content);
        $this->assertStringContainsString('9,00 €', $content);
        $this->assertStringContainsString('Aucun allergène majeur', $content);
        $this->assertStringContainsString('Cari poisson', $content);
        $this->assertStringContainsString('Épuisé', $content);
        $this->assertStringNotContainsString('Plat secret', $content);

        $this->assertSelectorExists('button[disabled]');

        $this->client->request('GET', '/plat/'.$cariPoisson->getId());
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Poisson', (string) $this->client->getResponse()->getContent());
    }

    public function testMenuDisplaysClosedNoticeAt11h15(): void
    {
        self::mockTime(new \DateTimeImmutable('2026-12-17 11:15:00', new \DateTimeZone('Indian/Reunion')));

        $this->client->request('GET', '/');
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString(
            'Commandes du midi fermées, réouverture à 16 h',
            (string) $this->client->getResponse()->getContent()
        );
    }

    public function testOrderValidationStockDecrementAndCancellation(): void
    {
        $plat = (new Plat())
            ->setNom('Rougail saucisse')
            ->setDescription('Riz et saucisses fumées')
            ->setPrix('8.50')
            ->setStockRestant(8)
            ->setEstDisponible(true)
            ->setEstVisible(true);
        $this->em->persist($plat);
        $this->em->flush();
        $platId = $plat->getId();

        $crawler = $this->client->request('GET', '/panier');
        $this->assertResponseIsSuccessful();
        $csrfToken = (string) $crawler->filter('input[name="_token"]')->attr('value');

        // Missing phone -> refused (US-05)
        $this->client->request('POST', '/commande', [
            '_token' => $csrfToken,
            'nom' => 'Hoarau',
            'prenom' => 'Sarah',
            'telephone' => '',
            'items' => [$platId => 1],
        ]);
        $this->assertResponseStatusCodeSame(422);
        $this->assertStringContainsString('Le téléphone est obligatoire.', (string) $this->client->getResponse()->getContent());

        // Quantity > stock (10 vs 8) -> refused (RG / Besoin sécurité des stocks)
        $this->client->request('POST', '/commande', [
            '_token' => $csrfToken,
            'nom' => 'Hoarau',
            'prenom' => 'Sarah',
            'telephone' => '0692123456',
            'items' => [$platId => 10],
        ]);
        $this->assertResponseStatusCodeSame(422);
        $this->assertStringContainsString('Stock insuffisant', (string) $this->client->getResponse()->getContent());

        // Quantity > 10 -> refused (RG-06)
        $this->client->request('POST', '/commande', [
            '_token' => $csrfToken,
            'nom' => 'Hoarau',
            'prenom' => 'Sarah',
            'telephone' => '0692123456',
            'items' => [$platId => 11],
        ]);
        $this->assertResponseStatusCodeSame(422);
        $this->assertStringContainsString('au plus 10 barquettes', (string) $this->client->getResponse()->getContent());

        // Valid order at 10:00 -> MIDI, stock decremented, confirmation page (US-06, US-07)
        $this->client->request('POST', '/commande', [
            '_token' => $csrfToken,
            'nom' => 'Hoarau',
            'prenom' => 'Sarah',
            'telephone' => '0692 12 34 56',
            'items' => [$platId => 2],
        ]);
        $this->assertResponseRedirects('/commande/confirmation');

        $confirmCrawler = $this->client->followRedirect();
        $this->assertResponseIsSuccessful();

        $this->em->clear();
        /** @var Commande|null $commande */
        $commande = $this->em->getRepository(Commande::class)->findOneBy([], ['id' => 'DESC']);
        $this->assertNotNull($commande);
        $this->assertSame(ServiceEnum::MIDI, $commande->getService());
        $this->assertSame('17.00', $commande->getMontantTotal());
        $this->assertSame('0692123456', $commande->getClientTelephone());

        $confirmHtml = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString(
            sprintf('Commande n° %d reçue, à retirer et payer en espèces au snack', $commande->getId()),
            $confirmHtml
        );

        $platApres = $this->em->find(Plat::class, $platId);
        $this->assertSame(6, $platApres?->getStockRestant());

        // Cancel order -> status ANNULEE and stock restored (US-09)
        $cancelForm = $confirmCrawler->selectButton('Annuler ma commande')->form();
        $this->client->submit($cancelForm);
        $this->assertResponseRedirects('/commande/confirmation');
        $this->client->followRedirect();

        $this->em->clear();
        $commandeAnnulee = $this->em->find(Commande::class, $commande->getId());
        $this->assertSame(StatutCommandeEnum::ANNULEE, $commandeAnnulee?->getStatut());

        $platRestaure = $this->em->find(Plat::class, $platId);
        $this->assertSame(8, $platRestaure?->getStockRestant());

        // Ordering remaining 8 barquettes sets estDisponible = false automatically (US-13)
        $this->client->request('POST', '/commande', [
            '_token' => $csrfToken,
            'nom' => 'Payet',
            'prenom' => 'Gilbert',
            'telephone' => '0692998877',
            'items' => [$platId => 8],
        ]);
        $this->assertResponseRedirects('/commande/confirmation');

        $this->em->clear();
        $platEpuise = $this->em->find(Plat::class, $platId);
        $this->assertSame(0, $platEpuise?->getStockRestant());
        $this->assertFalse($platEpuise?->isEstDisponible());
    }

    public function testOrderIsRejectedOutsideOpeningHours(): void
    {
        $plat = (new Plat())->setNom('Cari poulet')->setPrix('9.00');
        $this->em->persist($plat);
        $this->em->flush();

        $crawler = $this->client->request('GET', '/panier');
        $csrfToken = (string) $crawler->filter('input[name="_token"]')->attr('value');

        self::mockTime(new \DateTimeImmutable('2026-12-17 11:15:00', new \DateTimeZone('Indian/Reunion')));

        $this->client->request('POST', '/commande', [
            '_token' => $csrfToken,
            'nom' => 'Payet',
            'prenom' => 'Gilbert',
            'telephone' => '0692112233',
            'items' => [$plat->getId() => 1],
        ]);
        $this->assertResponseStatusCodeSame(422);
        $this->assertStringContainsString('Commandes du midi fermées, réouverture à 16 h', (string) $this->client->getResponse()->getContent());
    }
}
