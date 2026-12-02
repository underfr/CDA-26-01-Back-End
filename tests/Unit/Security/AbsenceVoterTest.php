<?php

namespace App\Tests\Unit\Security;

use App\Entity\Absence;
use App\Entity\User;
use App\Enum\AbsenceStatus;
use App\Security\Voter\AbsenceVoter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\NullToken;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\AccessDecisionManager;
use Symfony\Component\Security\Core\Authorization\Voter\RoleVoter;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/**
 * Unit tests for AbsenceVoter (test plan references: UT-VO-xx).
 * Team of the test plan: M1 manages E1 and E2, M2 manages M1, HR1 and HR2 are HR, ADM is admin.
 */
final class AbsenceVoterTest extends TestCase
{
    private const GRANTED = VoterInterface::ACCESS_GRANTED;
    private const DENIED = VoterInterface::ACCESS_DENIED;

    /** @var array<string, User> */
    private array $users;
    private AbsenceVoter $voter;

    protected function setUp(): void
    {
        $user = fn (string $email, array $roles = [], ?User $manager = null) => (new User())->setEmail($email)->setRoles($roles)->setManager($manager);

        $m2 = $user('m2@example.com', ['ROLE_MANAGER']);
        $m1 = $user('m1@example.com', ['ROLE_MANAGER'], $m2);
        $this->users = [
            'M2' => $m2,
            'M1' => $m1,
            'E1' => $user('e1@example.com', [], $m1),
            'E2' => $user('e2@example.com', [], $m1),
            'HR1' => $user('hr1@example.com', ['ROLE_HR']),
            'HR2' => $user('hr2@example.com', ['ROLE_HR']),
            'ADM' => $user('adm@example.com', ['ROLE_ADMIN']),
        ];

        // Real decision manager: the voter asks it whether the user has ROLE_HR
        $this->voter = new AbsenceVoter(new AccessDecisionManager([new RoleVoter()]));
    }

    /**
     * @return iterable<string, array{string, string, string, AbsenceStatus, int}>
     */
    public static function voteProvider(): iterable
    {
        // [user, attribute, author of the request, status of the request, expected vote]
        yield 'UT-VO-01 VIEW: E1 views their own request' => ['E1', AbsenceVoter::VIEW, 'E1', AbsenceStatus::Pending, self::GRANTED];
        yield "UT-VO-02 VIEW: E2 views a colleague's request" => ['E2', AbsenceVoter::VIEW, 'E1', AbsenceStatus::Pending, self::DENIED];
        yield "UT-VO-03 VIEW: M1 views a team member's request" => ['M1', AbsenceVoter::VIEW, 'E1', AbsenceStatus::Pending, self::GRANTED];
        yield 'UT-VO-04 VIEW: M2 views a request outside their team' => ['M2', AbsenceVoter::VIEW, 'E1', AbsenceStatus::Pending, self::DENIED];
        yield 'UT-VO-05 VIEW: HR views any request' => ['HR1', AbsenceVoter::VIEW, 'E1', AbsenceStatus::Pending, self::GRANTED];
        yield 'UT-VO-06 VIEW: the admin views no request' => ['ADM', AbsenceVoter::VIEW, 'E1', AbsenceStatus::Pending, self::DENIED];
        yield 'UT-VO-08 CANCEL: the author cancels their pending request' => ['E1', AbsenceVoter::CANCEL, 'E1', AbsenceStatus::Pending, self::GRANTED];
        yield 'UT-VO-09 CANCEL: the author cancels their approved request' => ['E1', AbsenceVoter::CANCEL, 'E1', AbsenceStatus::Approved, self::DENIED];
        yield 'UT-VO-10 CANCEL: HR cancels an approved request' => ['HR1', AbsenceVoter::CANCEL, 'E1', AbsenceStatus::Approved, self::GRANTED];
        yield "UT-VO-11 CANCEL: M1 cancels a team member's request" => ['M1', AbsenceVoter::CANCEL, 'E1', AbsenceStatus::Pending, self::DENIED];
        yield "UT-VO-12 DECIDE: the author's manager" => ['M1', AbsenceVoter::DECIDE, 'E1', AbsenceStatus::Pending, self::GRANTED];
        yield 'UT-VO-13 DECIDE: a manager outside the team' => ['M2', AbsenceVoter::DECIDE, 'E1', AbsenceStatus::Pending, self::DENIED];
        yield 'UT-VO-14 DECIDE: a manager on their own request' => ['M1', AbsenceVoter::DECIDE, 'M1', AbsenceStatus::Pending, self::DENIED];
        yield "UT-VO-15 DECIDE: a manager's manager" => ['M2', AbsenceVoter::DECIDE, 'M1', AbsenceStatus::Pending, self::GRANTED];
        yield 'UT-VO-16 DECIDE: HR' => ['HR1', AbsenceVoter::DECIDE, 'E1', AbsenceStatus::Pending, self::GRANTED];
        yield 'UT-VO-17 DECIDE: HR on their own request' => ['HR1', AbsenceVoter::DECIDE, 'HR1', AbsenceStatus::Pending, self::DENIED];
        yield "UT-VO-17 DECIDE: another HR on an HR's request" => ['HR2', AbsenceVoter::DECIDE, 'HR1', AbsenceStatus::Pending, self::GRANTED];
        yield 'UT-VO-19 DECIDE: an employee' => ['E2', AbsenceVoter::DECIDE, 'E1', AbsenceStatus::Pending, self::DENIED];
        yield 'UT-VO-20 An unsupported attribute: the voter abstains' => ['E1', 'ABSENCE_FOO', 'E1', AbsenceStatus::Pending, VoterInterface::ACCESS_ABSTAIN];
    }

