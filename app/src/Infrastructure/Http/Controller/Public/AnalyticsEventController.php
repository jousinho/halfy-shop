<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Public;

use App\Application\Analytics\RecordArtworkInteraction\RecordArtworkInteractionCommand;
use App\Application\Analytics\RecordArtworkInteraction\RecordArtworkInteractionService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class AnalyticsEventController extends AbstractController
{
    public function __construct(private readonly RecordArtworkInteractionService $recordArtworkInteractionService) {}

    #[Route('/e', name: 'analytics_event', methods: ['POST'])]
    public function record(Request $request): Response
    {
        if (!$this->isSameOrigin($request)) {
            return new Response(null, Response::HTTP_FORBIDDEN);
        }

        if ($this->isGranted('ROLE_ADMIN')) {
            return new Response(null, Response::HTTP_NO_CONTENT);
        }

        try {
            $this->recordArtworkInteractionService->execute($this->buildCommand($request));
        } catch (\InvalidArgumentException) {
            return new Response(null, Response::HTTP_BAD_REQUEST);
        }

        return new Response(null, Response::HTTP_NO_CONTENT);
    }

    private function isSameOrigin(Request $request): bool
    {
        $origin = $request->headers->get('Origin');
        if ($origin === null) {
            return $request->headers->get('Sec-Fetch-Site', 'same-origin') === 'same-origin';
        }

        return parse_url($origin, PHP_URL_HOST) === $request->getHost();
    }

    private function buildCommand(Request $request): RecordArtworkInteractionCommand
    {
        return RecordArtworkInteractionCommand::create(
            $request->request->getString('type'),
            $request->request->getString('artworkId'),
            $request->getClientIp() ?? '',
            $request->headers->get('User-Agent'),
            new \DateTimeImmutable(),
        );
    }
}
