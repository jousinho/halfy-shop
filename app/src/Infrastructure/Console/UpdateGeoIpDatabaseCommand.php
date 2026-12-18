<?php

declare(strict_types=1);

namespace App\Infrastructure\Console;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'app:analytics:update-geoip', description: 'Descarga la base de datos GeoLite2 Country de MaxMind')]
final class UpdateGeoIpDatabaseCommand extends Command
{
    private const DOWNLOAD_URL = 'https://download.maxmind.com/geoip/databases/GeoLite2-Country/download?suffix=tar.gz';

    public function __construct(
        private readonly string $geoIpDatabasePath,
        #[Autowire('%env(default::MAXMIND_ACCOUNT_ID)%')]
        private readonly ?string $maxmindAccountId,
        #[Autowire('%env(default::MAXMIND_LICENSE_KEY)%')]
        private readonly ?string $maxmindLicenseKey,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if (empty($this->maxmindAccountId) || empty($this->maxmindLicenseKey)) {
            $io->error('Faltan MAXMIND_ACCOUNT_ID y/o MAXMIND_LICENSE_KEY en el entorno.');

            return Command::FAILURE;
        }

        $workDir = sys_get_temp_dir() . '/geoip_' . bin2hex(random_bytes(6));

        try {
            $this->createDirectory($workDir, 0700);
            $archive = $this->download($workDir);
            $mmdb    = $this->extractDatabase($archive, $workDir);
            $this->install($mmdb);
        } catch (\RuntimeException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        } finally {
            $this->removeDirectory($workDir);
        }

        $io->success(sprintf('Base de datos GeoIP actualizada en %s', $this->geoIpDatabasePath));

        return Command::SUCCESS;
    }

    private function download(string $workDir): string
    {
        $target = $workDir . '/GeoLite2-Country.tar.gz';
        $file   = @fopen($target, 'wb');
        if ($file === false) {
            throw new \RuntimeException(sprintf('No se pudo crear el fichero temporal %s', $target));
        }

        $curl = curl_init(self::DOWNLOAD_URL);
        curl_setopt_array($curl, [
            CURLOPT_FILE           => $file,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERPWD        => $this->maxmindAccountId . ':' . $this->maxmindLicenseKey,
            CURLOPT_FAILONERROR    => true,
            CURLOPT_TIMEOUT        => 120,
        ]);
        $ok     = curl_exec($curl);
        $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        $error  = curl_error($curl);
        fclose($file);

        if ($ok === false) {
            throw new \RuntimeException(sprintf('Error descargando GeoLite2 (HTTP %d): %s', $status, $error));
        }

        return $target;
    }

    private function extractDatabase(string $archive, string $workDir): string
    {
        try {
            (new \PharData($archive))->extractTo($workDir, null, true);
        } catch (\Throwable $e) {
            throw new \RuntimeException('No se pudo descomprimir el fichero descargado: ' . $e->getMessage());
        }

        $matches = glob($workDir . '/GeoLite2-Country_*/GeoLite2-Country.mmdb') ?: [];
        if ($matches === []) {
            throw new \RuntimeException('El fichero descargado no contiene GeoLite2-Country.mmdb');
        }

        return $matches[0];
    }

    private function install(string $mmdb): void
    {
        $this->createDirectory(dirname($this->geoIpDatabasePath), 0755);

        $tmpTarget = $this->geoIpDatabasePath . '.tmp';
        if (!@copy($mmdb, $tmpTarget) || !@rename($tmpTarget, $this->geoIpDatabasePath)) {
            @unlink($tmpTarget);

            throw new \RuntimeException(sprintf('No se pudo escribir %s', $this->geoIpDatabasePath));
        }
    }

    private function createDirectory(string $dir, int $permissions): void
    {
        if (!is_dir($dir) && !@mkdir($dir, $permissions, true) && !is_dir($dir)) {
            throw new \RuntimeException(sprintf('No se pudo crear el directorio %s', $dir));
        }
    }

    private function removeDirectory(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }
        rmdir($dir);
    }
}
