<?php

declare(strict_types=1);

namespace App\Application\Analytics\RecordArtworkInteraction;

use App\Domain\Analytics\Entity\ArtworkInteraction;
use App\Domain\Analytics\Repository\ArtworkInteractionRepository;
use App\Domain\Analytics\Service\BotDetector;
use App\Domain\Analytics\ValueObject\ArtworkInteractionId;
use App\Domain\Analytics\ValueObject\InteractionType;
use App\Domain\Analytics\ValueObject\VisitorHash;
use App\Domain\Artwork\Repository\ArtworkRepository;
use App\Domain\Artwork\ValueObject\ArtworkId;

final class RecordArtworkInteractionService
{
    private const DUPLICATE_WINDOW_SECONDS = 30;

    public function __construct(
        private readonly ArtworkInteractionRepository $interactionRepository,
        private readonly ArtworkRepository $artworkRepository,
        private readonly BotDetector $botDetector,
        private readonly string $analyticsSecret,
    ) {}

    public function execute(RecordArtworkInteractionCommand $command): void
    {
        if ($this->isBot($command)) {
            return;
        }

        $type        = $this->parseType($command->type);
        $artworkId   = $this->findExistingArtworkId($command->artworkId);
        $visitorHash = $this->computeVisitorHash($command);

        if ($this->isDuplicate($command, $type, $artworkId, $visitorHash)) {
            return;
        }

        $this->interactionRepository->save($this->buildInteraction($command, $type, $artworkId, $visitorHash));
    }

    private function isBot(RecordArtworkInteractionCommand $command): bool
    {
        return $this->botDetector->isBot($command->userAgent);
    }

    private function parseType(string $type): InteractionType
    {
        return InteractionType::tryFrom($type)
            ?? throw new \InvalidArgumentException(sprintf('Unknown interaction type "%s"', $type));
    }

    private function findExistingArtworkId(string $artworkId): ArtworkId
    {
        $id = ArtworkId::create($artworkId);

        if ($this->artworkRepository->findById($id) === null) {
            throw new \InvalidArgumentException(sprintf('Artwork "%s" does not exist', $artworkId));
        }

        return $id;
    }

    private function computeVisitorHash(RecordArtworkInteractionCommand $command): VisitorHash
    {
        return VisitorHash::compute($this->analyticsSecret, $command->occurredOn, $command->ip, $command->userAgent ?? '');
    }

    private function isDuplicate(
        RecordArtworkInteractionCommand $command,
        InteractionType $type,
        ArtworkId $artworkId,
        VisitorHash $visitorHash,
    ): bool {
        $since = $command->occurredOn->modify(sprintf('-%d seconds', self::DUPLICATE_WINDOW_SECONDS));

        return $this->interactionRepository->existsSince($visitorHash, $type, $artworkId, $since);
    }

    private function buildInteraction(
        RecordArtworkInteractionCommand $command,
        InteractionType $type,
        ArtworkId $artworkId,
        VisitorHash $visitorHash,
    ): ArtworkInteraction {
        return ArtworkInteraction::create(
            ArtworkInteractionId::generate(),
            $command->occurredOn,
            $type,
            $artworkId,
            $visitorHash,
        );
    }
}
