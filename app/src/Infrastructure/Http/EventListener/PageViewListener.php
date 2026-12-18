<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\EventListener;

use App\Application\Analytics\RecordPageView\RecordPageViewCommand;
use App\Application\Analytics\RecordPageView\RecordPageViewService;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * Decides on kernel.response (security context still available) and stores on kernel.terminate,
 * after the response has been sent, so recording never slows down or breaks the page.
 */
final class PageViewListener
{
    private const EXCLUDED_PATH_PREFIXES = ['/admin', '/_'];

    private ?RecordPageViewCommand $pending = null;

    public function __construct(
        private readonly RecordPageViewService $recordPageViewService,
        private readonly AuthorizationCheckerInterface $authorizationChecker,
        private readonly LoggerInterface $logger,
    ) {}

    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -100)]
    public function onResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();
        if (!$this->isTrackable($request, $event->getResponse())) {
            return;
        }

        $this->pending = $this->buildCommand($request);
    }

    #[AsEventListener(event: KernelEvents::TERMINATE)]
    public function onTerminate(TerminateEvent $event): void
    {
        if ($this->pending === null) {
            return;
        }

        $command       = $this->pending;
        $this->pending = null;

        try {
            $this->recordPageViewService->execute($command);
        } catch (\Throwable $e) {
            $this->logger->error('Could not record page view', ['path' => $command->path, 'error' => $e->getMessage()]);
        }
    }

    private function isTrackable(Request $request, Response $response): bool
    {
        return $request->isMethod('GET')
            && $response->getStatusCode() === Response::HTTP_OK
            && str_starts_with((string) $response->headers->get('Content-Type', ''), 'text/html')
            && !$this->isExcludedPath($request->getPathInfo())
            && !$this->isPrefetch($request)
            && !$this->authorizationChecker->isGranted('ROLE_ADMIN');
    }

    private function isExcludedPath(string $path): bool
    {
        foreach (self::EXCLUDED_PATH_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        return false;
    }

    private function isPrefetch(Request $request): bool
    {
        $purpose = strtolower((string) ($request->headers->get('Sec-Purpose') ?? $request->headers->get('Purpose') ?? ''));

        return str_contains($purpose, 'prefetch') || str_contains($purpose, 'prerender');
    }

    private function buildCommand(Request $request): RecordPageViewCommand
    {
        return RecordPageViewCommand::create(
            $request->getPathInfo(),
            $request->getClientIp() ?? '',
            $request->headers->get('User-Agent'),
            $request->headers->get('Referer'),
            $request->getHost(),
            new \DateTimeImmutable(),
        );
    }
}
