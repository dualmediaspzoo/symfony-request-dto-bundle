<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Fixture\Dto;

use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Dto\Attribute\Field;
use DualMedia\DtoRequestBundle\Dto\Attribute\FindOneBy;
use DualMedia\DtoRequestBundle\Dto\Model\Literal;
use DualMedia\DtoRequestBundle\Tests\Fixture\Entity\SimpleEntity;

class LiteralAndInputFindDto extends AbstractDto
{
    #[FindOneBy]
    #[Field('id', new Literal(1))]
    #[Field('name', 'inputName')]
    public SimpleEntity|null $entity = null;
}
