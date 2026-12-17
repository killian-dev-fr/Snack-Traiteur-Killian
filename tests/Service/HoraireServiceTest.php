<?php

namespace App\Tests\Service;

use App\Enum\ServiceEnum;
use App\Service\HoraireService;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;

class HoraireServiceTest extends TestCase
{
    public function testCréneauxOuvertureEtFermeture(): void
    {
        $tz = new \DateTimeZone(HoraireService::TIMEZONE);

        $cas = [
            ['2026-12-17 08:59:00', null, 'Commandes fermées, ouverture à 9 h'],
            ['2026-12-17 09:00:00', ServiceEnum::MIDI, null],
            ['2026-12-17 10:15:00', ServiceEnum::MIDI, null],
            ['2026-12-17 11:00:00', ServiceEnum::MIDI, null],
            ['2026-12-17 11:15:00', null, 'Commandes du midi fermées, réouverture à 16 h'],
            ['2026-12-17 16:00:00', ServiceEnum::SOIR, null],
            ['2026-12-17 17:30:00', ServiceEnum::SOIR, null],
            ['2026-12-17 19:00:00', ServiceEnum::SOIR, null],
            ['2026-12-17 19:01:00', null, 'Commandes du soir fermées, réouverture demain à 9 h'],
        ];

        foreach ($cas as [$dateStr, $expectedService, $expectedMessage]) {
            $clock = new MockClock(new \DateTimeImmutable($dateStr, $tz));
            $service = new HoraireService($clock);

            $this->assertSame($expectedService, $service->getServiceActif(), $dateStr);
            $this->assertSame($expectedService !== null, $service->isOuvert(), $dateStr);
            $this->assertSame($expectedMessage, $service->getMessageFermeture(), $dateStr);
        }
    }
}
