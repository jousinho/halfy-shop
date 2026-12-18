<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Analytics;

use App\Domain\Analytics\ValueObject\VisitorHash;
use PHPUnit\Framework\TestCase;

final class VisitorHashTest extends TestCase
{
    public function test_compute_visitor_hash__when_same_visitor_same_day__should_be_equal(): void
    {
        $morning = VisitorHash::compute('secret', new \DateTimeImmutable('2026-12-18 09:00'), '1.2.3.4', 'UA');
        $evening = VisitorHash::compute('secret', new \DateTimeImmutable('2026-12-18 22:00'), '1.2.3.4', 'UA');

        $this->assertTrue($morning->equals($evening));
    }

    public function test_compute_visitor_hash__when_same_visitor_next_day__should_differ(): void
    {
        $today    = VisitorHash::compute('secret', new \DateTimeImmutable('2026-12-18'), '1.2.3.4', 'UA');
        $tomorrow = VisitorHash::compute('secret', new \DateTimeImmutable('2026-12-19'), '1.2.3.4', 'UA');

        $this->assertFalse($today->equals($tomorrow));
    }

    public function test_compute_visitor_hash__with_any_input__should_not_contain_ip(): void
    {
        $hash = VisitorHash::compute('secret', new \DateTimeImmutable('2026-12-18'), '1.2.3.4', 'UA');

        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $hash->value());
        $this->assertStringNotContainsString('1.2.3.4', $hash->value());
    }

    public function test_create_visitor_hash__when_value_is_not_sha256_hex__should_throw_exception(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        VisitorHash::create('1.2.3.4');
    }
}
