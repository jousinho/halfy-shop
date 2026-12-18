<?php

declare(strict_types=1);

namespace App\Tests\Integration\Http;

use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AdminStatsControllerTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->client->getContainer()->get('doctrine.dbal.default_connection')->beginTransaction();
    }

    protected function tearDown(): void
    {
        $this->client->getContainer()->get('doctrine.dbal.default_connection')->rollBack();
        parent::tearDown();
    }

    public function test_get_stats_page__when_not_logged_in__should_redirect_to_login(): void
    {
        $this->client->request('GET', '/admin/estadisticas');

        $this->assertResponseRedirects();
    }

    public function test_get_stats_page__when_admin_and_no_params__should_show_last_seven_days(): void
    {
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', '/admin/estadisticas');

        $this->assertResponseIsSuccessful();
        $this->assertCount(7, $crawler->filter('.stats-chart__bar'));
        $this->assertSelectorTextContains('h2', 'Visitantes por día');
    }

    public function test_get_stats_page__when_single_day_selected__should_show_24_hours(): void
    {
        $this->loginAsAdmin();
        $yesterday = (new \DateTimeImmutable('yesterday'))->format('Y-m-d');

        $crawler = $this->client->request('GET', '/admin/estadisticas', ['from' => $yesterday, 'to' => $yesterday]);

        $this->assertResponseIsSuccessful();
        $this->assertCount(24, $crawler->filter('.stats-chart__bar'));
    }

    public function test_get_stats_page__when_from_is_after_to__should_fall_back_to_last_week_with_error(): void
    {
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', '/admin/estadisticas', ['from' => '2026-12-10', 'to' => '2026-12-01']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.flash--error');
        $this->assertCount(7, $crawler->filter('.stats-chart__bar'));
    }

    public function test_get_stats_page__when_dates_are_garbage__should_fall_back_to_last_week(): void
    {
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', '/admin/estadisticas', ['from' => 'ayer', 'to' => '<script>']);

        $this->assertResponseIsSuccessful();
        $this->assertCount(7, $crawler->filter('.stats-chart__bar'));
    }

    public function test_get_stats_page__when_to_is_in_the_future__should_clamp_to_today(): void
    {
        $this->loginAsAdmin();
        $today    = new \DateTimeImmutable('today');
        $sixAgo   = $today->modify('-6 days')->format('Y-m-d');
        $nextWeek = $today->modify('+7 days')->format('Y-m-d');

        $crawler = $this->client->request('GET', '/admin/estadisticas', ['from' => $sixAgo, 'to' => $nextWeek]);

        $this->assertResponseIsSuccessful();
        $this->assertCount(7, $crawler->filter('.stats-chart__bar'));
        $this->assertSame($today->format('Y-m-d'), $crawler->filter('input[name="to"]')->attr('value'));
    }

    public function test_get_stats_page__when_range_exceeds_one_year__should_limit_it_with_warning(): void
    {
        $this->loginAsAdmin();

        $crawler = $this->client->request('GET', '/admin/estadisticas', ['from' => '1900-01-01', 'to' => '2026-12-01']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('.flash--warning');
        $this->assertCount(366, $crawler->filter('.stats-chart__bar'));
    }

    public function test_get_stats_page__when_from_is_in_the_future__should_fall_back_with_error(): void
    {
        $this->loginAsAdmin();
        $future = (new \DateTimeImmutable('+10 days'))->format('Y-m-d');

        $crawler = $this->client->request('GET', '/admin/estadisticas', ['from' => $future, 'to' => $future]);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.flash--error', 'futura');
        $this->assertCount(7, $crawler->filter('.stats-chart__bar'));
    }

    public function test_get_stats_page__with_a_selected_range__should_offer_refresh_button_keeping_the_range(): void
    {
        $this->loginAsAdmin();
        $yesterday = (new \DateTimeImmutable('yesterday'))->format('Y-m-d');

        $crawler = $this->client->request('GET', '/admin/estadisticas', ['from' => $yesterday, 'to' => $yesterday]);

        $href = $crawler->filter('.stats-refresh__button')->attr('href');
        $this->assertStringContainsString('from=' . $yesterday, $href);
        $this->assertStringContainsString('to=' . $yesterday, $href);
    }

    private function loginAsAdmin(): void
    {
        $admin = $this->client->getContainer()->get('security.user.provider.concrete.admin_provider')->loadUserByIdentifier('admin');
        $this->client->loginUser($admin);
    }
}
