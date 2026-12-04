<?php

namespace App\Exception;

use App\Enum\AbsenceStatus;

/**
 * Thrown when an absence request is moved to a status its current status does not allow (BR-06, BR-07).
 */
class InvalidStatusTransitionException extends BusinessRuleException
{
    public function __construct(AbsenceStatus $from, AbsenceStatus $to)
    {
        parent::__construct(sprintf('An absence request cannot go from %s to %s.', $from->value, $to->value));
    }
}
