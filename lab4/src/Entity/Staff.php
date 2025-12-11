<?php

namespace App\Entity;

use App\Repository\StaffRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert; // <<-- ДОДАНО

#[ORM\Entity(repositoryClass: StaffRepository::class)]
class Staff
{
    // Список допустимих ролей персоналу
    public const ROLES = ['administrator', 'cleaner', 'maintenance_worker', 'security', 'manager'];

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['staff:read', 'maintenance_request:read'])]
    private ?int $id = null;

    /**
     * Ім'я.
     */
    #[ORM\Column(length: 100)]
    #[Groups(['staff:read', 'maintenance_request:read'])]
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
    #[Groups(['staff:read', 'maintenance_request:read'])]
    #[Assert\NotBlank(message: 'Прізвище є обов\'язковим.')]
    #[Assert\Length(max: 100, maxMessage: 'Прізвище занадто довге (максимум {{ limit }} символів).')]
    #[Assert\Regex(
        pattern: '/^[\p{L}\s\-\']++$/u',
        message: 'Прізвище може містити лише літери, пробіли, дефіси та апострофи.'
    )]
    private ?string $lastName = null;

    /**
     * Посада/Роль персоналу.
     */
    #[ORM\Column(length: 100)]
    #[Groups(['staff:read', 'maintenance_request:read'])]
    #[Assert\NotBlank(message: 'Роль є обов\'язковою.')]
    #[Assert\Choice(
        choices: self::ROLES,
        message: 'Виберіть дійсну роль для персоналу.'
    )]
    private ?string $role = null;

    /**
     * Електронна пошта (необов'язкова, але якщо присутня, має бути унікальною).
     */
    #[ORM\Column(length: 180, nullable: true, unique: true)]
    #[Groups(['staff:read'])]
    #[Assert\Email(message: 'Недійсний формат електронної пошти.')]
    #[Assert\Length(max: 180, maxMessage: 'Електронна пошта занадто довга.')]
    // Унікальність (unique: true в ORM) забезпечується Doctrine, але для фронтенду краще додати UniqueEntity на рівні класу, якщо це поле було б nullable=false.
    private ?string $email = null;

    /**
     * Номер телефону (необов'язковий).
     */
    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['staff:read'])]
    #[Assert\Length(max: 50, maxMessage: 'Номер телефону занадто довгий.')]
    #[Assert\Regex(
        pattern: '/^[\d\s\+\-\(\)]+$/',
        message: 'Номер телефону містить неприпустимі символи.'
    )]
    private ?string $phone = null;

    /**
     * Гуртожиток, до якого прикріплений персонал (необов'язковий, якщо персонал централізований).
     */
    #[ORM\ManyToOne(inversedBy: 'staff')]
    #[Groups(['staff:read'])]
    private ?Dormitory $dormitory = null;

    /**
     * @var Collection<int, MaintenanceRequest>
     */
    #[ORM\OneToMany(targetEntity: MaintenanceRequest::class, mappedBy: 'staffAssigned')]
    private Collection $maintenanceRequests;

    public function __construct()
    {
        $this->maintenanceRequests = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    #[Groups(['staff:read', 'maintenance_request:read'])]
    public function getFullName(): string
    {
        return $this->getFirstName() . ' ' . $this->getLastName();
    }

    // --- Getters and Setters залишаються без змін ---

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

    public function getRole(): ?string
    {
        return $this->role;
    }

    public function setRole(string $role): static
    {
        $this->role = $role;

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): static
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
            $maintenanceRequest->setStaffAssigned($this);
        }

        return $this;
    }

    public function removeMaintenanceRequest(MaintenanceRequest $maintenanceRequest): static
    {
        if ($this->maintenanceRequests->removeElement($maintenanceRequest)) {
            // set the owning side to null (unless already changed)
            if ($maintenanceRequest->getStaffAssigned() === $this) {
                $maintenanceRequest->setStaffAssigned(null);
            }
        }

        return $this;
    }
}