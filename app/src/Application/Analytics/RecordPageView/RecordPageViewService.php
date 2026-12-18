<?php

declare(strict_types=1);

namespace App\Application\Analytics\RecordPageView;

use App\Application\Analytics\Shared\GeoIpLocator;
use App\Domain\Analytics\Entity\PageView;
use App\Domain\Analytics\Repository\PageViewRepository;
use App\Domain\Analytics\Service\BotDetector;
use App\Domain\Analytics\Service\DeviceDetector;
use App\Domain\Analytics\Service\TrafficSourceResolver;
use App\Domain\Analytics\ValueObject\PageViewId;
use App\Domain\Analytics\ValueObject\VisitorHash;

final class RecordPageViewService
{
    public function __construct(
        private readonly PageViewRepository $pageViewRepository,
        private readonly GeoIpLocator $geoIpLocator,
        private readonly BotDetector $botDetector,
        private readonly DeviceDetector $deviceDetector,
        private readonly TrafficSourceResolver $trafficSourceResolver,
        private readonly string $analyticsSecret,
    ) {}

    public function execute(RecordPageViewCommand $command): void
    {
        if ($this->isBot($command)) {
            return;
        }

        $visitorHash = $this->computeVisitorHash($command);
        $pageView    = $this->buildPageView($command, $visitorHash);
        $this->pageViewRepository->save($pageView);
    }

    private function isBot(RecordPageViewCommand $command): bool
    {
        return $this->botDetector->isBot($command->userAgent);
    }

    private function computeVisitorHash(RecordPageViewCommand $command): VisitorHash
    {
        return VisitorHash::compute($this->analyticsSecret, $command->occurredOn, $command->ip, $command->userAgent ?? '');
    }

    /** The hash rotates daily, so "no previous page view with this hash" means first page of today's visit. */
    private function isLanding(VisitorHash $visitorHash): bool
    {
        return !$this->pageViewRepository->existsForVisitor($visitorHash);
    }

    private function buildPageView(RecordPageViewCommand $command, VisitorHash $visitorHash): PageView
    {
        return PageView::create(
            PageViewId::generate(),
            $command->occurredOn,
            $command->path,
            $this->trafficSourceResolver->resolve($command->userAgent, $command->referer, $command->ownHost),
            $this->geoIpLocator->countryFor($command->ip),
            $this->deviceDetector->detect($command->userAgent),
            $visitorHash,
            $this->isLanding($visitorHash),
        );
    }
}
