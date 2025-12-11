<?php

namespace App\Entity;

use App\Repository\FacilityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
// ДОДАНО: Імпорт для Symfony Validator Constraints
use Symfony\Component\Validator\Constraints as Assert;
// ДОДАНО: Імпорт для UniqueEntity
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;

#[ORM\Entity(repositoryClass: FacilityRepository::class)]
// Обмеження на рівні класу: назва послуги має бути унікальною
#[UniqueEntity(fields: ['name'], message: 'Послуга з такою назвою вже існує.')]
class Facility
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['facility:read', 'booking_facility:read'])]
    private ?int $id = null;

    /**
     * ОБМЕЖЕННЯ: Обов'язкове поле, унікальність (на рівні класу), довжина.
     */
    #[ORM\Column(length: 100)]
    #[Groups(['facility:read', 'booking_facility:read'])]
    #[Assert\NotBlank(message: 'Назва послуги не може бути порожньою.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Назва повинна містити мінімум {{ limit }} символів.',
        maxMessage: 'Назва не може перевищувати {{ limit }} символів.'
    )]
    private ?string $name = null;

    /**
     * ОБМЕЖЕННЯ: Максимальна довжина (для TEXT типу), може бути NULL.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Groups(['facility:read', 'booking_facility:read'])]
    #[Assert\Length(
        max: 500, // Обмежуємо для практичності, хоча TEXT тип більший
        maxMessage: 'Опис не може перевищувати {{ limit }} символів.'
    )]
    private ?string $description = null;

    /**
     * ОБМЕЖЕННЯ: Має бути числом, невід'ємним (>= 0), з обмеженням на максимальну суму.
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: true)]
    #[Groups(['facility:read', 'booking_facility:read'])]
    #[Assert\Type(type: 'numeric', message: 'Ціна має бути числовим значенням.')]
    #[Assert\PositiveOrZero(message: 'Ціна не може бути від’ємною.')]
    #[Assert\LessThanOrEqual(
        value: 99999.99,
        message: 'Ціна занадто висока (максимум {{ compared_value }}).'
    )]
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
        // Важливо: Doctrine зберігає DECIMAL як string, тому валідація Assert\Type('numeric') потрібна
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