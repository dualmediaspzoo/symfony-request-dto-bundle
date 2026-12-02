<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Dto\Attribute;

use Symfony\Component\HttpFoundation\Response;

/**
 * Use with {@link FindOneBy}: non-null input that matches no entity adds a violation on the input field
 * (or the {@link WithErrorPath} path). Missing or explicitly null input leaves the property null without one.
 *
 * The bundle does not build the response; `$statusCode` reaches `InvalidEvent` listeners through
 * the violation's cause ({@see \DualMedia\DtoRequestBundle\Metadata\Model\NotFound}).
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
readonly class NotFound
{
    public function __construct(
        public int $statusCode = Response::HTTP_UNPROCESSABLE_ENTITY,
        public string $message = 'Object not found.'
    ) {
    }
}
