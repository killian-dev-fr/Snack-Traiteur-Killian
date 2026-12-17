<?php

namespace App\Service;

use App\Enum\ServiceEnum;
use Symfony\Component\Clock\ClockInterface;

class HoraireService
{
    public const string TIMEZONE = 'Indian/Reunion';

    public function __construct(
        private readonly ClockInterface $clock,
    ) {
    }

    public function now(): \DateTimeImmutable
    {
        return $this->clock->now()->setTimezone(new \DateTimeZone(self::TIMEZONE));
    }

    public function getServiceActif(?\DateTimeImmutable $moment = null): ?ServiceEnum
    {
        $now = ($moment ?? $this->now())->setTimezone(new \DateTimeZone(self::TIMEZONE));
        $minutes = ((int) $now->format('G')) * 60 + (int) $now->format('i');

        if ($minutes >= 9 * 60 && $minutes <= 11 * 60) {
            return ServiceEnum::MIDI;
        }

        if ($minutes >= 16 * 60 && $minutes <= 19 * 60) {
            return ServiceEnum::SOIR;
        }

        return null;
    }

    public function isOuvert(?\DateTimeImmutable $moment = null): bool
    {
        return $this->getServiceActif($moment) !== null;
    }

    public function getServiceParDefaut(?\DateTimeImmutable $moment = null): ServiceEnum
    {
        $actif = $this->getServiceActif($moment);
        if ($actif !== null) {
            return $actif;
        }

        $now = ($moment ?? $this->now())->setTimezone(new \DateTimeZone(self::TIMEZONE));
        $minutes = ((int) $now->format('G')) * 60 + (int) $now->format('i');

        return $minutes < 15 * 60 ? ServiceEnum::MIDI : ServiceEnum::SOIR;
    }

    public function getMessageFermeture(?\DateTimeImmutable $moment = null): ?string
    {
        $now = ($moment ?? $this->now())->setTimezone(new \DateTimeZone(self::TIMEZONE));

        if ($this->getServiceActif($now) !== null) {
            return null;
        }

        $minutes = ((int) $now->format('G')) * 60 + (int) $now->format('i');

        if ($minutes < 9 * 60) {
            return 'Commandes fermées, ouverture à 9 h';
        }

        if ($minutes < 16 * 60) {
            return 'Commandes du midi fermées, réouverture à 16 h';
        }

        return 'Commandes du soir fermées, réouverture demain à 9 h';
    }
}
