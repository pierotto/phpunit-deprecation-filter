<?php

declare(strict_types=1);

namespace Acme\Shared\Entity;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Article
{
    #[ORM\Id, ORM\Column]
    public int $id;

    #[ORM\ManyToMany(targetEntity: self::class)]
    #[ORM\JoinColumn(nullable: false)]
    public Collection $related;
}
