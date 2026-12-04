<?php

namespace App\Enum;

/**
 * Result of a decision on an absence request (BR-36)
 */

enum DecisionOutcome: string
{
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
}
