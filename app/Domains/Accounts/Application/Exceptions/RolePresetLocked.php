<?php

namespace App\Domains\Accounts\Application\Exceptions;

use RuntimeException;

/**
 * The Owner preset keeps its built-in identity.
 */
class RolePresetLocked extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The Owner preset cannot be renamed or removed.');
    }
}
