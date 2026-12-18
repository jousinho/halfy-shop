<?php

declare(strict_types=1);

namespace App\Tests\Integration\Http;

use App\Domain\Artwork\Entity\Artwork;
use App\Domain\Artwork\Repository\ArtworkRepository;
use App\Domain\Artwork\ValueObject\ArtworkId;
use App\Domain\Artwork\ValueObject\ArtworkTitle;
use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AnalyticsEventControllerTest extends WebTestCase
{
    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private KernelBrowser $client;
    private Connection $connection;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->client->disableReboot();
        $this->connection = $this->client->getContainer()->get(Connection::class);
        $this->connection->beginTransaction();
        $this->connection->executeStatement("UPDATE settings SET value = '0' WHERE setting_key = 'maintenance_mode'");
    }

    protected function tearDown(): void
    {
        $this->connection->rollBack();
        parent::tearDown();
    }

    public function test_post_event__when_artwork_opened_from_same_origin__should_store_it_and_return_204(): void
    {
        $artworkId = $this->createArtwork();

        $this->postEvent(['type' => 'artwork_opened', 'artworkId' => $artworkId]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame(1, $this->countInteractions());
    }

    public function test_post_event__when_origin_is_another_site__should_return_403(): void
    {
        $artworkId = $this->createArtwork();

        $this->postEvent(['type' => 'artwork_opened', 'artworkId' => $artworkId], 'https://evil.example');

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(0, $this->countInteractions());
    }

    public function test_post_event__when_no_origin_and_browser_says_cross_site__should_return_403(): void
    {
        $artworkId = $this->createArtwork();

        $this->client->request('POST', '/es/e', ['type' => 'artwork_opened', 'artworkId' => $artworkId], server: [
            'HTTP_USER_AGENT'     => self::BROWSER_UA,
            'HTTP_SEC_FETCH_SITE' => 'cross-site',
        ]);

        $this->assertResponseStatusCodeSame(403);
        $this->assertSame(0, $this->countInteractions());
    }

    public function test_post_event__when_same_event_sent_twice_quickly__should_store_it_once(): void
    {
        $artworkId = $this->createArtwork();

        $this->postEvent(['type' => 'artwork_opened', 'artworkId' => $artworkId]);
        $this->postEvent(['type' => 'artwork_opened', 'artworkId' => $artworkId]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame(1, $this->countInteractions());
    }

    public function test_post_event__when_user_agent_is_bot__should_not_store_it(): void
    {
        $artworkId = $this->createArtwork();

        $this->client->request('POST', '/es/e', ['type' => 'artwork_opened', 'artworkId' => $artworkId], server: [
            'HTTP_USER_AGENT' => 'curl/8.4.0',
            'HTTP_ORIGIN'     => 'http://localhost',
        ]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame(0, $this->countInteractions());
    }

    public function test_post_event__when_type_is_unknown__should_return_400(): void
    {
        $this->postEvent(['type' => 'hack', 'artworkId' => $this->createArtwork()]);

        $this->assertResponseStatusCodeSame(400);
    }

    public function test_post_event__when_artwork_does_not_exist__should_return_400(): void
    {
        $this->postEvent(['type' => 'shop_clicked', 'artworkId' => ArtworkId::generate()->value()]);

        $this->assertResponseStatusCodeSame(400);
    }

    public function test_post_event__when_user_is_admin__should_not_store_it(): void
    {
        $admin = $this->client->getContainer()->get('security.user.provider.concrete.admin_provider')->loadUserByIdentifier('admin');
        $this->client->loginUser($admin);

        $this->postEvent(['type' => 'artwork_opened', 'artworkId' => $this->createArtwork()]);

        $this->assertResponseStatusCodeSame(204);
        $this->assertSame(0, $this->countInteractions());
    }

    /** @param array<string, string> $data */
    private function postEvent(array $data, string $origin = 'http://localhost'): void
    {
        $this->client->request('POST', '/es/e', $data, server: [
            'HTTP_USER_AGENT' => self::BROWSER_UA,
            'HTTP_ORIGIN'     => $origin,
        ]);
    }

    private function countInteractions(): int
    {
        return (int) $this->connection->fetchOne('SELECT COUNT(*) FROM artwork_interactions');
    }

    private function createArtwork(): string
    {
        $artwork = Artwork::create(
            id:            ArtworkId::generate(),
            title:         ArtworkTitle::create('Obra de prueba'),
            titleEn:       null,
            description:   null,
            descriptionEn: null,
            technique:     null,
            techniqueEn:   null,
            dimensions:    null,
            year:          null,
            price:         null,
            imageFilename: null,
            shopUrl:       null,
            isAvailable:   true,
            sortOrder:     1,
        );
        $this->client->getContainer()->get(ArtworkRepository::class)->save($artwork);

        return $artwork->id()->value();
    }
}
