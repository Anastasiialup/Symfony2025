<?php

namespace App\Entity;

use App\Repository\MaintenanceRequestRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: MaintenanceRequestRepository::class)]
#[Assert\Callback([self::class, 'validateDependencies'], groups: [self::GROUP_WRITE])]
class MaintenanceRequest
{
    // Фіксовані статуси для використання в Assert\Choice
    public const STATUS_NEW = 'NEW';
    public const STATUS_IN_PROGRESS = 'IN_PROGRESS';
    public const STATUS_RESOLVED = 'RESOLVED';
    public const STATUS_CLOSED = 'CLOSED';

    // Визначення групи для читання даних про запит
    public const GROUP_READ = 'request:read';
    public const GROUP_WRITE = 'request:write';
    public const STATUSES = [
        self::STATUS_NEW,
        self::STATUS_IN_PROGRESS,
        self::STATUS_RESOLVED,
        self::STATUS_CLOSED
    ];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([self::GROUP_READ])]
    private ?int $id = null;

    /**
     * ОБМЕЖЕННЯ: Обов'язкове поле (null=false в JoinColumn).
     */
    #[ORM\ManyToOne(inversedBy: 'maintenanceRequests')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups([self::GROUP_READ, self::GROUP_WRITE])]
    #[Assert\NotNull(message: 'Запит повинен бути прив\'язаний до конкретної кімнати.')]
    private ?Room $room = null;

    /**
     * ОБМЕЖЕННЯ: Може бути NULL, але має бути валідовано разом зі Staff (на рівні класу).
     */
    #[ORM\ManyToOne(inversedBy: 'maintenanceRequests')]
    #[Groups([self::GROUP_READ, self::GROUP_WRITE])]
    private ?Student $student = null;

    /**
     * ОБМЕЖЕННЯ: Призначається персоналом, може бути NULL.
     */
    #[ORM\ManyToOne(inversedBy: 'maintenanceRequests')]
    #[Groups([self::GROUP_READ])]
    private ?Staff $staffAssigned = null;

    /**
     * ОБМЕЖЕННЯ: Обов'язковий опис, мінімальна та максимальна довжина.
     */
    #[ORM\Column(type: Types::TEXT)]
    #[Groups([self::GROUP_READ, self::GROUP_WRITE])]
    #[Assert\NotBlank(message: 'Опис проблеми не може бути порожнім.')]
    #[Assert\Length(
        min: 15,
        max: 500,
        minMessage: 'Опис має бути довшим за {{ limit }} символів.',
        maxMessage: 'Опис не може перевищувати {{ limit }} символів.'
    )]
    private ?string $description = null;

    /**
     * ОБМЕЖЕННЯ: Фіксований вибір зі списку дозволених статусів.
     */
    #[ORM\Column(length: 50)]
    #[Groups([self::GROUP_READ])]
    #[Assert\NotBlank(message: 'Статус не може бути порожнім.')]
    #[Assert\Choice(
        choices: self::STATUSES,
        message: 'Недопустимий статус. Дозволені: {{ choices }}.'
    )]
    private ?string $status = null;

    /**
     * ОБМЕЖЕННЯ: Дата створення обов'язкова і не може бути у майбутньому.
     */
    #[ORM\Column]
    #[Groups([self::GROUP_READ])]
    #[Assert\NotNull(message: 'Дата створення є обов\'язковою.')]
    #[Assert\LessThanOrEqual(
        value: 'now',
        message: 'Дата створення не може бути в майбутньому.'
    )]
    private ?\DateTimeImmutable $createdAt = null;

    /**
     * ОБМЕЖЕННЯ: Дата вирішення не може бути раніше дати створення.
     */
    #[ORM\Column(nullable: true)]
    #[Groups([self::GROUP_READ])]
    #[Assert\GreaterThanOrEqual(
        propertyPath: 'createdAt',
        message: 'Дата вирішення не може бути ранішою за дату створення запиту.'
    )]
    private ?\DateTimeImmutable $resolvedAt = null;

    public function __construct()
    {
        // Встановлюємо дату створення при ініціалізації об'єкта
        $this->createdAt = new DateTimeImmutable();
        $this->status = self::STATUS_NEW; // Встановлюємо початковий статус
    }

    // --- Кастомний метод валідації на рівні класу ---
    public static function validateDependencies(MaintenanceRequest $request, ExecutionContextInterface $context): void
    {
        // Логіка: Запит має бути поданий або Студентом, або Персоналом (якщо персонал створює запит)
        if ($request->getStudent() === null && $request->getStaffAssigned() === null) {
            $context
                ->buildViolation('Запит має бути поданий Студентом або, у випадку внутрішнього запиту, бути прив\'язаним до члена Персоналу.')
                ->atPath('student') // Прив'язуємо помилку до поля student для зручності
                ->addViolation();
        }
    }
    // --------------------------------------------------

    public function getId(): ?int
    {
        return $this->id;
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

    public function getStudent(): ?Student
    {
        return $this->student;
    }

    public function setStudent(?Student $student): static
    {
        $this->student = $student;

        return $this;
    }

    public function getStaffAssigned(): ?Staff
    {
        return $this->staffAssigned;
    }

    public function setStaffAssigned(?Staff $staffAssigned): static
    {
        $this->staffAssigned = $staffAssigned;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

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

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function getResolvedAt(): ?\DateTimeImmutable
    {
        return $this->resolvedAt;
    }

    public function setResolvedAt(?\DateTimeImmutable $resolvedAt): static
    {
        $this->resolvedAt = $resolvedAt;

        return $this;
    }
}