<?php

declare(strict_types=1);

namespace Vendor\Blog\Model;

use Doctrine\Common\Collections\Collection;

class Comment
{
    public int $id;

    public Collection $related;
}
