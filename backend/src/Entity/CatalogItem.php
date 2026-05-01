<?php

namespace App\Entity;

use App\Repository\CatalogItemRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CatalogItemRepository::class)]
#[ORM\Table(name: 'catalog_items')]
class CatalogItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $name;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private float $unitPrice;

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }
    public function getUnitPrice(): float { return (float) $this->unitPrice; }
    public function setUnitPrice(float $price): static { $this->unitPrice = $price; return $this; }

    public function toArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'unit_price' => $this->getUnitPrice()];
    }
}
