<?php

namespace App\Entity;

use App\Repository\BookingRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Сутність "Бронювання" (Booking).
 * Включає ORM-мапінг для бази даних та Symfony Constraints для валідації бізнес-логіки.
 */
#[ORM\Entity(repositoryClass: BookingRepository::class)]
// КОНСТРЕЙНТ НА РІВНІ КЛАСУ: Викликає спеціальний метод для перевірки логіки дат.
#[Assert\Callback(callback: 'validateCheckInCheckOutDates')]
class Booking
{
    // Ідентифікатор
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    // СЕРІАЛІЗАЦІЯ: Дозволяє відображати це поле у групі 'booking:read' та пов'язаних сутностях.
    #[Groups(['booking:read', 'payment:read', 'booking_facility:read'])]
    private ?int $id = null;

    // Зв'язок зі Студентом
    #[ORM\ManyToOne(inversedBy: 'bookings')]
    // ORM КОНСТРЕЙНТ: База даних вимагає NOT NULL для зовнішнього ключа.
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['booking:read'])]
    // ВАЛІДАТОР: Перевірка, що студент був наданий і існує.
    #[Assert\NotNull(message: "Бронювання повинно бути пов'язане зі студентом.")]
    private ?Student $student = null;

    // Зв'язок з Кімнатою
    #[ORM\ManyToOne(inversedBy: 'bookings')]
    // ORM КОНСТРЕЙНТ: База даних вимагає NOT NULL для зовнішнього ключа.
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['booking:read'])]
    // ВАЛІДАТОР: Перевірка, що кімната була надана і існує.
    #[Assert\NotNull(message: "Бронювання повинно бути пов'язане з кімнатою.")]
    private ?Room $room = null;

    // Дата заїзду (Check In)
    #[ORM\Column]
    #[Groups(['booking:read', 'booking_facility:read'])]
    // ВАЛІДАТОР: Перевірка, що дата встановлена.
    #[Assert\NotNull(message: "Дата заїзду є обов'язковою.")]
    // ВАЛІДАТОР: Дата не може бути у минулому (сьогодні або в майбутньому).
    #[Assert\FutureOrPresent(message: "Дата заїзду не може бути у минулому.")]
    private ?\DateTimeImmutable $checkIn = null;

    // Дата виїзду (Check Out)
    #[ORM\Column]
    #[Groups(['booking:read', 'booking_facility:read'])]
    // ВАЛІДАТОР: Перевірка, що дата встановлена.
    #[Assert\NotNull(message: "Дата виїзду є обов'язковою.")]
    // ВАЛІДАТОР: Дата має бути строго у майбутньому (пізніше за сьогодні).
    #[Assert\Future(message: "Дата виїзду має бути у майбутньому.")]
    private ?\DateTimeImmutable $checkOut = null;

    // Статус бронювання
    #[ORM\Column(length: 50)]
    #[Groups(['booking:read', 'booking_facility:read'])]
    // ВАЛІДАТОР: Перевірка, що рядок статусу не є порожнім.
    #[Assert\NotBlank(message: "Статус бронювання є обов'язковим.")]
    // ВАЛІДАТОР: Перевірка, що довжина не перевищує ліміт (50).
    #[Assert\Length(max: 50, maxMessage: "Статус не може бути довшим за {{ limit }} символів.")]
    // ВАЛІДАТОР: Статус має бути одним із дозволених значень (контроль бізнес-процесу).
    #[Assert\Choice(
        choices: ['pending', 'confirmed', 'cancelled', 'checked_in', 'checked_out'],
        message: "Недопустимий статус. Дозволені: pending, confirmed, cancelled, checked_in, checked_out."
    )]
    private ?string $status = null;

    // Загальна ціна
    // ORM КОНСТРЕЙНТ: Використовує DECIMAL для точних фінансових розрахунків (10 знаків, 2 після коми).
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, nullable: false)]
    #[Groups(['booking:read', 'booking_facility:read'])]
    // ВАЛІДАТОР: Перевірка, що ціна встановлена.
    #[Assert\NotBlank(message: "Загальна ціна є обов'язковою.")]
    // ВАЛІДАТОР: Перевірка, що ціна не є від'ємною (може бути 0).
    #[Assert\PositiveOrZero(message: "Загальна ціна не може бути від'ємною.")]
    private ?string $totalPrice = null;

    // Колекція Платежів
    // ORM КОНСТРЕЙНТ: Зв'язок One-To-Many.
    // ORM КОНСТРЕЙНТ: Каскадне збереження/видалення. Видалення бронювання видалить пов'язані платежі.
    #[ORM\OneToMany(mappedBy: 'booking', targetEntity: Payment::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['booking:read'])]
    private Collection $payments;

    // Колекція Додаткових Послуг
    // ORM КОНСТРЕЙНТ: Зв'язок One-To-Many.
    // ORM КОНСТРЕЙНТ: Каскадне збереження/видалення. Видалення бронювання видалить пов'язані послуги.
    #[ORM\OneToMany(mappedBy: 'booking', targetEntity: BookingFacility::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['booking:read'])]
    private Collection $bookingFacilities;

    public function __construct()
    {
        $this->payments = new ArrayCollection();
        $this->bookingFacilities = new ArrayCollection();
    }

    /**
     * Спеціальний метод валідації (викликається через #[Assert\Callback]).
     * Перевіряє, що дата виїзду (CheckOut) строго пізніша за дату заїзду (CheckIn).
     */
    public function validateCheckInCheckOutDates(ExecutionContextInterface $context): void
    {
        if ($this->checkIn !== null && $this->checkOut !== null && $this->checkIn >= $this->checkOut) {
            $context->buildViolation('Дата виїзду (Check Out) має бути пізнішою за дату заїзду (Check In).')
                ->atPath('checkOut')
                ->addViolation();
        }
    }


    // --- Геттери та Сеттери (стандартні методи доступу) ---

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