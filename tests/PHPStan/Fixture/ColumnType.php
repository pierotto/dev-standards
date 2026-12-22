<?php

declare(strict_types=1);

namespace App\Order\Infrastructure\Orm\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

class ColumnType
{
    #[ORM\Column(type: 'string')]
    public string $literal = ''; // error

    #[ORM\Column('placed', Types::DATETIME_MUTABLE)]
    public ?\DateTimeInterface $mutable = null; // error

    #[ORM\Column]
    public ?\DateTime $inferred = null; // error

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    public ?\DateTimeImmutable $fine = null;
}
