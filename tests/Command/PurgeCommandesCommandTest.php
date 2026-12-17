<?php

namespace App\Tests\Command;

use App\Entity\Commande;
use App\Entity\LigneCommande;
use App\Entity\Plat;
use App\Enum\ServiceEnum;
use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\Console\Tester\CommandTester;

class PurgeCommandesCommandTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    public function testPurgeDeletesOrdersOlderThan30Days(): void
    {
        self::mockTime(new \DateTimeImmutable('2026-12-17 03:00:00', new \DateTimeZone('Indian/Reunion')));
        self::bootKernel();

        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $em->createQuery('DELETE FROM App\Entity\LigneCommande l')->execute();
        $em->createQuery('DELETE FROM App\Entity\Commande c')->execute();
        $em->createQuery('DELETE FROM App\Entity\Plat p')->execute();

        $plat = (new Plat())->setNom('Cari poulet')->setPrix('9.00');
        $em->persist($plat);

        $ancienne = (new Commande())
            ->setClientNom('Payet')
            ->setClientPrenom('Ancien')
            ->setClientTelephone('0692000001')
            ->setService(ServiceEnum::MIDI)
            ->setMontantTotal('9.00')
            ->setCreatedAt(new \DateTimeImmutable('2026-11-10 10:00:00', new \DateTimeZone('Indian/Reunion')));
        $ancienne->addLigne((new LigneCommande())->setPlat($plat)->setQuantite(1)->setPrixUnitaire('9.00'));

        $recente = (new Commande())
            ->setClientNom('Hoarau')
            ->setClientPrenom('Récent')
            ->setClientTelephone('0692000002')
            ->setService(ServiceEnum::MIDI)
            ->setMontantTotal('9.00')
            ->setCreatedAt(new \DateTimeImmutable('2026-12-15 10:00:00', new \DateTimeZone('Indian/Reunion')));
        $recente->addLigne((new LigneCommande())->setPlat($plat)->setQuantite(1)->setPrixUnitaire('9.00'));

        $em->persist($ancienne);
        $em->persist($recente);
        $em->flush();

        $ancienneId = $ancienne->getId();
        $recenteId = $recente->getId();

        $application = new Application(self::$kernel);
        $command = $application->find('app:purge-commandes');
        $tester = new CommandTester($command);
        $tester->execute([]);
        $tester->assertCommandIsSuccessful();

        $em->clear();
        /** @var CommandeRepository $repo */
        $repo = static::getContainer()->get(CommandeRepository::class);

        $this->assertNull($repo->find($ancienneId));
        $this->assertNotNull($repo->find($recenteId));
    }
}
