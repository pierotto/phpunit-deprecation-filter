<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Generated
{
    #[ORM\Id, ORM\Column]
    #[ORM\GeneratedValue]
    public int $id;
}
