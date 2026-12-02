<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Fixture\Dto;

use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Dto\Attribute\Field;
use DualMedia\DtoRequestBundle\Dto\Attribute\FindOneBy;
use DualMedia\DtoRequestBundle\Dto\Attribute\NotFound;
use DualMedia\DtoRequestBundle\Dto\Attribute\WithErrorPath;
use DualMedia\DtoRequestBundle\Tests\Fixture\Entity\SimpleEntity;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\TypeInfo\Type\BuiltinType;
use Symfony\Component\TypeInfo\TypeIdentifier;
use Symfony\Component\Validator\Constraints as Assert;

class NotFoundDto extends AbstractDto
{
    #[FindOneBy]
    #[Field('id', 'entityId', new BuiltinType(TypeIdentifier::INT))]
    #[NotFound]
    public SimpleEntity|null $entity = null;

    #[FindOneBy]
    #[Field('id', 'customId', new BuiltinType(TypeIdentifier::INT))]
    #[NotFound(Response::HTTP_NOT_FOUND, 'Custom not found.')]
    public SimpleEntity|null $custom = null;

    #[FindOneBy]
    #[WithErrorPath('customError')]
    #[Field('id', 'otherId', new BuiltinType(TypeIdentifier::INT))]
    #[NotFound]
    public SimpleEntity|null $other = null;

    #[Assert\Positive]
    public int|null $count = null;
}