    #[DataProvider('voteProvider')]
    #[TestDox('$_dataName')]
    public function testVote(string $user, string $attribute, string $author, AbsenceStatus $status, int $expected): void
    {
        // Arrange
        $absence = $this->requestOf($this->users[$author], $status);

        // Act
        $vote = $this->voter->vote($this->tokenOf($this->users[$user]), $absence, [$attribute]);

        // Assert
        self::assertSame($expected, $vote);
    }

    #[TestDox('UT-VO-07 VIEW: an anonymous user is denied')]
    public function testAnonymousUserIsDenied(): void
    {
        $vote = $this->voter->vote(new NullToken(), $this->requestOf($this->users['E1']), [AbsenceVoter::VIEW]);

        self::assertSame(self::DENIED, $vote);
    }

    #[TestDox('UT-VO-18 DECIDE: HR decides on the request of an employee without a manager')]
    public function testHrDecidesForEmployeeWithoutManager(): void
    {
        // Arrange
        $employeeWithoutManager = (new User())->setEmail('e9@example.com');

        // Act
        $vote = $this->voter->vote($this->tokenOf($this->users['HR1']), $this->requestOf($employeeWithoutManager), [AbsenceVoter::DECIDE]);

        // Assert
        self::assertSame(self::GRANTED, $vote);
    }

    #[TestDox('UT-VO-21 DECIDE: the manager is read at decision time')]
    public function testManagerIsReadAtDecisionTime(): void
    {
        // Arrange: the request is submitted while M1 is E1's manager, then E1 moves to M2's team
        $absence = $this->requestOf($this->users['E1']);
        $this->users['E1']->setManager($this->users['M2']);

        // Act
        $voteOfM1 = $this->voter->vote($this->tokenOf($this->users['M1']), $absence, [AbsenceVoter::DECIDE]);
        $voteOfM2 = $this->voter->vote($this->tokenOf($this->users['M2']), $absence, [AbsenceVoter::DECIDE]);

        // Assert
        self::assertSame(self::DENIED, $voteOfM1);
        self::assertSame(self::GRANTED, $voteOfM2);
    }

    private function tokenOf(User $user): UsernamePasswordToken
    {
        return new UsernamePasswordToken($user, 'api', $user->getRoles());
    }

    private function requestOf(User $author, AbsenceStatus $status = AbsenceStatus::Pending): Absence
    {
        $absence = (new Absence())->setEmployee($author);

        if (AbsenceStatus::Pending !== $status) {
            $absence->setStatus($status, new \DateTimeImmutable('2026-12-01'));
        }

        return $absence;
    }
}
