<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Resolve\Model;

use DualMedia\DtoRequestBundle\Metadata\Model\NotFound;

readonly class PendingNotFound
{
    /**
     * @param string $path violation path (input field or #[WithErrorPath])
     * @param array<string, true> $inputTargets criteria keys that come from the request
     */
    public function __construct(
        public NotFound $meta,
        public string $path,
        public array $inputTargets
    ) {
    }
}
