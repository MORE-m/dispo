<?php

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

final class SpotLengthIndexConflictException extends ConflictHttpException
{
    public function __construct(string $message = 'Die Spotlängenindex-Staffel wurde zwischenzeitlich geändert. Bitte neu laden.')
    {
        parent::__construct($message);
    }
}
