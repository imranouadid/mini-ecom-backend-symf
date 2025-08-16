<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\PromotionCodeRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Validator\Constraints as Assert;

#[UniqueEntity(
    fields: ['code'],
    message: 'This promotion code is already exists.'
)]
#[ApiResource(
    operations: [
        new Post(
            security: "is_granted('ROLE_ADMIN')",
        ),
        new Get(
            security: "is_granted('ROLE_ADMIN')",
        ),
        new GetCollection(
            security: "is_granted('ROLE_ADMIN')",
        ),
        new Patch(
            inputFormats: ['json' => ['application/json']],
            denormalizationContext: [
                'groups' => ['promo:patch'],
            ],
            security: "is_granted('ROLE_ADMIN')"
        ),
        new Delete(
            security: "is_granted('ROLE_ADMIN')",
        ),
    ],
    normalizationContext: [
        'groups' => ['promo:read'],
    ],
    denormalizationContext: [
        'groups' => ['promo:write'],
    ]
)]
#[ORM\Entity(repositoryClass: PromotionCodeRepository::class)]
class PromotionCode
{
    public const PERCENT_PROMOTION_CODE_TYPE = 'percent';
    public const FIXED_PROMOTION_CODE_TYPE = 'fixed';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['promo:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 80)]
    #[Assert\NotNull]
    #[Assert\NotBlank]
    #[Groups(['promo:read', 'promo:write', 'order:read'])]
    private ?string $code = null;

    #[ORM\Column(length: 10)]
    #[Assert\NotNull]
    #[Assert\NotBlank]
    #[Assert\Choice(
        choices: [self::PERCENT_PROMOTION_CODE_TYPE, self::FIXED_PROMOTION_CODE_TYPE],
        message: 'The promotion code type must be either "percent" or "fixed".'
    )]
    #[Groups(['promo:read', 'promo:write', 'promo:patch', 'order:read'])]
    private ?string $type = null;

    #[ORM\Column]
    #[Groups(['promo:read', 'promo:patch'])]
    private ?bool $isActive = true;

    /**
     * @var Collection<int, Order>
     */
    #[ORM\OneToMany(targetEntity: Order::class, mappedBy: 'promotionCode')]
    private Collection $orders;

    #[ORM\Column]
    #[Assert\NotNull]
    #[Assert\NotBlank]
    #[Assert\Positive]
    #[Groups(['promo:read', 'promo:write', 'promo:patch', 'order:read'])]
    private ?float $value = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\NotNull]
    #[Assert\NotBlank]
    #[Groups(['promo:read', 'promo:write', 'promo:patch'])]
    private ?\DateTime $expiresAt = null;

    public function __construct()
    {
        $this->orders = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): ?string
    {
        return $this->code;
    }

    public function setCode(string $code): static
    {
        $this->code = $code;

        return $this;
    }

    public function getType(): ?string
    {
        return $this->type;
    }

    public function setType(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    #[Groups(['promo:read'])]
    public function isActive(): ?bool
    {
        return $this->isActive
            && (!$this->expiresAt || $this->expiresAt > new \DateTimeImmutable());
    }

    public function setIsActive(bool $isActive): static
    {
        $this->isActive = $isActive;

        return $this;
    }

    public function applyDiscount(float $amount): float
    {
        return match ($this->type) {
            self::PERCENT_PROMOTION_CODE_TYPE => max(0, $amount - ($amount * $this->value / 100)),
            self::FIXED_PROMOTION_CODE_TYPE => max(0, $amount - $this->value),
            default => $amount,
        };
    }

    /**
     * @return Collection<int, Order>
     */
    public function getOrders(): Collection
    {
        return $this->orders;
    }

    public function addOrder(Order $order): static
    {
        if (!$this->orders->contains($order)) {
            $this->orders->add($order);
            $order->setPromotionCode($this);
        }

        return $this;
    }

    public function removeOrder(Order $order): static
    {
        if ($this->orders->removeElement($order)) {
            if ($order->getPromotionCode() === $this) {
                $order->setPromotionCode(null);
            }
        }

        return $this;
    }

    public function getValue(): ?float
    {
        return $this->value;
    }

    public function setValue(float $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function getExpiresAt(): ?\DateTime
    {
        return $this->expiresAt;
    }

    /**
     * @throws \Exception
     */
    public function setExpiresAt(string|\DateTime $expiresAt): static
    {
        if (is_string($expiresAt)) {
            $expiresAt = new \DateTime($expiresAt);
        }
        $this->expiresAt = $expiresAt;

        return $this;
    }
}
