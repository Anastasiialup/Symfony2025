<?php

namespace App\Entity;

use App\Repository\BookingFacilityRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: BookingFacilityRepository::class)]
class BookingFacility
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['booking_facility:read'])] // Додано групу
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'bookingFacilities')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['booking_facility:read'])] // Додано групу
    private ?Booking $booking = null;

    #[ORM\ManyToOne(inversedBy: 'bookingFacilities')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['booking_facility:read'])] // Додано групу
    private ?Facility $facility = null;

    #[ORM\Column]
    #[Groups(['booking_facility:read'])] // Додано групу
    private ?int $quantity = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Groups(['booking_facility:read'])] // Додано групу
    private ?string $priceAtBooking = null;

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