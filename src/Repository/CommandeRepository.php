<?php

namespace App\Repository;

use App\Entity\Commande;
use App\Enum\StatutCommandeEnum;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    /**
     * @return list<Commande>
     */
    public function findCommandesDuJour(\DateTimeImmutable $date, ?StatutCommandeEnum $statut = null): array
    {
        $debutJour = $date->setTime(0, 0, 0);
        $finJour = $date->setTime(23, 59, 59);

        $qb = $this->createQueryBuilder('c')
            ->leftJoin('c.lignes', 'l')
            ->addSelect('l')
            ->leftJoin('l.plat', 'p')
            ->addSelect('p')
            ->andWhere('c.createdAt BETWEEN :debut AND :fin')
            ->setParameter('debut', $debutJour)
            ->setParameter('fin', $finJour);

        if ($statut !== null) {
            $qb->andWhere('c.statut = :statut')
                ->setParameter('statut', $statut)
                ->orderBy('c.id', 'ASC');
        } else {
            $qb->orderBy('c.id', 'DESC');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * @return list<int>
     */
    public function findIdsEnAttenteDuJour(\DateTimeImmutable $date): array
    {
        $debutJour = $date->setTime(0, 0, 0);
        $finJour = $date->setTime(23, 59, 59);

        $rows = $this->createQueryBuilder('c')
            ->select('c.id')
            ->andWhere('c.createdAt BETWEEN :debut AND :fin')
            ->andWhere('c.statut = :statut')
            ->setParameter('debut', $debutJour)
            ->setParameter('fin', $finJour)
            ->setParameter('statut', StatutCommandeEnum::EN_ATTENTE)
            ->orderBy('c.id', 'ASC')
            ->getQuery()
            ->getSingleColumnResult();

        return array_map('intval', $rows);
    }

    /**
     * Returns total quantity per dish for pending orders of the given day (US-16).
     *
     * @return list<array{platId: int, platNom: string, totalQuantite: int}>
     */
    public function getTotauxBarquettesEnAttenteDuJour(\DateTimeImmutable $date): array
    {
        $debutJour = $date->setTime(0, 0, 0);
        $finJour = $date->setTime(23, 59, 59);

        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('p.id AS platId, p.nom AS platNom, SUM(l.quantite) AS totalQuantite')
            ->from('App\Entity\LigneCommande', 'l')
            ->innerJoin('l.commande', 'c')
            ->innerJoin('l.plat', 'p')
            ->andWhere('c.createdAt BETWEEN :debut AND :fin')
            ->andWhere('c.statut = :statut')
            ->setParameter('debut', $debutJour)
            ->setParameter('fin', $finJour)
            ->setParameter('statut', StatutCommandeEnum::EN_ATTENTE)
            ->groupBy('p.id, p.nom')
            ->orderBy('p.nom', 'ASC')
            ->getQuery()
            ->getArrayResult();

        return array_map(static fn (array $row): array => [
            'platId' => (int) $row['platId'],
            'platNom' => (string) $row['platNom'],
            'totalQuantite' => (int) $row['totalQuantite'],
        ], $rows);
    }

    public function purgeOlderThan(\DateTimeImmutable $limite): int
    {
        return (int) $this->getEntityManager()
            ->createQuery('DELETE FROM App\Entity\Commande c WHERE c.createdAt < :limite')
            ->setParameter('limite', $limite)
            ->execute();
    }
}
