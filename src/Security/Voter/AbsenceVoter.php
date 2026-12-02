<?php

namespace App\Security\Voter;

use App\Entity\Absence;
use App\Entity\User;
use App\Enum\AbsenceStatus;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManagerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Who may view, cancel or decide on an absence request (BR-04, BR-05, BR-30 to BR-34, BR-51 to BR-54).
 *
 * "Manager" always means the author's direct manager, read at the time of the check (AS-09).
 * Whether the status allows the action is checked later by AbsenceStatusTransition (422).
 *
 * @extends Voter<string, Absence>
 */
final class AbsenceVoter extends Voter
{
    public const VIEW = 'ABSENCE_VIEW';
    public const CANCEL = 'ABSENCE_CANCEL';
    public const DECIDE = 'ABSENCE_DECIDE';

    public function __construct(private readonly AccessDecisionManagerInterface $accessDecisionManager)
    {
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return \in_array($attribute, [self::VIEW, self::CANCEL, self::DECIDE], true) && $subject instanceof Absence;
    }

    /**
     * @param Absence $subject
     */
    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false; // not logged in (BR-100)
        }

        $isAuthor = $subject->getEmployee() === $user;
        $isAuthorsManager = $subject->getEmployee()?->getManager() === $user;
        $isHr = $this->accessDecisionManager->decide($token, ['ROLE_HR']);

        return match ($attribute) {
            // Employee: own requests; manager: their team; HR: all. Admin: none (BR-51 to BR-54)
            self::VIEW => $isAuthor || $isAuthorsManager || $isHr,
            // The author cancels their request unless it is approved; HR cancels any request (BR-04, BR-05, FT-28)
            self::CANCEL => $isHr || ($isAuthor && AbsenceStatus::Approved !== $subject->getStatus()),
            // The author's manager or HR, never on one's own request (BR-30 to BR-34)
            self::DECIDE => !$isAuthor && ($isAuthorsManager || $isHr),
        };
    }
}
