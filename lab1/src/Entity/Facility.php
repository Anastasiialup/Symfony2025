<?php

namespace App\Entity;

use App\Repository\FacilityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: FacilityRepository::class)]
class Facility
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['facility:read', 'booking_facility:read'])] // <-- ДОДАНО: booking_facility:read
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['facility:read', 'booking_facility:read'])] // <-- ДОДАНО: booking_facility:read
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['facility:read', 'booking_facility:read'])] // <-- ДОДАНО: booking_facility:read
    private ?string $description = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Groups(['facility:read', 'booking_facility:read'])] // <-- ДОДАНО: booking_facility:read
    private ?string $price = null;

    /**
     * @var Collection<int, BookingFacility>
     */
    #[ORM\OneToMany(targetEntity: BookingFacility::class, mappedBy: 'facility')]
    private Collection $bookingFacilities;

    public function __construct()
    {
        $this->bookingFacilities = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getPrice(): ?string
    {
        return $this->price;
    }

    public function setPrice(?string $price): static
    {
        $this->price = $price;

        return $this;
    }

    /**
     * @return Collection<int, BookingFacility>
     */
    public function getBookingFacilities(): Collection
    {
        return $this->bookingFacilities;
    }

    public function addBookingFacility(BookingFacility $bookingFacility): static
    {
        if (!$this->bookingFacilities->contains($bookingFacility)) {
            $this->bookingFacilities->add($bookingFacility);
            $bookingFacility->setFacility($this);
        }

        return $this;
    }

    public function removeBookingFacility(BookingFacility $bookingFacility): static
    {
        if ($this->bookingFacilities->removeElement($bookingFacility)) {
            // set the owning side to null (unless already changed)
            if ($bookingFacility->getFacility() === $this) {
                $bookingFacility->setFacility(null);
            }
        }

        return $this;
    }
}