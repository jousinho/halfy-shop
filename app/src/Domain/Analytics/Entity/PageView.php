<?php

declare(strict_types=1);

namespace App\Domain\Analytics\Entity;

use App\Domain\Analytics\ValueObject\DeviceType;
use App\Domain\Analytics\ValueObject\PageViewId;
use App\Domain\Analytics\ValueObject\TrafficOrigin;
use App\Domain\Analytics\ValueObject\TrafficSource;
use App\Domain\Analytics\ValueObject\VisitorHash;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'page_views')]
#[ORM\Index(name: 'idx_page_views_occurred_on', columns: ['occurred_on'])]
#[ORM\Index(name: 'idx_page_views_visitor', columns: ['visitor_hash', 'occurred_on'])]
class PageView
{
    private const MAX_PATH_LENGTH = 500;
    private const MAX_HOST_LENGTH = 255;

    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36)]
    private string $id;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $occurredOn;

    #[ORM\Column(type: 'string', length: 500)]
    private string $path;

    #[ORM\Column(type: 'string', length: 20, enumType: TrafficSource::class)]
    private TrafficSource $source;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $referrerHost;

    #[ORM\Column(type: 'string', length: 2, nullable: true)]
    private ?string $countryCode;

    #[ORM\Column(type: 'string', length: 10, enumType: DeviceType::class)]
    private DeviceType $device;

    #[ORM\Column(type: 'string', length: 64)]
    private string $visitorHash;

    /** First page view of the visitor that day: carries the origin, country and device of the visit. */
    #[ORM\Column(type: 'boolean')]
    private bool $isLanding;

    private function __construct(
        PageViewId $id,
        \DateTimeImmutable $occurredOn,
        string $path,
        TrafficOrigin $origin,
        ?string $countryCode,
        DeviceType $device,
        VisitorHash $visitorHash,
        bool $isLanding,
    ) {
        $this->id           = $id->value();
        $this->occurredOn   = $occurredOn;
        $this->path         = mb_substr($path, 0, self::MAX_PATH_LENGTH);
        $this->source       = $origin->source();
        $this->referrerHost = $origin->referrerHost() !== null ? mb_substr($origin->referrerHost(), 0, self::MAX_HOST_LENGTH) : null;
        $this->countryCode  = self::normalizeCountryCode($countryCode);
        $this->device       = $device;
        $this->visitorHash  = $visitorHash->value();
        $this->isLanding    = $isLanding;
    }

    public static function create(
        PageViewId $id,
        \DateTimeImmutable $occurredOn,
        string $path,
        TrafficOrigin $origin,
        ?string $countryCode,
        DeviceType $device,
        VisitorHash $visitorHash,
        bool $isLanding,
    ): self {
        return new self($id, $occurredOn, $path, $origin, $countryCode, $device, $visitorHash, $isLanding);
    }

    private static function normalizeCountryCode(?string $countryCode): ?string
    {
        if ($countryCode === null) {
            return null;
        }

        $code = strtoupper(trim($countryCode));

        return preg_match('/^[A-Z]{2}$/', $code) === 1 ? $code : null;
    }

    public function id(): PageViewId
    {
        return PageViewId::create($this->id);
    }

    public function occurredOn(): \DateTimeImmutable
    {
        return $this->occurredOn;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function source(): TrafficSource
    {
        return $this->source;
    }

    public function referrerHost(): ?string
    {
        return $this->referrerHost;
    }

    public function countryCode(): ?string
    {
        return $this->countryCode;
    }

    public function device(): DeviceType
    {
        return $this->device;
    }

    public function visitorHash(): VisitorHash
    {
        return VisitorHash::create($this->visitorHash);
    }

    public function isLanding(): bool
    {
        return $this->isLanding;
    }
}
