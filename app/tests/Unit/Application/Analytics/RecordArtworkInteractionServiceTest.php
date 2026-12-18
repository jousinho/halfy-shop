<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Analytics;

use App\Application\Analytics\RecordArtworkInteraction\RecordArtworkInteractionCommand;
use App\Application\Analytics\RecordArtworkInteraction\RecordArtworkInteractionService;
use App\Domain\Analytics\Entity\ArtworkInteraction;
use App\Domain\Analytics\Repository\ArtworkInteractionRepository;
use App\Domain\Analytics\Service\BotDetector;
use App\Domain\Analytics\ValueObject\InteractionType;
use App\Domain\Artwork\Entity\Artwork;
use App\Domain\Artwork\Repository\ArtworkRepository;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

#[AllowMockObjectsWithoutExpectations]
final class RecordArtworkInteractionServiceTest extends TestCase
{
    private const ARTWORK_ID = '0b9a8c1e-3f5d-4b8a-9c2e-1d4f6a7b8c9d';
    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private ArtworkInteractionRepository&MockObject $interactionRepository;
    private ArtworkRepository&MockObject $artworkRepository;
    private RecordArtworkInteractionService $service;

    protected function setUp(): void
    {
        $this->interactionRepository = $this->createMock(ArtworkInteractionRepository::class);
        $this->artworkRepository     = $this->createMock(ArtworkRepository::class);
        $this->service               = new RecordArtworkInteractionService(
            $this->interactionRepository,
            $this->artworkRepository,
            new BotDetector(),
            'test-secret',
        );
    }

    public function test_record_interaction__when_artwork_exists_and_not_duplicate__should_save(): void
    {
        $this->artworkExists();
        $this->interactionRepository->method('existsSince')->willReturn(false);

        $saved = null;
        $this->interactionRepository->expects($this->once())->method('save')
            ->willReturnCallback(function (ArtworkInteraction $interaction) use (&$saved): void { $saved = $interaction; });

        $this->service->execute($this->buildCommand('shop_clicked'));

        $this->assertSame(InteractionType::ShopClicked, $saved->type());
        $this->assertSame(self::ARTWORK_ID, $saved->artworkId()->value());
    }

    public function test_record_interaction__when_same_event_within_30_seconds__should_not_save(): void
    {
        $this->artworkExists();
        $this->interactionRepository->method('existsSince')
            ->willReturnCallback(fn ($hash, $type, $id, \DateTimeImmutable $since) => $since->format('H:i:s') === '19:04:30');

        $this->interactionRepository->expects($this->never())->method('save');

        $this->service->execute($this->buildCommand('artwork_opened'));
    }

    public function test_record_interaction__when_type_is_unknown__should_throw_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->execute($this->buildCommand('page_scrolled'));
    }

    public function test_record_interaction__when_artwork_does_not_exist__should_throw_exception(): void
    {
        $this->artworkRepository->method('findById')->willReturn(null);

        $this->expectException(\InvalidArgumentException::class);

        $this->service->execute($this->buildCommand('artwork_opened'));
    }

    public function test_record_interaction__when_artwork_id_is_not_uuid__should_throw_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $this->service->execute(RecordArtworkInteractionCommand::create('artwork_opened', "1' OR 1=1", '81.0.0.1', self::BROWSER_UA, new \DateTimeImmutable()));
    }

    public function test_record_interaction__when_user_agent_is_bot__should_not_save(): void
    {
        $this->artworkExists();
        $this->interactionRepository->expects($this->never())->method('save');

        $this->service->execute(RecordArtworkInteractionCommand::create(
            'artwork_opened', self::ARTWORK_ID, '81.0.0.1', 'curl/8.4.0', new \DateTimeImmutable(),
        ));
    }

    public function test_record_interaction__when_bot_sends_unknown_artwork__should_ignore_without_querying(): void
    {
        $this->artworkRepository->expects($this->never())->method('findById');
        $this->interactionRepository->expects($this->never())->method('save');

        $this->service->execute(RecordArtworkInteractionCommand::create(
            'artwork_opened', 'not-a-uuid', '81.0.0.1', 'curl/8.4.0', new \DateTimeImmutable(),
        ));
    }

    private function artworkExists(): void
    {
        $this->artworkRepository->method('findById')->willReturn($this->createStub(Artwork::class));
    }

    private function buildCommand(string $type): RecordArtworkInteractionCommand
    {
        return RecordArtworkInteractionCommand::create(
            $type,
            self::ARTWORK_ID,
            '81.0.0.1',
            self::BROWSER_UA,
            new \DateTimeImmutable('2026-12-18 19:05:00'),
        );
    }
}
