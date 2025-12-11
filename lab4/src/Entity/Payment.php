<?php

namespace App\Entity;

use App\Repository\PaymentRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use DateTimeImmutable;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ORM\Table(name: 'payment')]
class Payment
{
    // Фіксовані статуси та методи для використання в Assert\Choice
    public const STATUS_PENDING = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_REFUNDED = 'refunded';

    public const METHOD_CARD = 'card';
    public const METHOD_CASH = 'cash';
    public const METHOD_TRANSFER = 'transfer';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_COMPLETED,
        self::STATUS_FAILED,
        self::STATUS_REFUNDED
    ];

    public const METHODS = [
        self::METHOD_CARD,
        self::METHOD_CASH,
        self::METHOD_TRANSFER
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['payment:read', 'booking:read'])]
    private ?int $id = null;

    /**
     * Пов'язане бронювання.
     * ОБМЕЖЕННЯ: Обов'язкове поле.
     */
    #[ORM\ManyToOne(inversedBy: 'payments')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['payment:read'])]
    #[Assert\NotNull(message: 'Платіж має бути прив\'язаний до конкретного бронювання.')]
    private ?Booking $booking = null;

    /**
     * Сума платежу.
     * ОБМЕЖЕННЯ: Обов'язкове, числове, позитивне значення.
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Groups(['payment:read'])]
    #[Assert\NotBlank(message: 'Сума платежу є обов\'язковою.')]
    #[Assert\Type(type: 'numeric', message: 'Сума має бути числовим значенням.')]
    #[Assert\Positive(message: 'Сума платежу має бути більшою за нуль.')]
    #[Assert\Regex(
        pattern: '/^\d+(\.\d{1,2})?$/',
        message: 'Сума повинна мати не більше двох знаків після коми.'
    )]
    private ?string $amount = null;

    /**
     * Метод оплати.
     * ОБМЕЖЕННЯ: Фіксований вибір зі списку.
     */
    #[ORM\Column(length: 50)]
    #[Groups(['payment:read'])]
    #[Assert\NotBlank(message: 'Метод оплати є обов\'язковим.')]
    #[Assert\Choice(
        choices: self::METHODS,
        message: 'Недопустимий метод оплати. Дозволені: {{ choices }}.'
    )]
    private ?string $method = null;

    /**
     * Дата та час здійснення платежу.
     * ОБМЕЖЕННЯ: Обов'язкове, не може бути у майбутньому.
     */
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    #[Groups(['payment:read'])]
    #[Assert\NotNull(message: 'Дата оплати є обов\'язковою.')]
    #[Assert\LessThanOrEqual(
        value: 'now',
        message: 'Дата оплати не може бути в майбутньому.'
    )]
    private ?\DateTimeImmutable $paidAt = null;

    /**
     * Статус платежу.
     * ОБМЕЖЕННЯ: Фіксований вибір зі списку.
     */
    #[ORM\Column(length: 20)]
    #[Groups(['payment:read'])]
    #[Assert\NotBlank(message: 'Статус платежу є обов\'язковим.')]
    #[Assert\Choice(
        choices: self::STATUSES,
        message: 'Недопустимий статус платежу. Дозволені: {{ choices }}.'
    )]
    private ?string $status = self::STATUS_PENDING;

    public function __construct()
    {
        $this->paidAt = new DateTimeImmutable();
        // Статус за замовчуванням 'pending' вже визначений у властивості
    }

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