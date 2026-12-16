<?php

namespace App\Command;

use App\Repository\CommandeRepository;
use App\Service\HoraireService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:purge-commandes',
    description: 'Supprime les commandes datant de plus de 30 jours (RGPD).',
)]
class PurgeCommandesCommand extends Command
{
    public function __construct(
        private readonly CommandeRepository $commandeRepository,
        private readonly HoraireService $horaireService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $limite = $this->horaireService->now()->modify('-30 days');
        $supprimees = $this->commandeRepository->purgeOlderThan($limite);

        $io->success(sprintf('%d commande(s) antérieure(s) au %s supprimée(s).', $supprimees, $limite->format('d/m/Y H:i')));

        return Command::SUCCESS;
    }
}
