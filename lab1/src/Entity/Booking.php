<?php

namespace App\Entity;

use App\Repository\BookingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

use App\Entity\Student;
use App\Entity\Room;
use App\Entity\Payment;
use App\Entity\BookingFacility;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
class Booking
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['booking:read', 'payment:read', 'booking_facility:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['booking:read'])]
    private ?Student $student = null;

    #[ORM\ManyToOne(inversedBy: 'bookings')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['booking:read'])]
    private ?Room $room = null;

    #[ORM\Column]
    #[Groups(['booking:read', 'booking_facility:read'])]
    private ?\DateTimeImmutable $checkIn = null;

    #[ORM\Column]
    #[Groups(['booking:read', 'booking_facility:read'])]
    private ?\DateTimeImmutable $checkOut = null;

    #[ORM\Column(length: 50)]
    #[Groups(['booking:read', 'booking_facility:read'])]
    private ?string $status = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Groups(['booking:read', 'booking_facility:read'])]
    private ?string $totalPrice = null;

    #[ORM\OneToMany(mappedBy: 'booking', targetEntity: Payment::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['booking:read'])]
    private Collection $payments;

    #[ORM\OneToMany(mappedBy: 'booking', targetEntity: BookingFacility::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['booking:read'])]
    private Collection $bookingFacilities;

    public function __construct()
    {
        $this->payments = new ArrayCollection();
        $this->bookingFacilities = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }
    public function getStudent(): ?Student { return $this->student; }
    public function setStudent(?Student $student): static { $this->student = $student; return $this; }
    public function getRoom(): ?Room { return $this->room; }
    public function setRoom(?Room $room): static { $this->room = $room; return $this; }
    public function getCheckIn(): ?\DateTimeImmutable { return $this->checkIn; }
    public function setCheckIn(\DateTimeImmutable $checkIn): static { $this->checkIn = $checkIn; return $this; }
    public function getCheckOut(): ?\DateTimeImmutable { return $this->checkOut; }
    public function setCheckOut(\DateTimeImmutable $checkOut): static { $this->checkOut = $checkOut; return $this; }
    public function getStatus(): ?string { return $this->status; }
    public function setStatus(string $status): static { $this->status = $status; return $this; }
    public function getTotalPrice(): ?string { return $this->totalPrice; }
    public function setTotalPrice(string $totalPrice): static { $this->totalPrice = $totalPrice; return $this; }

    /** @return Collection<int, Payment> */
    public function getPayments(): Collection { return $this->payments; }
    public function addPayment(Payment $payment): static {
        if (!$this->payments->contains($payment)) {
            $this->payments->add($payment);
            $payment->setBooking($this);
        }
        return $this;
    }
    public function removePayment(Payment $payment): static {
        if ($this->payments->removeElement($payment) && $payment->getBooking() === $this) {
            $payment->setBooking(null);
        }
        return $this;
    }

    /** @return Collection<int, BookingFacility> */
    public function getBookingFacilities(): Collection { return $this->bookingFacilities; }
    public function addBookingFacility(BookingFacility $bookingFacility): static {
        if (!$this->bookingFacilities->contains($bookingFacility)) {
            $this->bookingFacilities->add($bookingFacility);
            $bookingFacility->setBooking($this);
        }
        return $this;
    }
    public function removeBookingFacility(BookingFacility $bookingFacility): static {
        if ($this->bookingFacilities->removeElement($bookingFacility) && $bookingFacility->getBooking() === $this) {
            $bookingFacility->setBooking(null);
        }
        return $this;
    }
}
