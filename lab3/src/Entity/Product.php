<?php

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use App\Repository\ProductRepository;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity; // Імпорт для унікальності

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[UniqueEntity(fields: ['slug'], message: 'Slug має бути унікальним.')]
#[UniqueEntity(fields: ['name'], message: 'Продукт із такою назвою вже існує.')]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Назва продукту.
     */
    #[ORM\Column(type: Types::STRING, length: 100, unique: true)]
    #[Assert\NotNull(message: 'Назва не може бути порожньою.')]
    #[Assert\NotBlank(message: 'Назва не може бути порожньою.')]
    #[Assert\Length(
        min: 3,
        max: 100,
        minMessage: 'Назва має містити щонайменше {{ limit }} символи.',
        maxMessage: 'Назва не може бути довшою за {{ limit }} символів.'
    )]
    #[Assert\Type('string', message: 'Назва має бути рядком.')]
    private string $name = '';

    /**
     * Детальний опис.
     */
    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotNull(message: 'Опис є обов\'язковим.')]
    #[Assert\NotBlank(message: 'Опис є обов\'язковим.')]
    #[Assert\Length(
        min: 20,
        minMessage: 'Опис має містити щонайменше {{ limit }} символів.'
    )]
    private string $description = '';

    /**
     * Спрощене посилання для URL.
     */
    #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
    #[Assert\NotNull(message: 'Slug не може бути порожнім.')]
    #[Assert\NotBlank(message: 'Slug не може бути порожнім.')]
    #[Assert\Regex(
        pattern: '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', // Типовий патерн для slug (малі літери, цифри, дефіси)
        message: 'Slug повинен містити лише малі латинські літери, цифри та дефіси.'
    )]
    private string $slug = '';

    /**
     * Ціна продукту.
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    #[Assert\NotNull(message: 'Ціна є обов\'язковою.')]
    #[Assert\NotBlank(message: 'Ціна є обов\'язковою.')]
    #[Assert\Type('numeric', message: 'Ціна має бути числовим значенням.')]
    #[Assert\GreaterThanOrEqual(value: 0.01, message: 'Ціна має бути більшою за нуль.')] // Дозволяємо 0.01
    private string $price = '0.00';

    /**
     * Кількість одиниць на складі.
     */
    #[ORM\Column(type: Types::INTEGER)]
    #[Assert\NotNull(message: 'Кількість на складі є обов\'язковою.')]
    #[Assert\Type('integer', message: 'Кількість має бути цілим числом.')]
    #[Assert\GreaterThanOrEqual(value: 0, message: 'Кількість не може бути від\'ємною.')]
    private int $availableQuantity = 0;

    /**
     * Статус публікації (видимий на сайті чи ні).
     */
    #[ORM\Column(type: Types::BOOLEAN)]
    #[Assert\NotNull(message: 'Статус публікації є обов\'язковим.')]
    #[Assert\Type('bool', message: 'Статус публікації має бути логічним значенням (так/ні).')]
    private bool $isPublished = false;


    // --- Getters and Setters ---

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function setSlug(string $slug): self
    {
        $this->slug = $slug;
        return $this;
    }

    public function getPrice(): string
    {
        return $this->price;
    }

    public function setPrice(string $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getAvailableQuantity(): int
    {
        return $this->availableQuantity;
    }

    public function setAvailableQuantity(int $availableQuantity): self
    {
        $this->availableQuantity = $availableQuantity;
        return $this;
    }

    public function isPublished(): bool
    {
        return $this->isPublished;
    }

    public function setIsPublished(bool $isPublished): self
    {
        $this->isPublished = $isPublished;
        return $this;
    }
}