<?php

namespace App\Tests\Controller;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Plat;
use App\Entity\User;
use App\Enum\ServiceEnum;
use App\Enum\StatutCommandeEnum;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AdminFlowTest extends WebTestCase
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
        $this->em->createQuery('DELETE FROM App\Entity\User u')->execute();
    }

    private function createAdmin(): User
    {
        /** @var UserPasswordHasherInterface $hasher */
        $hasher = static::getContainer()->get(UserPasswordHasherInterface::class);
        $user = (new User())->setEmail('gerant@tipayet.re')->setRoles(['ROLE_ADMIN']);
        $user->setPassword($hasher->hashPassword($user, 'secret1234'));

        $this->em->persist($user);
        $this->em->flush();

        return $user;
    }

    public function testAnonymousVisitorIsRedirectedToLogin(): void
    {
        $this->client->request('GET', '/admin/plats');
        $this->assertResponseRedirects('/login');

        $this->client->request('GET', '/admin/commandes');
        $this->assertResponseRedirects('/login');

        $this->client->request('POST', '/admin/bypass-horaires');
        $this->assertResponseRedirects('/login');
    }

    public function testAdminCanBypassOrderingHoursOutsideOpeningWindow(): void
    {
        self::mockTime(new \DateTimeImmutable('2026-12-17 11:15:00', new \DateTimeZone('Indian/Reunion')));

        $admin = $this->createAdmin();
        $plat = (new Plat())
            ->setNom('Cari poulet')
            ->setPrix('9.00')
            ->setEstDisponible(true)
            ->setEstVisible(true);
        $this->em->persist($plat);
        $this->em->flush();

        $this->client->loginUser($admin);

        // Before enabling bypass, menu shows closed notice and admin toggle
        $menuCrawler = $this->client->request('GET', '/');
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Commandes du midi fermées, réouverture à 16 h', (string) $this->client->getResponse()->getContent());

        // Enable bypass from menu button
        $enableForm = $menuCrawler->selectButton('Activer le bypass horaires')->form();
        $this->client->submit($enableForm);
        $this->assertResponseRedirects('/');
        $this->client->followRedirect();
        $this->assertStringContainsString('Bypass admin actif', (string) $this->client->getResponse()->getContent());

        // Admin can place an order at 11:15 with bypass active
        $panierCrawler = $this->client->request('GET', '/panier');
        $this->assertResponseIsSuccessful();
        $csrfToken = (string) $panierCrawler->filter('input[name="_token"]')->attr('value');

        $this->client->request('POST', '/commande', [
            '_token' => $csrfToken,
            'nom' => 'Payet',
            'prenom' => 'Test',
            'telephone' => '0692123456',
            'items' => [$plat->getId() => 1],
        ]);
        $this->assertResponseRedirects('/commande/confirmation');

        // Disable bypass from admin dashboard
        $adminCrawler = $this->client->request('GET', '/admin/commandes');
        $disableForm = $adminCrawler->selectButton('Bypass horaires : ACTIF')->form();
        $this->client->submit($disableForm);
        $this->assertResponseRedirects('/admin/commandes');

        $this->client->request('GET', '/');
        $this->assertStringContainsString('Commandes du midi fermées, réouverture à 16 h', (string) $this->client->getResponse()->getContent());
    }

    public function testAdminOrdersDashboardPollingAndStatusUpdate(): void
    {
        $admin = $this->createAdmin();

        $plat = (new Plat())->setNom('Cari poulet')->setPrix('9.00');
        $this->em->persist($plat);

        $commande = (new Commande())
            ->setClientNom('Hoarau')
            ->setClientPrenom('Sarah')
            ->setClientTelephone('0692123456')
            ->setService(ServiceEnum::MIDI)
            ->setStatut(StatutCommandeEnum::EN_ATTENTE)
            ->setMontantTotal('18.00')
            ->setCreatedAt(new \DateTimeImmutable('2026-12-17 09:45:00', new \DateTimeZone('Indian/Reunion')));
        $commande->addLigne((new LigneCommande())->setPlat($plat)->setQuantite(2)->setPrixUnitaire('9.00'));

        $this->em->persist($commande);
        $this->em->flush();

        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/admin/commandes');
        $this->assertResponseIsSuccessful();

        $html = (string) $this->client->getResponse()->getContent();
        $this->assertStringContainsString('Hoarau', $html);
        $this->assertStringContainsString('Sarah', $html);
        $this->assertStringContainsString('06 92 12 34 56', $html);
        $this->assertStringContainsString('Cari poulet', $html);

        // Polling JSON endpoint (US-15)
        $this->client->request('GET', '/admin/commandes/check');
        $this->assertResponseIsSuccessful();
        $json = json_decode((string) $this->client->getResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame([$commande->getId()], $json['pendingIds']);
        $this->assertSame(1, $json['count']);

        // Mark as RETIREE (US-17)
        $form = $crawler->selectButton('Confirmer la commande')->form();
        $this->client->submit($form);
        $this->assertResponseRedirects('/admin/commandes');

        $this->em->clear();
        $updated = $this->em->find(Commande::class, $commande->getId());
        $this->assertSame(StatutCommandeEnum::RETIREE, $updated?->getStatut());
    }

    public function testAdminCanCreateDishAndToggleAvailabilityAndVisibility(): void
    {
        $admin = $this->createAdmin();
        $this->client->loginUser($admin);

        $crawler = $this->client->request('GET', '/admin/plats/nouveau');
        $this->assertResponseIsSuccessful();

        $tmpImg = tempnam(sys_get_temp_dir(), 'plat_').'.png';
        $img = imagecreatetruecolor(400, 300);
        imagefilledrectangle($img, 0, 0, 400, 300, imagecolorallocate($img, 233, 196, 106));
        imagepng($img, $tmpImg);

        $form = $crawler->selectButton('Ajouter le plat')->form([
            'plat[nom]' => 'Rougail saucisse',
            'plat[description]' => 'Riz, saucisses fumées, tomates',
            'plat[prix]' => '8.50',
            'plat[allergenes]' => 'Aucun',
            'plat[photoFile]' => $tmpImg,
        ]);
        $this->client->submit($form);
        @unlink($tmpImg);
        $this->assertResponseRedirects('/admin/plats');

        $listCrawler = $this->client->followRedirect();
        $this->assertResponseIsSuccessful();
        $this->assertStringContainsString('Rougail saucisse', (string) $this->client->getResponse()->getContent());

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $platCree = $em->getRepository(Plat::class)->findOneBy(['nom' => 'Rougail saucisse']);
        $this->assertNotNull($platCree?->getPhoto());
        $photoPath = static::getContainer()->getParameter('kernel.project_dir').'/public/uploads/plats/'.$platCree->getPhoto();
        $this->assertFileExists($photoPath);

        // Toggle availability to épuisé (US-12)
        $toggleForm = $listCrawler->selectButton('Marquer épuisé')->form();
        $this->client->submit($toggleForm);
        $this->assertResponseRedirects('/admin/plats');
        $listCrawler = $this->client->followRedirect();

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $plat = $em->getRepository(Plat::class)->findOneBy(['nom' => 'Rougail saucisse']);
        $this->assertNotNull($plat);
        $this->assertFalse($plat->isEstDisponible());

        // Client menu shows Épuisé
        $this->client->request('GET', '/');
        $this->assertStringContainsString('Épuisé', (string) $this->client->getResponse()->getContent());

        // Toggle visibility to hidden (US-11)
        $hideForm = $listCrawler->selectButton('Masquer')->form();
        $this->client->submit($hideForm);
        $this->assertResponseRedirects('/admin/plats');

        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->clear();
        $plat = $em->find(Plat::class, $plat->getId());
        $this->assertFalse($plat?->isEstVisible());

        if (isset($photoPath) && is_file($photoPath)) {
            @unlink($photoPath);
        }
    }
}
