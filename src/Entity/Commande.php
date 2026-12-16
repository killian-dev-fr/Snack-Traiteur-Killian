<?php

namespace App\Entity;

use App\Enum\ServiceEnum;
use App\Enum\StatutCommandeEnum;
use App\Repository\CommandeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommandeRepository::class)]
#[ORM\Table(name: 'commande')]
#[ORM\HasLifecycleCallbacks]
class Commande
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    #[Assert\Length(max: 80, maxMessage: 'Le nom ne peut pas dépasser {{ limit }} caractères.')]
    private string $clientNom = '';

    #[ORM\Column(length: 80)]
    #[Assert\NotBlank(message: 'Le prénom est obligatoire.')]
    #[Assert\Length(max: 80, maxMessage: 'Le prénom ne peut pas dépasser {{ limit }} caractères.')]
    private string $clientPrenom = '';

    #[ORM\Column(length: 10)]
    #[Assert\NotBlank(message: 'Le téléphone est obligatoire.')]
    #[Assert\Regex(pattern: '/^\d{10}$/', message: 'Le numéro de téléphone doit contenir exactement 10 chiffres.')]
    private string $clientTelephone = '';

    #[ORM\Column(length: 10, enumType: ServiceEnum::class)]
    private ServiceEnum $service;

    #[ORM\Column(length: 20, enumType: StatutCommandeEnum::class)]
    private StatutCommandeEnum $statut = StatutCommandeEnum::EN_ATTENTE;

    #[ORM\Column(type: Types::DECIMAL, precision: 6, scale: 2)]
    private string $montantTotal = '0.00';

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    /**
     * @var Collection<int, LigneCommande>
     */
    #[ORM\OneToMany(targetEntity: LigneCommande::class, mappedBy: 'commande', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $lignes;

    public function __construct()
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Indian/Reunion'));
        $this->createdAt = $now;
        $this->updatedAt = $now;
        $this->lignes = new ArrayCollection();
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Indian/Reunion'));
        $this->createdAt ??= $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable('now', new \DateTimeZone('Indian/Reunion'));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getClientNom(): string
    {
        return $this->clientNom;
    }

    public function setClientNom(string $clientNom): static
    {
        $this->clientNom = trim($clientNom);

        return $this;
    }

    public function getClientPrenom(): string
    {
        return $this->clientPrenom;
    }

    public function setClientPrenom(string $clientPrenom): static
    {
        $this->clientPrenom = trim($clientPrenom);

        return $this;
    }

    public function getClientTelephone(): string
    {
        return $this->clientTelephone;
    }

    public function setClientTelephone(string $clientTelephone): static
    {
        $digitsOnly = preg_replace('/\D+/', '', $clientTelephone) ?? '';
        $this->clientTelephone = $digitsOnly;

        return $this;
    }

    public function getTelephoneFormate(): string
    {
        if (strlen($this->clientTelephone) === 10) {
            return implode(' ', str_split($this->clientTelephone, 2));
        }

        return $this->clientTelephone;
    }

    public function getService(): ServiceEnum
    {
        return $this->service;
    }

    public function setService(ServiceEnum $service): static
    {
        $this->service = $service;

        return $this;
    }

    public function getStatut(): StatutCommandeEnum
    {
        return $this->statut;
    }

    public function setStatut(StatutCommandeEnum $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getMontantTotal(): string
    {
        return $this->montantTotal;
    }

    public function setMontantTotal(string|float|int $montantTotal): static
    {
        $this->montantTotal = number_format((float) $montantTotal, 2, '.', '');

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    /**
     * @return Collection<int, LigneCommande>
     */
    public function getLignes(): Collection
    {
        return $this->lignes;
    }

    public function addLigne(LigneCommande $ligne): static
    {
        if (!$this->lignes->contains($ligne)) {
            $this->lignes->add($ligne);
            $ligne->setCommande($this);
        }

        return $this;
    }

    public function getNombreTotalBarquettes(): int
    {
        $total = 0;
        foreach ($this->lignes as $ligne) {
            $total += $ligne->getQuantite();
        }

        return $total;
    }
}
