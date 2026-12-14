<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Fixture\Dto;

use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Dto\Attribute\Field;
use DualMedia\DtoRequestBundle\Dto\Attribute\FindBy;
use DualMedia\DtoRequestBundle\Tests\Fixture\Entity\SimpleEntity;

class FindByNameDto extends AbstractDto
{
    /**
     * @var list<SimpleEntity>
     */
    #[FindBy]
    #[Field('name', 'inputName')]
    public array $entities = [];
}
