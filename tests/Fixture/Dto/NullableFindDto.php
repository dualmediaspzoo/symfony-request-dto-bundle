<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Tests\Fixture\Dto;

use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use DualMedia\DtoRequestBundle\Dto\Attribute\Field;
use DualMedia\DtoRequestBundle\Dto\Attribute\FindOneBy;
use DualMedia\DtoRequestBundle\Tests\Fixture\Entity\SimpleEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

class NullableFindDto extends AbstractDto
{
    #[FindOneBy]
    #[Field('id', 'inputId')]
    #[Assert\Callback(callback: static function (mixed $value, ExecutionContextInterface $context): void {
        $dto = $context->getObject();
        assert($dto instanceof AbstractDto);

        $raw = $dto->getAllRaw('entity');

        if (null === $value && array_any($raw, static fn (mixed $v): bool => null !== $v)) {
            $context->buildViolation('Entity not found.')
                ->addViolation();
        }
    })]
    public SimpleEntity|null $entity = null;
}
