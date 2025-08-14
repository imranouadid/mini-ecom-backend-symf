<?php

namespace App\Entity;

use ApiPlatform\Metadata\ApiResource;
use ApiPlatform\Metadata\Delete;
use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\GetCollection;
use ApiPlatform\Metadata\Patch;
use ApiPlatform\Metadata\Post;
use App\Repository\OrderRepository;
use App\Trait\DateTimeTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;
use Symfony\Component\Uid\Uuid;
use Symfony\Component\Validator\Constraints as Assert;
use App\Validator\Constraints as AppAssert;




#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: '`order`')]
#[ORM\HasLifecycleCallbacks]
#[ApiResource(
    operations: [
        new Post(),
        new Patch(
            inputFormats: ['json' => ['application/json']],
            denormalizationContext: [
                'groups' => ['order:patch']
            ],
            security: "is_granted('ROLE_ADMIN')",
        ),
        new Delete(security: "is_granted('ROLE_ADMIN')"),
        new Get(),
        new GetCollection(),
    ],
    normalizationContext: [
        'groups' => ['order:read']
    ],
    denormalizationContext: [
        'groups' => ['order:write']
    ],
    security: "is_granted('ROLE_USER')"
)]
class Order
{
    use DateTimeTrait;

    const PENDING_STATUS = 'pending';
    const PROCESSED_STATUS = 'processed';
    const DELIVERED_STATUS = 'delivered';

    // Allowed transitions: pending → processed → delivered
    const ALLOWED_TRANSITIONS = [
        self::PENDING_STATUS => [self::PROCESSED_STATUS],
        self::PROCESSED_STATUS => [self::DELIVERED_STATUS],
        self::DELIVERED_STATUS => []
    ];


    #[ORM\Id]
    #[ORM\Column(type: 'uuid', unique: true)]
    #[Groups(['order:read'])]
    private ?Uuid $id = null;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['order:read', 'order:write'])]
    private ?User $customer = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 13, scale: 2)]
    #[Groups(['order:read'])]
    private ?string $totalPrice = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotNull]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: [self::PENDING_STATUS, self::PROCESSED_STATUS, self::DELIVERED_STATUS])]
    #[Groups(['order:read', 'order:patch'])]
    private ?string $status = null;

    /**
     * @var Collection<int, OrderDetail>
     */
    #[ORM\OneToMany(
        targetEntity: OrderDetail::class,
        mappedBy: 'customerOrder',
        cascade: ['persist'],
        orphanRemoval: true,
    )]
    #[Groups(['order:read', 'order:write'])]
    private Collection $orderDetails;

    public function __construct()
    {
        $this->id = Uuid::v4();
        $this->orderDetails = new ArrayCollection();
        $this->status = self::PENDING_STATUS;
    }

    public function getId(): ?Uuid
    {
        return $this->id;
    }

    public function getCustomer(): ?User
    {
        return $this->customer;
    }

    public function setCustomer(?User $customer): static
    {
        $this->customer = $customer;

        return $this;
    }

    public function getTotalPrice(): ?string
    {
        return $this->totalPrice;
    }

    public function setTotalPrice(string $totalPrice): static
    {
        $this->totalPrice = $totalPrice;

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

    /**
     * @return Collection<int, OrderDetail>
     */
    public function getOrderDetails(): Collection
    {
        return $this->orderDetails;
    }

    public function addOrderDetail(OrderDetail $orderDetail): static
    {
        if (!$this->orderDetails->contains($orderDetail)) {
            $this->orderDetails->add($orderDetail);
            $orderDetail->setCustomerOrder($this);
        }

        return $this;
    }

    public function removeOrderDetail(OrderDetail $orderDetail): static
    {
        if ($this->orderDetails->removeElement($orderDetail)) {
            if ($orderDetail->getCustomerOrder() === $this) {
                $orderDetail->setCustomerOrder(null);
            }
        }

        return $this;
    }

}
