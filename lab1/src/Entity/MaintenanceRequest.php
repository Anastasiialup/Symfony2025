<?php

namespace App\Entity;

use App\Repository\MaintenanceRequestRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use DateTimeImmutable;
use Symfony\Component\Serializer\Annotation\Groups; // Важливо: Імпорт Groups

#[ORM\Entity(repositoryClass: MaintenanceRequestRepository::class)]
class MaintenanceRequest
{
    // Визначення групи для читання даних про запит
    public const GROUP_READ = 'request:read';
    public const GROUP_WRITE = 'request:write';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups([self::GROUP_READ])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'maintenanceRequests')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups([self::GROUP_READ, self::GROUP_WRITE])]
    private ?Room $room = null;

    #[ORM\ManyToOne(inversedBy: 'maintenanceRequests')]
    #[Groups([self::GROUP_READ, self::GROUP_WRITE])]
    private ?Student $student = null;

    #[ORM\ManyToOne(inversedBy: 'maintenanceRequests')]
    #[Groups([self::GROUP_READ])]
    private ?Staff $staffAssigned = null;

    #[ORM\Column(type: Types::TEXT)]
    #[Groups([self::GROUP_READ, self::GROUP_WRITE])]
    private ?string $description = null;

    #[ORM\Column(length: 50)]
    #[Groups([self::GROUP_READ])]
    private ?string $status = null;

    #[ORM\Column]
    #[Groups([self::GROUP_READ])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    #[Groups([self::GROUP_READ])]
    private ?\DateTimeImmutable $resolvedAt = null;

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