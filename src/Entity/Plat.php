<?php

namespace App\Entity;

use App\Repository\PlatRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: PlatRepository::class)]
#[ORM\Table(name: 'plat')]
#[ORM\HasLifecycleCallbacks]
class Plat
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Assert\NotBlank(message: 'Le nom du plat est obligatoire.')]
    #[Assert\Length(max: 100, maxMessage: 'Le nom du plat ne peut pas dépasser {{ limit }} caractères.')]
    private string $nom = '';

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 5, scale: 2)]
    #[Assert\NotBlank(message: 'Le prix est obligatoire.')]
    #[Assert\Positive(message: 'Le prix doit être supérieur à 0.')]
    #[Assert\LessThanOrEqual(value: 999.99, message: 'Le prix ne peut pas dépasser 999,99 €.')]
    private string $prix = '0.00';

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $photo = null;

    #[ORM\Column(length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'La liste des allergènes ne peut pas dépasser {{ limit }} caractères.')]
    private ?string $allergenes = null;

    #[ORM\Column]
    private bool $estDisponible = true;

    #[ORM\Column]
    private bool $estVisible = true;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: 'La quantité restante ne peut pas être négative.')]
    private ?int $stockRestant = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone('Indian/Reunion'));
        $this->createdAt = $now;
        $this->updatedAt = $now;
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

    public function getNom(): string
    {
        return $this->nom;
    }

    public function setNom(string $nom): static
    {
        $this->nom = trim($nom);

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description !== null ? trim($description) : null;

        return $this;
    }

    public function getPrix(): string
    {
        return $this->prix;
    }

    public function setPrix(string|float|int $prix): static
    {
        $this->prix = number_format((float) $prix, 2, '.', '');

        return $this;
    }

    public function getPrixCents(): int
    {
        return (int) round(((float) $this->prix) * 100);
    }

    public function getPhoto(): ?string
    {
        return $this->photo;
    }

    public function setPhoto(?string $photo): static
    {
        $this->photo = $photo;

        return $this;
    }

    public function getAllergenes(): ?string
    {
        return $this->allergenes;
    }

    public function setAllergenes(?string $allergenes): static
    {
        $trimmed = $allergenes !== null ? trim($allergenes) : null;
        $this->allergenes = ($trimmed === '' ? null : $trimmed);

        return $this;
    }

    /**
     * @return list<string>
     */
    public function getAllergenesList(): array
    {
        if ($this->allergenes === null || trim($this->allergenes) === '') {
            return [];
        }

        $items = array_map('trim', explode(',', $this->allergenes));

        return array_values(array_filter($items, static fn (string $item): bool => $item !== ''));
    }

    public function getAllergenesAffichage(): string
    {
        $items = $this->getAllergenesList();

        return $items !== [] ? implode(', ', $items) : 'Aucun allergène majeur';
    }

    public function isEstDisponible(): bool
    {
        return $this->estDisponible;
    }

    public function setEstDisponible(bool $estDisponible): static
    {
        $this->estDisponible = $estDisponible;

        return $this;
    }

    public function isEstVisible(): bool
    {
        return $this->estVisible;
    }

    public function setEstVisible(bool $estVisible): static
    {
        $this->estVisible = $estVisible;

        return $this;
    }

    public function getStockRestant(): ?int
    {
        return $this->stockRestant;
    }

    public function setStockRestant(?int $stockRestant): static
    {
        $this->stockRestant = $stockRestant;

        return $this;
    }

    public function isCommandable(): bool
    {
        if (!$this->estVisible || !$this->estDisponible) {
            return false;
        }

        return $this->stockRestant === null || $this->stockRestant > 0;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }
}
