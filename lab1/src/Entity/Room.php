<?php

namespace App\Entity;

use App\Repository\RoomRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: RoomRepository::class)]
class Room
{
    // Додаємо константу для уникнення магічних рядків та використання в інших сутностях
    public const MAINTENANCE_REQUEST_READ = 'request:read';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['room:read', 'student:read', 'booking:read', self::MAINTENANCE_REQUEST_READ])] // <<-- ДОДАНО
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Groups(['room:read', 'student:read', 'booking:read', self::MAINTENANCE_REQUEST_READ])] // <<-- ДОДАНО
    private ?string $number = null;

    #[ORM\Column(nullable: true)]
    #[Groups(['room:read', self::MAINTENANCE_REQUEST_READ])] // <<-- ДОДАНО
    private ?int $floor = null;

    #[ORM\Column]
    #[Groups(['room:read'])]
    private ?int $capacity = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Groups(['room:read'])]
    private ?string $pricePerMonth = null;

    #[ORM\Column(length: 50)]
    #[Groups(['room:read'])]
    private ?string $status = null;

    #[ORM\ManyToOne(inversedBy: 'rooms')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['room:read', self::MAINTENANCE_REQUEST_READ])] // <<-- ДОДАНО (також до Dormitory)
    private ?Dormitory $dormitory = null;

    /**
     * @var Collection<int, Student>
     */
    #[ORM\OneToMany(targetEntity: Student::class, mappedBy: 'room')]
    private Collection $students;

    /**
     * @var Collection<int, Booking>
     */
    #[ORM\OneToMany(targetEntity: Booking::class, mappedBy: 'room')]
    private Collection $bookings;

    /**
     * @var Collection<int, MaintenanceRequest>
     */
    #[ORM\OneToMany(targetEntity: MaintenanceRequest::class, mappedBy: 'room')]
    private Collection $maintenanceRequests;

    public function __construct()
    {
        $this->students = new ArrayCollection();
        $this->bookings = new ArrayCollection();
        $this->maintenanceRequests = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNumber(): ?string
    {
        return $this->number;
    }

    public function setNumber(string $number): static
    {
        $this->number = $number;

        return $this;
    }

    public function getFloor(): ?int
    {
        return $this->floor;
    }

    public function setFloor(?int $floor): static
    {
        $this->floor = $floor;

        return $this;
    }

    public function getCapacity(): ?int
    {
        return $this->capacity;
    }

    public function setCapacity(int $capacity): static
    {
        $this->capacity = $capacity;

        return $this;
    }

    public function getPricePerMonth(): ?string
    {
        return $this->pricePerMonth;
    }

    public function setPricePerMonth(string $pricePerMonth): static
    {
        $this->pricePerMonth = $pricePerMonth;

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

    public function getDormitory(): ?Dormitory
    {
        return $this->dormitory;
    }

    public function setDormitory(?Dormitory $dormitory): static
    {
        $this->dormitory = $dormitory;

        return $this;
    }

    /**
     * @return Collection<int, Student>
     */
    public function getStudents(): Collection
    {
        return $this->students;
    }

    public function addStudent(Student $student): static
    {
        if (!$this->students->contains($student)) {
            $this->students->add($student);
            $student->setRoom($this);
        }

        return $this;
    }

    public function removeStudent(Student $student): static
    {
        if ($this->students->removeElement($student)) {
            // set the owning side to null (unless already changed)
            if ($student->getRoom() === $this) {
                $student->setRoom(null);
            }
        }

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
            $booking->setRoom($this);
        }

        return $this;
    }

    public function removeBooking(Booking $booking): static
    {
        if ($this->bookings->removeElement($booking)) {
            // set the owning side to null (unless already changed)
            if ($booking->getRoom() === $this) {
                $booking->setRoom(null);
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
            $maintenanceRequest->setRoom($this);
        }

        return $this;
    }

    public function removeMaintenanceRequest(MaintenanceRequest $maintenanceRequest): static
    {
        if ($this->maintenanceRequests->removeElement($maintenanceRequest)) {
            // set the owning side to null (unless already changed)
            if ($maintenanceRequest->getRoom() === $this) {
                $maintenanceRequest->setRoom(null);
            }
        }

        return $this;
    }
}