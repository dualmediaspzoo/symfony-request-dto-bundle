<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Fixture\Dto;

use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use Symfony\Component\Validator\Constraints as Assert;

class NotFoundParentDto extends AbstractDto
{
    #[Assert\Valid]
    public NotFoundDto|null $child = null;
}
