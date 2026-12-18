<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\Console;

use App\Application\Analytics\PurgeAnalytics\PurgeAnalyticsService;
use App\Domain\Analytics\Repository\ArtworkInteractionRepository;
use App\Domain\Analytics\Repository\PageViewRepository;
use App\Infrastructure\Console\PurgeAnalyticsCommand;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

#[AllowMockObjectsWithoutExpectations]
final class PurgeAnalyticsCommandTest extends TestCase
{
    private PageViewRepository&MockObject $pageViews;
    private ArtworkInteractionRepository&MockObject $interactions;
    private CommandTester $tester;

    protected function setUp(): void
    {
        $this->pageViews    = $this->createMock(PageViewRepository::class);
        $this->interactions = $this->createMock(ArtworkInteractionRepository::class);
        $this->tester       = new CommandTester(
            new PurgeAnalyticsCommand(new PurgeAnalyticsService($this->pageViews, $this->interactions)),
        );
    }

    public function test_purge_command__when_older_than_is_missing__should_be_invalid_and_delete_nothing(): void
    {
        $this->pageViews->expects($this->never())->method('deleteOlderThan');

        $status = $this->tester->execute(['--force' => true]);

        $this->assertSame(Command::INVALID, $status);
    }

    public function test_purge_command__when_date_is_in_the_future__should_be_invalid_and_delete_nothing(): void
    {
        $this->pageViews->expects($this->never())->method('deleteOlderThan');

        $status = $this->tester->execute(['--older-than' => '24 months', '--force' => true]);

        $this->assertSame(Command::INVALID, $status);
        $this->assertStringContainsString('futura', $this->tester->getDisplay());
    }

    public function test_purge_command__when_non_interactive_without_force__should_fail_and_delete_nothing(): void
    {
        $this->pageViews->expects($this->never())->method('deleteOlderThan');

        $status = $this->tester->execute(['--older-than' => '-24 months'], ['interactive' => false]);

        $this->assertSame(Command::FAILURE, $status);
    }

    public function test_purge_command__with_force__should_delete_and_report_counts(): void
    {
        $this->pageViews->expects($this->once())->method('deleteOlderThan')->willReturn(120);
        $this->interactions->expects($this->once())->method('deleteOlderThan')->willReturn(30);

        $status = $this->tester->execute(['--older-than' => '-24 months', '--force' => true]);

        $this->assertSame(Command::SUCCESS, $status);
        $this->assertStringContainsString('Borradas 120 visitas y 30 interacciones', $this->tester->getDisplay());
    }

    public function test_purge_command__when_interactive_and_user_says_no__should_delete_nothing(): void
    {
        $this->pageViews->expects($this->never())->method('deleteOlderThan');
        $this->tester->setInputs(['no']);

        $status = $this->tester->execute(['--older-than' => '-24 months'], ['interactive' => true]);

        $this->assertSame(Command::FAILURE, $status);
    }
}
