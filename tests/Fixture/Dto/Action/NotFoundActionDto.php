<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Fixture\Dto\Action;

use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Dto\Attribute\Action;
use DualMedia\DtoRequestBundle\Dto\Attribute\Field;
use DualMedia\DtoRequestBundle\Dto\Attribute\FindOneBy;
use DualMedia\DtoRequestBundle\Tests\Fixture\Entity\SimpleEntity;

class NotFoundActionDto extends AbstractDto
{
    #[FindOneBy]
    #[Field('id', 'inputId')]
    #[Action(
        when: static function (mixed $value, array $raw): bool {
            return null === $value && null !== ($raw['id'] ?? null);
        },
        statusCode: 404
    )]
    public SimpleEntity|null $entity = null;
}
