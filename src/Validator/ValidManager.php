<?php

namespace App\Validator;

use Symfony\Component\Validator\Constraint;

/**
 * Checks the manager assigned to a user (BR-66, BR-67, BR-68).
 *
 * Class-level constraint: the validator needs the whole user, not only the
 * manager, to compare them and to know whether the user is an administrator.
 * Each rule has its own message, so the administrator knows why it is refused.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class ValidManager extends Constraint
{
    public string $adminMessage = 'An administrator cannot have a manager.';
    public string $ownManagerMessage = 'A user cannot be their own manager.';
    public string $inactiveManagerMessage = 'The manager must be an active account.';
    public string $notAManagerMessage = 'The manager must have the ROLE_MANAGER role.';
    public string $loopMessage = 'This manager would create a loop in the management chain.';

    public function __construct(?array $groups = null, mixed $payload = null)
    {
        parent::__construct(null, $groups, $payload);
    }

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}