<?php

namespace App\Exception;

use App\Enum\AbsenceStatus;
use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

/**
 * A decision is requested on an absence request that is no longer PENDING (BR-35).
 * The API answers 409 Conflict (BR-104).
 */
#[WithHttpStatus(409)]
class AbsenceAlreadyProcessedException extends BusinessRuleException
{
    public function __construct(AbsenceStatus $status)
    {
        parent::__construct(sprintf('This request has already been processed (status: %s).', $status->value));
    }
}
