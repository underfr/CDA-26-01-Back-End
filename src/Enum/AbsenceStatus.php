<?php

namespace App\Enum;

/**
 * Lifecyle of an absence request (BR-01 to BR-07)
 */
enum AbsenceStatus: string
{
    case Pending = 'PENDING';
    case Approved = 'APPROVED';
    case Rejected = 'REJECTED';
    case Cancelled = 'CANCELLED';
}
