<?php

namespace App\Dto;

use App\Enum\DecisionOutcome;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use ApiPlatform\Metadata\ApiProperty;

/**
 * Body of POST /api/absences/{id}/decision.
 */
final class DecisionInput
{
    public function __construct(
        #[Groups(['decision:write'])]
        #[Assert\NotNull]
        public readonly ?DecisionOutcome $outcome = null,

        /** Required when rejecting (BR-37, checked by DecisionService). */
        #[Groups(['decision:write'])]
        #[Assert\Length(max: 255)]
        #[ApiProperty(example: 'Busy period, please pick other dates.')]
        public readonly ?string $comment = null,
    ) {
    }
}
