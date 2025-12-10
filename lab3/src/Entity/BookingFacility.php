<?php

namespace App\Entity;

use App\Repository\BookingFacilityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
// ДОДАНО: Імпорт для Symfony Validator Constraints
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: BookingFacilityRepository::class)]
class BookingFacility
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['booking_facility:read'])]
    private ?int $id = null;

    // ОБМЕЖЕННЯ ВІДНОСИН: Обов'язковий зв'язок з бронюванням
    #[ORM\ManyToOne(inversedBy: 'bookingFacilities')]
    #[ORM\JoinColumn(nullable: false)] // ORM: NOT NULL в БД
    #[Groups(['booking_facility:read'])]
    #[Assert\NotNull(message: "Об'єкт повинен бути пов'язаний з бронюванням.")] // VAL: Перевірка на NULL
    private ?Booking $booking = null;

    // ОБМЕЖЕННЯ ВІДНОСИН: Обов'язковий зв'язок з послугою
    #[ORM\ManyToOne(inversedBy: 'bookingFacilities')]
    #[ORM\JoinColumn(nullable: false)] // ORM: NOT NULL в БД
    #[Groups(['booking_facility:read'])]
    #[Assert\NotNull(message: "Об'єкт повинен бути пов'язаний з послугою.")] // VAL: Перевірка на NULL
    private ?Facility $facility = null;

    // ОБМЕЖЕННЯ КІЛЬКОСТІ: Має бути ціле число, більше 0
    #[ORM\Column]
    #[Groups(['booking_facility:read'])]
    #[Assert\NotNull(message: "Кількість є обов'язковою.")]
    #[Assert\Positive(message: "Кількість послуг має бути більшою за нуль.")]
    private ?int $quantity = null;

    // ОБМЕЖЕННЯ ЦІНИ: Використовується DECIMAL, має бути невід'ємною
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Groups(['booking_facility:read'])]
    #[Assert\NotBlank(message: "Ціна на момент бронювання є обов'язковою.")]
    #[Assert\PositiveOrZero(message: "Ціна не може бути від'ємною.")]
    private ?string $priceAtBooking = null;

    // --- Геттери та Сеттери залишаються незмінними ---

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

    public function getFacility(): ?Facility
    {
        return $this->facility;
    }

    public function setFacility(?Facility $facility): static
    {
        $this->facility = $facility;

        return $this;
    }

    public function getQuantity(): ?int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getPriceAtBooking(): ?string
    {
        return $this->priceAtBooking;
    }

    public function setPriceAtBooking(string $priceAtBooking): static
    {
        $this->priceAtBooking = $priceAtBooking;

        return $this;
    }
}