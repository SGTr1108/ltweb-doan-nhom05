<?php

declare(strict_types=1);

namespace App\Exceptions;

use InvalidArgumentException;
use RuntimeException;

class BusinessException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $errorCode = 'BUSINESS_CONFLICT',
        public readonly int $httpStatus = 409,
        public readonly array $errors = []
    ) {
        if (!in_array(
            $httpStatus,
            [400, 403, 404, 409, 422],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid business exception status.'
            );
        }

        parent::__construct($message);
    }
}
