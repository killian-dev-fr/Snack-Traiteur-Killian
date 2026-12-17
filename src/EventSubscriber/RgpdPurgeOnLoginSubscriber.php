<?php

namespace App\EventSubscriber;

use App\Repository\CommandeRepository;
use App\Service\HoraireService;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

#[AsEventListener(event: LoginSuccessEvent::class)]
class RgpdPurgeOnLoginSubscriber
{
    public function __construct(
        private readonly CommandeRepository $commandeRepository,
        private readonly HoraireService $horaireService,
        private readonly CacheItemPoolInterface $cache,
    ) {
    }

    public function __invoke(LoginSuccessEvent $event): void
    {
        $todayKey = 'rgpd_purge_'.$this->horaireService->now()->format('Y-m-d');
        $item = $this->cache->getItem($todayKey);

        if ($item->isHit()) {
            return;
        }

        $limite = $this->horaireService->now()->modify('-30 days');
        $this->commandeRepository->purgeOlderThan($limite);

        $item->set(true);
        $item->expiresAfter(86400);
        $this->cache->save($item);
    }
}
