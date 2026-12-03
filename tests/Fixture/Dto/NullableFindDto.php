<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Fixture\Dto;

use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Dto\Attribute\Field;
use DualMedia\DtoRequestBundle\Dto\Attribute\FindOneBy;
use DualMedia\DtoRequestBundle\Tests\Fixture\Entity\SimpleEntity;
use DualMedia\DtoRequestBundle\Validator\WhenVisited;
use Symfony\Component\Validator\Constraints as Assert;

class NullableFindDto extends AbstractDto
{
    #[FindOneBy]
    #[Field('id', 'inputId')]
    #[WhenVisited(new Assert\NotNull(), virtual: 'id', statusCode: 404)]
    public SimpleEntity|null $entity = null;
}
