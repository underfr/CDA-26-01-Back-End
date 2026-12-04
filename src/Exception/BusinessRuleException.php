<?php

namespace App\Exception;

use Symfony\Component\HttpKernel\Attribute\WithHttpStatus;

/**
 * A business rule of the leave workflow is broken (dates, overlap, status...).
 * Turned into a 422 response with the exception message, on every endpoint (BR-103).
 */
#[WithHttpStatus(422)]
class BusinessRuleException extends \DomainException
{
}
