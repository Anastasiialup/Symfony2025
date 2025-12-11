<?php

namespace App\Entity;

use App\Repository\RoomRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert; // <<-- ДОДАНО

#[ORM\Entity(repositoryClass: RoomRepository::class)]
class Room
{
    // Додаємо константу для уникнення магічних рядків та використання в інших сутностях
    public const MAINTENANCE_REQUEST_READ = 'request:read';

    // Список допустимих статусів кімнати
    public const STATUSES = ['available', 'occupied', 'under_maintenance', 'reserved'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['room:read', 'student:read', 'booking:read', self::MAINTENANCE_REQUEST_READ])]
    private ?int $id = null;

    /**
     * Номер кімнати. Має бути унікальним у межах гуртожитку.
     */
    #[ORM\Column(length: 50)]
    #[Groups(['room:read', 'student:read', 'booking:read', self::MAINTENANCE_REQUEST_READ])]
    #[Assert\NotBlank(message: 'Номер кімнати не може бути порожнім.')]
    #[Assert\Length(max: 50, maxMessage: 'Номер кімнати занадто довгий (максимум {{ limit }} символів).')]
    // Хоча ми могли б використовувати UniqueEntity, валідація унікальності краще працює, коли вона залежить від іншого поля (dormitory), тому її краще реалізувати як кастомний Constraint або на рівні сервісу/форми.
    private ?string $number = null;

    /**
     * Поверх. Необов'язковий.
     */
    #[ORM\Column(nullable: true)]
    #[Groups(['room:read', self::MAINTENANCE_REQUEST_READ])]
    #[Assert\Type('integer', message: 'Поверх має бути цілим числом.')]
    #[Assert\PositiveOrZero(message: 'Поверх не може бути від\'ємним.')]
    private ?int $floor = null;

    /**
     * Максимальна кількість мешканців.
     */
    #[ORM\Column]
    #[Groups(['room:read'])]
    #[Assert\NotNull(message: 'Місткість є обов\'язковою.')]
    #[Assert\Type('integer', message: 'Місткість має бути числом.')]
    #[Assert\Range(
        min: 1,
        max: 8, // Зазвичай кімнати мають місткість не більше 8
        notInRangeMessage: 'Місткість кімнати має бути від {{ min }} до {{ max }} осіб.'
    )]
    private ?int $capacity = null;

    /**
     * Ціна за місяць.
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Groups(['room:read'])]
    #[Assert\NotBlank(message: 'Ціна за місяць є обов\'язковою.')]
    #[Assert\Type('numeric', message: 'Ціна має бути числом.')]
    #[Assert\GreaterThan(value: 0, message: 'Ціна має бути більшою за нуль.')]
    #[Assert\Regex(
        pattern: '/^\d+(\.\d{1,2})?$/',
        message: 'Ціна має бути у форматі грошової одиниці (до двох знаків після коми).'
    )]
    private ?string $pricePerMonth = null;

    /**
     * Поточний статус кімнати.
     */
    #[ORM\Column(length: 50)]
    #[Groups(['room:read'])]
    #[Assert\NotBlank(message: 'Статус кімнати є обов\'язковим.')]
    #[Assert\Choice(
        choices: self::STATUSES,
        message: 'Виберіть дійсний статус кімнати.'
    )]
    private ?string $status = null;

    /**
     * Зв'язок із гуртожитком (обов'язковий).
     */
    #[ORM\ManyToOne(inversedBy: 'rooms')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['room:read', self::MAINTENANCE_REQUEST_READ])]
    #[Assert\NotNull(message: 'Кімната повинна бути пов\'язана з гуртожитком.')]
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