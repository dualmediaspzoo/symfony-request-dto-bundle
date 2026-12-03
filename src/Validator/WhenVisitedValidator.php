<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Validator;

use DualMedia\DtoRequestBundle\Dto\AbstractDto;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class WhenVisitedValidator extends ConstraintValidator
{
    #[\Override]
    public function validate(
        mixed $value,
        Constraint $constraint
    ): void {
        if (!$constraint instanceof WhenVisited) {
            throw new UnexpectedTypeException($constraint, WhenVisited::class);
        }

        /** @var WhenVisited $constraint */
        $context = $this->context;
        $object = $context->getObject();

        if (!$object instanceof AbstractDto) {
            throw new UnexpectedTypeException($object, AbstractDto::class);
        }

        if (null === ($propertyName = $context->getPropertyName())) {
            return;
        }

        $visited = null === $constraint->virtual
            ? $object->visited($propertyName)
            : null !== ($object->getRaw($propertyName)[$constraint->virtual] ?? null); // raw holds only sent fields

        if (!$visited) {
            return;
        }

        if (null === $constraint->statusCode) {
            $context->getValidator()->inContext($context)
                ->validate($value, $constraint->constraint);

            return;
        }

        $violations = $context->getValidator()
            ->validate($value, $constraint->constraint, $context->getGroup());

        foreach ($violations as $violation) {
            $builder = $context->buildViolation($violation->getMessageTemplate(), $violation->getParameters())
                ->atPath($violation->getPropertyPath())
                ->setInvalidValue($violation->getInvalidValue())
                ->setCode($violation->getCode())
                ->setCause(['statusCode' => $constraint->statusCode]);

            if (null !== ($plural = $violation->getPlural())) {
                $builder->setPlural($plural);
            }

            $builder->addViolation();
        }
    }
}
