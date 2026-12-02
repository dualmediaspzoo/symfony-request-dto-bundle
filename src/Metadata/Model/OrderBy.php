<?php

declare(strict_types=1);

namespace DualMedia\DtoRequestBundle\Metadata\Model;

readonly class OrderBy
{
    /**
     * @param 'ASC'|'DESC' $order value of {@link \Doctrine\Common\Collections\Order}
     */
    public function __construct(
        public string $field,
        public string $order
    ) {
    }
}
