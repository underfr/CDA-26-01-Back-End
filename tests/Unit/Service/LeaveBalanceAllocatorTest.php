<?php

namespace App\Tests\Unit\Service;

use App\Entity\AbsenceType;
use App\Entity\LeaveBalance;
use App\Entity\User;
use App\Repository\AbsenceTypeRepository;
use App\Repository\LeaveBalanceRepository;
use App\Service\LeaveBalanceAllocator;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

/**
 * Unit tests for LeaveBalanceAllocator (API-9).
 *
 * Test plan references: UT-LA-01 to UT-LA-05 (docs/test-plan.md).
 * The repositories are stubs that decide which types and balances exist;
 * the entity manager is a stub that records the balances persisted.
 */
final class LeaveBalanceAllocatorTest extends TestCase
{
    /** @var list<LeaveBalance> */
    private array $persisted = [];

    #[TestDox('UT-LA-01 An employee gets 25 days of paid leave and 10 RTT')]
    public function testEmployeeGetsAnnualEntitlements(): void
    {
        // Arrange
        $user = new User();

        // Act
        $created = $this->allocator([$this->type('PAID_LEAVE'), $this->type('RTT')])->allocate($user, 2026);

        // Assert
        self::assertSame(2, $created);
        self::assertSame(['PAID_LEAVE' => 25, 'RTT' => 10], $this->acquiredByCode());
        foreach ($this->persisted as $balance) {
            self::assertSame($user, $balance->getUser());
            self::assertSame(2026, $balance->getYear());
            self::assertSame(0, $balance->getTaken());
        }
    }

    #[TestDox('UT-LA-02 The administrator gets no balance')]
    public function testAdministratorGetsNoBalance(): void
    {
        // Act
        $created = $this->allocator([$this->type('PAID_LEAVE'), $this->type('RTT')])
            ->allocate((new User())->setRoles(['ROLE_ADMIN']), 2026);

        // Assert
        self::assertSame(0, $created);
        self::assertSame([], $this->persisted);
    }

    #[TestDox('UT-LA-03 An existing balance is kept and only the missing one is created')]
    public function testExistingBalanceIsKept(): void
    {
        // Arrange: the paid leave balance already exists, with 3 days taken
        $paidLeave = $this->type('PAID_LEAVE');
        $existing = (new LeaveBalance())->setAbsenceType($paidLeave)->setYear(2026)->setAcquired(25)->setTaken(3);

        // Act
        $created = $this->allocator([$paidLeave, $this->type('RTT')], $existing)->allocate(new User(), 2026);

        // Assert
        self::assertSame(1, $created);
        self::assertSame(['RTT' => 10], $this->acquiredByCode());
        self::assertSame(3, $existing->getTaken());
    }

    #[TestDox('UT-LA-04 Only the active types deducted from the balance are looked for')]
    public function testOnlyActiveDeductedTypesAreLookedFor(): void
    {
        // Arrange
        $typeRepository = $this->createMock(AbsenceTypeRepository::class);
        $allocator = new LeaveBalanceAllocator(
            $typeRepository,
            self::createStub(LeaveBalanceRepository::class),
            self::createStub(EntityManagerInterface::class),
        );

        // Assert (sick leave, unpaid leave and inactive types are filtered out by the query)
        $typeRepository->expects(self::once())
            ->method('findBy')
            ->with(['deductsFromBalance' => true, 'isActive' => true])
            ->willReturn([]);

        // Act
        $allocator->allocate(new User(), 2026);
    }

    #[TestDox('UT-LA-05 A deducted type with no annual entitlement gets no balance')]
    public function testTypeWithoutEntitlementGetsNoBalance(): void
    {
        // Act
        $created = $this->allocator([$this->type('PAID_LEAVE'), $this->type('OTHER_DEDUCTED')])->allocate(new User(), 2026);

        // Assert
        self::assertSame(1, $created);
        self::assertSame(['PAID_LEAVE' => 25], $this->acquiredByCode());
    }

    /**
     * @param list<AbsenceType> $types    the active deducted types returned by the repository
     * @param LeaveBalance|null $existing a balance that already exists for its type, if any
     */
    private function allocator(array $types, ?LeaveBalance $existing = null): LeaveBalanceAllocator
    {
        $typeRepository = self::createStub(AbsenceTypeRepository::class);
        $typeRepository->method('findBy')->willReturn($types);

        $balanceRepository = self::createStub(LeaveBalanceRepository::class);
        $balanceRepository->method('findOneBy')->willReturnCallback(
            static fn (array $criteria): ?LeaveBalance => $existing?->getAbsenceType() === $criteria['absenceType'] ? $existing : null,
        );

        $entityManager = self::createStub(EntityManagerInterface::class);
        $entityManager->method('persist')->willReturnCallback(function (object $entity): void {
            $this->persisted[] = $entity;
        });

        return new LeaveBalanceAllocator($typeRepository, $balanceRepository, $entityManager);
    }

    private function type(string $code): AbsenceType
    {
        return (new AbsenceType())->setCode($code)->setLabel($code)->setDeductsFromBalance(true);
    }

    /**
     * @return array<string, int> acquired days of the persisted balances, by type code
     */
    private function acquiredByCode(): array
    {
        $acquired = [];
        foreach ($this->persisted as $balance) {
            $acquired[$balance->getAbsenceType()->getCode()] = $balance->getAcquired();
        }

        return $acquired;
    }
}