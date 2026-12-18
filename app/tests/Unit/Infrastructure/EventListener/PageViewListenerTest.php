<?php

declare(strict_types=1);

namespace App\Tests\Unit\Infrastructure\EventListener;

use App\Application\Analytics\RecordPageView\RecordPageViewService;
use App\Application\Analytics\Shared\GeoIpLocator;
use App\Domain\Analytics\Entity\PageView;
use App\Domain\Analytics\Repository\PageViewRepository;
use App\Domain\Analytics\Service\BotDetector;
use App\Domain\Analytics\Service\DeviceDetector;
use App\Domain\Analytics\Service\TrafficSourceResolver;
use App\Infrastructure\Http\EventListener\PageViewListener;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

#[AllowMockObjectsWithoutExpectations]
final class PageViewListenerTest extends TestCase
{
    private const BROWSER_UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    private PageViewRepository&MockObject $repository;
    private AuthorizationCheckerInterface&MockObject $authorizationChecker;

    protected function setUp(): void
    {
        $this->repository           = $this->createMock(PageViewRepository::class);
        $this->authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
    }

    public function test_page_view_listener__when_public_html_page_is_served__should_record_it_on_terminate(): void
    {
        $this->repository->expects($this->once())->method('save')
            ->with($this->callback(fn (PageView $pageView) => $pageView->path() === '/es/'));

        $this->simulateRequest($this->buildRequest('/es/'), $this->htmlResponse());
    }

    public function test_page_view_listener__when_response_is_sent__should_not_record_before_terminate(): void
    {
        $this->repository->expects($this->never())->method('save');

        $listener = $this->buildListener();
        $listener->onResponse($this->responseEvent($this->buildRequest('/es/'), $this->htmlResponse()));
    }

    public function test_page_view_listener__when_path_is_admin__should_not_record(): void
    {
        $this->repository->expects($this->never())->method('save');

        $this->simulateRequest($this->buildRequest('/admin/artworks'), $this->htmlResponse());
    }

    public function test_page_view_listener__when_user_is_admin__should_not_record(): void
    {
        $this->authorizationChecker->method('isGranted')->with('ROLE_ADMIN')->willReturn(true);
        $this->repository->expects($this->never())->method('save');

        $this->simulateRequest($this->buildRequest('/es/'), $this->htmlResponse());
    }

    public function test_page_view_listener__when_response_is_not_200__should_not_record(): void
    {
        $this->repository->expects($this->never())->method('save');

        $this->simulateRequest($this->buildRequest('/es/no-existe'), new Response('', 404, ['Content-Type' => 'text/html']));
    }

    public function test_page_view_listener__when_response_is_not_html__should_not_record(): void
    {
        $this->repository->expects($this->never())->method('save');

        $this->simulateRequest($this->buildRequest('/es/feed'), new Response('{}', 200, ['Content-Type' => 'application/json']));
    }

    public function test_page_view_listener__when_method_is_post__should_not_record(): void
    {
        $this->repository->expects($this->never())->method('save');

        $this->simulateRequest($this->buildRequest('/es/contacto', 'POST'), $this->htmlResponse());
    }

    public function test_page_view_listener__when_request_is_prefetch__should_not_record(): void
    {
        $request = $this->buildRequest('/es/');
        $request->headers->set('Sec-Purpose', 'prefetch;prerender');
        $this->repository->expects($this->never())->method('save');

        $this->simulateRequest($request, $this->htmlResponse());
    }

    public function test_page_view_listener__when_recording_fails__should_swallow_the_error(): void
    {
        $this->repository->method('save')->willThrowException(new \RuntimeException('DB down'));

        $this->simulateRequest($this->buildRequest('/es/'), $this->htmlResponse());

        $this->addToAssertionCount(1);
    }

    private function simulateRequest(Request $request, Response $response): void
    {
        $listener = $this->buildListener();
        $listener->onResponse($this->responseEvent($request, $response));
        $listener->onTerminate(new TerminateEvent($this->createStub(HttpKernelInterface::class), $request, $response));
    }

    private function buildListener(): PageViewListener
    {
        $service = new RecordPageViewService(
            $this->repository,
            $this->createStub(GeoIpLocator::class),
            new BotDetector(),
            new DeviceDetector(),
            new TrafficSourceResolver(),
            'test-secret',
        );

        return new PageViewListener($service, $this->authorizationChecker, new NullLogger());
    }

    private function responseEvent(Request $request, Response $response): ResponseEvent
    {
        return new ResponseEvent($this->createStub(HttpKernelInterface::class), $request, HttpKernelInterface::MAIN_REQUEST, $response);
    }

    private function buildRequest(string $path, string $method = 'GET'): Request
    {
        return Request::create($path, $method, server: ['HTTP_USER_AGENT' => self::BROWSER_UA, 'REMOTE_ADDR' => '81.0.0.1']);
    }

    private function htmlResponse(): Response
    {
        return new Response('<html></html>', 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }
}
