<?php

declare(strict_types=1);

namespace App\Shop\Domain\Entity;

interface CustomerInterface
{
}

interface UnrelatedInterface
{
}

namespace App\Shop\Infrastructure\Orm\Entity;

use App\Shop\Domain\Entity\CustomerInterface;
use App\Shop\Domain\Entity\UnrelatedInterface;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Customer implements CustomerInterface
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id;

    #[ORM\ManyToOne(targetEntity: Purchase::class)]
    #[ORM\JoinColumn(nullable: false)]
    public Purchase $purchase;
}

#[ORM\Entity]
class Purchase
{
    #[ORM\Id]
    #[ORM\Column]
    public int $id;

    #[ORM\ManyToOne(targetEntity: CustomerInterface::class)]
    #[ORM\JoinColumn(nullable: false)]
    public CustomerInterface $required;

    #[ORM\ManyToOne(targetEntity: CustomerInterface::class)]
    public ?CustomerInterface $optional = null;

    /** @var Collection<int, CustomerInterface> */
    #[ORM\OneToMany(targetEntity: CustomerInterface::class, mappedBy: 'purchase')]
    public Collection $collection;

    #[ORM\ManyToOne(targetEntity: CustomerInterface::class)]
    #[ORM\JoinColumn(nullable: false)]
    public ?CustomerInterface $nullOnlyInProperty = null; // error

    #[ORM\ManyToOne(targetEntity: CustomerInterface::class)]
    public CustomerInterface $nullOnlyInDatabase; // error error

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: false)]
    public UnrelatedInterface $unrelated; // error

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: false)]
    public self $otherEntity; // error error

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: false)]
    public CustomerInterface|self $union; // error

    /** @var Collection<int, self> */
    #[ORM\OneToMany(targetEntity: CustomerInterface::class, mappedBy: 'purchase')]
    public Collection $otherCollection; // error error

    #[ORM\Column(nullable: true)]
    public string $column; // error

    #[ORM\ManyToOne(targetEntity: Customer::class)]
    #[ORM\JoinColumn(nullable: false)]
    public self $ignoredByProject;
}
