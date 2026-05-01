<?php

namespace App\Entity;

use App\Repository\InvoiceItemRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: InvoiceItemRepository::class)]
#[ORM\Table(name: 'invoice_items')]
class InvoiceItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Invoice::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false)]
    private Invoice $invoice;

    #[ORM\Column(length: 500)]
    private string $description;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private float $quantity;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private float $unitPrice;

    #[ORM\Column(type: 'decimal', precision: 10, scale: 2)]
    private float $subtotal;

    public function getId(): ?int { return $this->id; }
    public function getInvoice(): Invoice { return $this->invoice; }
    public function setInvoice(Invoice $invoice): static { $this->invoice = $invoice; return $this; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }
    public function getQuantity(): float { return (float) $this->quantity; }
    public function setQuantity(float $quantity): static { $this->quantity = $quantity; return $this; }
    public function getUnitPrice(): float { return (float) $this->unitPrice; }
    public function setUnitPrice(float $price): static { $this->unitPrice = $price; return $this; }
    public function getSubtotal(): float { return (float) $this->subtotal; }

    public function computeSubtotal(): void
    {
        $this->subtotal = round($this->quantity * $this->unitPrice, 2);
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'description' => $this->description,
            'quantity' => $this->getQuantity(),
            'unit_price' => $this->getUnitPrice(),
            'subtotal' => $this->getSubtotal(),
        ];
    }
}
