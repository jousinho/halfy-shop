<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use App\Application\Analytics\PurgeAnalytics\PurgeAnalyticsService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:analytics:purge',
    description: 'Borra estadísticas anteriores a una fecha. Ej: --older-than="-24 months" o --older-than=2025-01-01',
)]
final class PurgeAnalyticsCommand extends Command
{
    public function __construct(private readonly PurgeAnalyticsService $purgeAnalyticsService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('older-than', null, InputOption::VALUE_REQUIRED, 'Fecha límite: se borra todo lo anterior')
            ->addOption('force', null, InputOption::VALUE_NONE, 'No pedir confirmación (necesario en tareas programadas)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io        = new SymfonyStyle($input, $output);
        $olderThan = $this->parseDate((string) $input->getOption('older-than'));

        if ($olderThan === null) {
            $io->error('Indica una fecha válida con --older-than (ej: --older-than="-24 months").');

            return Command::INVALID;
        }

        if ($this->isInTheFuture($olderThan)) {
            $io->error(sprintf('La fecha %s es futura: se borraría todo. ¿Falta el signo menos? (ej: --older-than="-24 months")', $olderThan->format('d/m/Y')));

            return Command::INVALID;
        }

        if (!$this->isConfirmed($input, $io, $olderThan)) {
            $io->warning('No se ha borrado nada. Usa --force para ejecutarlo sin confirmación.');

            return Command::FAILURE;
        }

        ['pageViews' => $pageViews, 'interactions' => $interactions] = $this->purgeAnalyticsService->execute($olderThan);

        $io->success(sprintf('Borradas %d visitas y %d interacciones anteriores al %s.', $pageViews, $interactions, $olderThan->format('d/m/Y')));

        return Command::SUCCESS;
    }

    private function parseDate(string $value): ?\DateTimeImmutable
    {
        if (trim($value) === '') {
            return null;
        }

        try {
            return (new \DateTimeImmutable($value))->setTime(0, 0);
        } catch (\Exception) {
            return null;
        }
    }

    private function isInTheFuture(\DateTimeImmutable $date): bool
    {
        return $date > new \DateTimeImmutable('today');
    }

    private function isConfirmed(InputInterface $input, SymfonyStyle $io, \DateTimeImmutable $olderThan): bool
    {
        if ($input->getOption('force')) {
            return true;
        }

        if (!$input->isInteractive()) {
            return false;
        }

        return $io->confirm(sprintf('¿Borrar las estadísticas anteriores al %s?', $olderThan->format('d/m/Y')), false);
    }
}
