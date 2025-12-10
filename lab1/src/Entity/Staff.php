<?php

namespace App\Entity;

use App\Repository\StaffRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups; // Додаємо цей use

#[ORM\Entity(repositoryClass: StaffRepository::class)]
class Staff
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['staff:read', 'maintenance_request:read'])] // Додано групи
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['staff:read', 'maintenance_request:read'])] // Додано групи
    private ?string $firstName = null;

    #[ORM\Column(length: 100)]
    #[Groups(['staff:read', 'maintenance_request:read'])] // Додано групи
    private ?string $lastName = null;

    #[ORM\Column(length: 100)]
    #[Groups(['staff:read', 'maintenance_request:read'])] // Додано групи
    private ?string $role = null;

    #[ORM\Column(length: 180, nullable: true)]
    #[Groups(['staff:read'])]
    private ?string $email = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['staff:read'])]
    private ?string $phone = null;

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

    // --- Гетеры/сетеры нижче залишаються без змін ---

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): static
    {
        $this->firstName = $firstName;

        return $this;
    }
    // ... (решта методів) ...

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