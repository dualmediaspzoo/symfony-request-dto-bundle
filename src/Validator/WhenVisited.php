<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * Runs the wrapped constraints only when the property was present in the request.
 *
 * With `virtual` set (find properties), runs them only when that virtual field was present in the request.
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
class WhenVisited extends Constraint
{
    /**
     * @param list<Constraint>|Constraint $constraint
     * @param list<string>|null $groups
     */
    public function __construct(
        public readonly array|Constraint $constraint,
        array|null $groups = null,
        public readonly string|null $virtual = null
    ) {
        parent::__construct(groups: $groups);
    }
}
