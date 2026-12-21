<?php

declare(strict_types=1);

namespace Vendor\Blog\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Generated
{
    #[ORM\Id, ORM\Column]
    #[ORM\GeneratedValue]
    public int $id;
}
