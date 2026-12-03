<?php

namespace App\Validator;

use App\Entity\User;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;
use Symfony\Component\Validator\Exception\UnexpectedValueException;

/**
 * Validates the ValidManager constraint on a User.
 *
 * Rules, checked in this order (the first broken rule stops the check):
 * - no manager: nothing to check (HR handles the requests);
 * - BR-68: an administrator has no manager;
 * - BR-67: a user is not their own manager;
 * - BR-66: the manager is active and has ROLE_MANAGER (so an administrator cannot be a manager);
 * - BR-67: the new manager does not report, directly or not, to this user (no loop).
 *
 * Only the stored roles are checked: role_hierarchy applies to security, not here.
 * Every violation is attached to the "manager" field, so the client knows which field is wrong.
 */
final class ValidManagerValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof ValidManager) {
            throw new UnexpectedTypeException($constraint, ValidManager::class);
        }

        if (!$value instanceof User) {
            throw new UnexpectedValueException($value, User::class);
        }

        $manager = $value->getManager();
        if (null === $manager) {
            return;
        }

        if (\in_array('ROLE_ADMIN', $value->getRoles(), true)) {
            $this->addViolation($constraint->adminMessage);

            return;
        }

        if ($manager === $value) {
            $this->addViolation($constraint->ownManagerMessage);

            return;
        }

        if (!$manager->isActive()) {
            $this->addViolation($constraint->inactiveManagerMessage);

            return;
        }

        if (!\in_array('ROLE_MANAGER', $manager->getRoles(), true)) {
            $this->addViolation($constraint->notAManagerMessage);

            return;
        }

        // Walk up the new manager's chain: meeting this user again means a loop.
        // $visited stops the walk if the stored data already contains a loop.
        $visited = [];
        for ($current = $manager->getManager(); null !== $current; $current = $current->getManager()) {
            if ($current === $value) {
                $this->addViolation($constraint->loopMessage);

                return;
            }

            $id = spl_object_id($current);
            if (isset($visited[$id])) {
                return;
            }
            $visited[$id] = true;
        }
    }

    private function addViolation(string $message): void
    {
        $this->context->buildViolation($message)
            ->atPath('manager')
            ->addViolation();
    }
}