<?php

namespace App\Entity;

use App\Repository\StudentRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert; // <<-- ДОДАНО

#[ORM\Entity(repositoryClass: StudentRepository::class)]
#[Assert\UniqueEntity(fields: ['email'], message: 'Ця електронна пошта вже використовується іншим студентом.')] // <<-- УНІКАЛЬНІСТЬ НА РІВНІ КЛАСУ
class Student
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['student:read', 'booking:read', 'maintenance_request:read', 'review:read'])]
    private ?int $id = null;

    /**
     * Ім'я.
     */
    #[ORM\Column(length: 100)]
    #[Groups(['student:read', 'booking:read', 'maintenance_request:read', 'review:read'])]
    #[Assert\NotBlank(message: 'Ім\'я є обов\'язковим.')]
    #[Assert\Length(max: 100, maxMessage: 'Ім\'я занадто довге (максимум {{ limit }} символів).')]
    #[Assert\Regex(
        pattern: '/^[\p{L}\s\-\']++$/u',
        message: 'Ім\'я може містити лише літери, пробіли, дефіси та апострофи.'
    )]
    private ?string $firstName = null;

    /**
     * Прізвище.
     */
    #[ORM\Column(length: 100)]
    #[Groups(['student:read', 'booking:read', 'maintenance_request:read', 'review:read'])]
    #[Assert\NotBlank(message: 'Прізвище є обов\'язковим.')]
    #[Assert\Length(max: 100, maxMessage: 'Прізвище занадто довге (максимум {{ limit }} символів).')]
    #[Assert\Regex(
        pattern: '/^[\p{L}\s\-\']++$/u',
        message: 'Прізвище може містити лише літери, пробіли, дефіси та апострофи.'
    )]
    private ?string $lastName = null;

    /**
     * Електронна пошта (обов'язкова та унікальна).
     */
    #[ORM\Column(length: 180, unique: true)]
    #[Groups(['student:read'])]
    #[Assert\NotBlank(message: 'Електронна пошта є обов\'язковою.')]
    #[Assert\Email(message: 'Недійсний формат електронної пошти.')]
    #[Assert\Length(max: 180, maxMessage: 'Електронна пошта занадто довга.')]
    private ?string $email = null;

    /**
     * Номер телефону (необов'язковий).
     */
    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['student:read'])]
    #[Assert\Length(max: 50, maxMessage: 'Номер телефону занадто довгий.')]
    #[Assert\Regex(
        pattern: '/^[\d\s\+\-\(\)]+$/',
        message: 'Номер телефону містить неприпустимі символи.'
    )]
    private ?string $phone = null;

    /**
     * Дата народження.
     */
    #[ORM\Column(type: Types::DATE_MUTABLE, nullable: true)]
    #[Assert\Date(message: 'Недійсний формат дати народження.')]
    #[Assert\LessThanOrEqual('today', message: 'Дата народження не може бути у майбутньому.')]
    // Обмеження віку, наприклад, мінімальний вік 16 років
    #[Assert\LessThan(
        value: '-16 years',
        message: 'Студенту має бути принаймні 16 років.'
    )]
    private ?\DateTime $dateOfBirth = null;

    /**
     * Кімната, де проживає студент (необов'язково, якщо він не поселений).
     */
    #[ORM\ManyToOne(inversedBy: 'students')]
    // Не використовуємо NotNull, оскільки студент може ще не бути поселений
    private ?Room $room = null;

    /**
     * @var Collection<int, Booking>
     */
    #[ORM\OneToMany(targetEntity: Booking::class, mappedBy: 'property')]
    private Collection $bookings;

    /**
     * @var Collection<int, MaintenanceRequest>
     */
    #[ORM\OneToMany(targetEntity: MaintenanceRequest::class, mappedBy: 'student')]
    private Collection $maintenanceRequests;

    /**
     * @var Collection<int, Review>
     */
    #[ORM\OneToMany(targetEntity: Review::class, mappedBy: 'student')]
    private Collection $reviews;

    public function __construct()
    {
        $this->bookings = new ArrayCollection();
        $this->maintenanceRequests = new ArrayCollection();
        $this->reviews = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    // --- ДОДАТКОВІ ГЕТЕРИ ДЛЯ КОРЕКТНОЇ СЕРІАЛІЗАЦІЇ ---

    /**
     * Повертає ID кімнати для коректної JSON-серіалізації.
     */
    #[Groups(['student:read'])]
    public function getRoomId(): ?int
    {
        return $this->room?->getId();
    }

    /**
     * Повертає дату народження у форматі рядка.
     */
    #[Groups(['student:read'])]
    public function getDateOfBirthString(): ?string
    {
        return $this->dateOfBirth?->format('Y-m-d');
    }

    // --- ОСНОВНІ ГЕТЕРИ/СЕТЕРИ ---

    #[Groups(['student:read'])]
    public function getFullName(): string
    {
        return $this->getFirstName() . ' ' . $this->getLastName();
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): static
    {
        $this->lastName = $lastName;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): static
    {
        $this->phone = $phone;

        return $this;
    }

    public function getDateOfBirth(): ?\DateTime
    {
        return $this->dateOfBirth;
    }

    public function setDateOfBirth(?\DateTime $dateOfBirth): static
    {
        $this->dateOfBirth = $dateOfBirth;

        return $this;
    }

    public function getRoom(): ?Room
    {
        return $this->room;
    }

    public function setRoom(?Room $room): static
    {
        $this->room = $room;

        return $this;
    }

    /**
     * @return Collection<int, Booking>
     */
    public function getBookings(): Collection
    {
        return $this->bookings;
    }

    public function addBooking(Booking $booking): static
    {
        if (!$this->bookings->contains($booking)) {
            $this->bookings->add($booking);
            $booking->setProperty($this);
        }

        return $this;
    }

    public function removeBooking(Booking $booking): static
    {
        if ($this->bookings->removeElement($booking)) {
            // set the owning side to null (unless already changed)
            if ($booking->getProperty() === $this) {
                $booking->setProperty(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, MaintenanceRequest>
     */
    public function getMaintenanceRequests(): Collection
    {
        return $this->maintenanceRequests;
    }

    public function addMaintenanceRequest(MaintenanceRequest $maintenanceRequest): static
    {
        if (!$this->maintenanceRequests->contains($maintenanceRequest)) {
            $this->maintenanceRequests->add($maintenanceRequest);
            $maintenanceRequest->setStudent($this);
        }

        return $this;
    }

    public function removeMaintenanceRequest(MaintenanceRequest $maintenanceRequest): static
    {
        if ($this->maintenanceRequests->removeElement($maintenanceRequest)) {
            // set the owning side to null (unless already changed)
            if ($maintenanceRequest->getStudent() === $this) {
                $maintenanceRequest->setStudent(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Review>
     */
    public function getReviews(): Collection
    {
        return $this->reviews;
    }

    public function addReview(Review $review): static
    {
        if (!$this->reviews->contains($review)) {
            $this->reviews->add($review);
            $review->setStudent($this);
        }

        return $this;
    }

    public function removeReview(Review $review): static
    {
        if ($this->reviews->removeElement($review)) {
            // set the owning side to null (unless already changed)
            if ($review->getStudent() === $this) {
                $review->setStudent(null);
            }
        }

        return $this;
    }
}