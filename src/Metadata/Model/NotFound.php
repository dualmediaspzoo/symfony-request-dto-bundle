<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Metadata\Model;

readonly class NotFound
{
    public const string NOT_FOUND_ERROR = 'b3a8e2a4-6d2f-4b8e-9a43-0f1c5e7d2a91';

    public function __construct(
        public int $statusCode,
        public string $message
    ) {
    }
}
