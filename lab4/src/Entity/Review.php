<?php

namespace App\Entity;

use App\Repository\ReviewRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity; // Для унікальності

/**
 * Валідація на рівні класу: Запобігає подвійним відгукам від одного студента на один гуртожиток.
 */
#[ORM\Entity(repositoryClass: ReviewRepository::class)]
#[UniqueEntity(
    fields: ['student', 'dormitory'],
    message: 'Студент може залишити лише один відгук для цього гуртожитку.'
)]
class Review
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * Посилання на студента.
     */
    #[ORM\ManyToOne(inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Відгук повинен бути пов\'язаний зі студентом.')]
    private ?Student $student = null;

    /**
     * Посилання на гуртожиток.
     */
    #[ORM\ManyToOne(inversedBy: 'reviews')]
    #[ORM\JoinColumn(nullable: false)]
    #[Assert\NotNull(message: 'Відгук повинен стосуватися конкретного гуртожитку.')]
    private ?Dormitory $dormitory = null;

    /**
     * Оцінка (зазвичай від 1 до 5).
     */
    #[ORM\Column]
    #[Assert\NotNull(message: 'Будь ласка, поставте оцінку.')]
    #[Assert\Type('integer', message: 'Оцінка має бути цілим числом.')]
    #[Assert\Range(
        min: 1,
        max: 5,
        notInRangeMessage: 'Оцінка має бути в межах від {{ min }} до {{ max }}.'
    )]
    private ?int $rating = null;

    /**
     * Текстовий коментар (необов'язковий).
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Type('string', message: 'Коментар має бути текстом.')]
    #[Assert\Length(
        min: 10,
        max: 2000,
        minMessage: 'Коментар занадто короткий (мінімум {{ limit }} символів).',
        maxMessage: 'Коментар занадто довгий (максимум {{ limit }} символів).'
    )]
    // Якщо коментар не надано (тобто null), валідація Length не спрацює завдяки nullable: true у DB
    private ?string $comment = null;

    /**
     * Дата створення.
     */
    #[ORM\Column]
    #[Assert\NotNull(message: 'Дата створення є обов\'язковою.')]
    #[Assert\Type(\DateTimeInterface::class, message: 'Поле має бути об\'єктом дати/часу.')]
    #[Assert\PastOrPresent(message: 'Дата створення не може бути у майбутньому.')]
    private ?\DateTime $createdAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    // --- Getters and Setters залишаються без змін ---

    public function getStudent(): ?Student
    {
        return $this->student;
    }

    public function setStudent(?Student $student): static
    {
        $this->student = $student;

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

    public function getRating(): ?int
    {
        return $this->rating;
    }

    public function setRating(int $rating): static
    {
        $this->rating = $rating;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;

        return $this;
    }

    public function getCreatedAt(): ?\DateTime
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTime $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }
}