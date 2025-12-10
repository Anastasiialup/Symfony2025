<?php

namespace App\Entity;

use App\Repository\PaymentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ORM\Table(name: 'payment')]
class Payment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['payment:read', 'booking:read'])]
    private ?int $id = null;

    /**
     * Пов'язане бронювання.
     * Група 'payment:read' дозволяє серіалізувати ID бронювання або його сутність.
     */
    #[ORM\ManyToOne(inversedBy: 'payments')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['payment:read'])]
    private ?Booking $booking = null;

    /**
     * Сума платежу (використовується тип DECIMAL для точності).
     * Зверніть увагу, що у PHP це поле буде оброблятися як рядок (string).
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Groups(['payment:read'])]
    private ?string $amount = null;

    /**
     * Метод оплати (наприклад, 'card', 'cash', 'transfer').
     */
    #[ORM\Column(length: 50)]
    #[Groups(['payment:read'])]
    private ?string $method = null;

    /**
     * Дата та час здійснення платежу. Використовуємо DateTimeImmutable.
     */
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    #[Groups(['payment:read'])]
    private ?\DateTimeImmutable $paidAt = null;

    /**
     * Статус платежу (наприклад, 'pending', 'completed', 'failed').
     */
    #[ORM\Column(length: 20)]
    #[Groups(['payment:read'])]
    private ?string $status = 'pending';


    // --- ГЕТЕРИ ТА СЕТЕРИ ---

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getBooking(): ?Booking
    {
        return $this->booking;
    }

    public function setBooking(?Booking $booking): static
    {
        $this->booking = $booking;

        return $this;
    }

    public function getAmount(): ?string
    {
        return $this->amount;
    }

    public function setAmount(string $amount): static
    {
        $this->amount = $amount;

        return $this;
    }

    public function getMethod(): ?string
    {
        return $this->method;
    }

    public function setMethod(string $method): static
    {
        $this->method = $method;

        return $this;
    }

    public function getPaidAt(): ?\DateTimeImmutable
    {
        return $this->paidAt;
    }

    public function setPaidAt(\DateTimeImmutable $paidAt): static
    {
        $this->paidAt = $paidAt;

        return $this;
    }

    public function getStatus(): ?string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }
}