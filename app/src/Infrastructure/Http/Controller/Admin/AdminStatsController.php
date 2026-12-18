<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Controller\Admin;

use App\Application\Analytics\GetStats\GetStatsQuery;
use App\Application\Analytics\GetStats\GetStatsService;
use App\Domain\Analytics\ValueObject\DateRange;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin/estadisticas')]
final class AdminStatsController extends AbstractController
{
    private const DEFAULT_DAYS = 7;
    private const MAX_DAYS     = 366;

    public function __construct(private readonly GetStatsService $getStatsService) {}

    #[Route('', name: 'admin_stats', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $today = new \DateTimeImmutable('today');
        $range = $this->resolveRange($request, $today);

        return $this->render('admin/stats/index.html.twig', [
            'stats' => $this->getStatsService->execute(GetStatsQuery::create($range)),
            'today' => $today,
        ]);
    }

    private function resolveRange(Request $request, \DateTimeImmutable $today): DateRange
    {
        $from = $this->parseDate($request->query->getString('from'));
        $to   = $this->parseDate($request->query->getString('to'));

        if ($from === null || $to === null) {
            return DateRange::lastDays(self::DEFAULT_DAYS, $today);
        }

        if ($from > $today) {
            $this->addFlash('error', 'La fecha «desde» no puede ser futura.');

            return DateRange::lastDays(self::DEFAULT_DAYS, $today);
        }

        $to = min($to, $today);

        if ($from > $to) {
            $this->addFlash('error', 'La fecha «desde» no puede ser posterior a «hasta».');

            return DateRange::lastDays(self::DEFAULT_DAYS, $today);
        }

        return $this->limitToMaxDays(DateRange::create($from, $to));
    }

    private function limitToMaxDays(DateRange $range): DateRange
    {
        if ($range->lengthInDays() <= self::MAX_DAYS) {
            return $range;
        }

        $this->addFlash('warning', sprintf('Como máximo se muestran %d días: se enseñan los últimos hasta la fecha «hasta».', self::MAX_DAYS));

        return DateRange::lastDays(self::MAX_DAYS, $range->to());
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return $date !== false && $date->format('Y-m-d') === $value ? $date : null;
    }
}
