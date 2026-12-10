<?php

namespace App\Console\Commands;

use App\Support\Geo\GeoIp;
use App\Support\Geo\MmdbReader;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Downloads the free DB-IP "IP to City Lite" database (CC BY 4.0, https://db-ip.com),
 * used to show visitor locations in the admin statistics. Published monthly.
 */
class UpdateGeoIpDatabase extends Command
{
    protected $signature = 'geoip:update {--force : Download even if the current copy is recent}';

    protected $description = 'Download the latest free DB-IP City Lite database for visitor locations';

    public const URL = 'https://download.db-ip.com/free/dbip-city-lite-%s.mmdb.gz';

    public function handle(): int
    {
        $target = GeoIp::path();

        if (! $this->option('force') && is_file($target) && filemtime($target) > now()->subDays(25)->getTimestamp()) {
            $this->info('The location database is up to date.');

            return self::SUCCESS;
        }

        File::ensureDirectoryExists(dirname($target));
        $gz = $target.'.download.gz';
        $tmp = $target.'.download';

        try {
            foreach ([now(), now()->subMonthNoOverflow()] as $month) {
                $url = sprintf(self::URL, $month->format('Y-m'));
                $this->line("Downloading $url ...");
                $response = Http::timeout(600)->withOptions(['sink' => $gz])->get($url);
                if ($response->successful() && filesize($gz) > 64) {
                    break;
                }
                @unlink($gz);
            }

            if (! is_file($gz)) {
                $this->error('Could not download the location database (DB-IP).');

                return self::FAILURE;
            }

            // Decompress in small chunks (the file is large)
            $in = gzopen($gz, 'rb');
            $out = fopen($tmp, 'wb');
            while (! gzeof($in)) {
                fwrite($out, gzread($in, 1024 * 1024));
            }
            gzclose($in);
            fclose($out);

            // Check the file really is a working database before using it
            $reader = new MmdbReader($tmp);
            $check = $reader->get('8.8.8.8');
            unset($reader);
            if (! is_array($check) || empty($check['country']['iso_code'])) {
                throw new \RuntimeException('The downloaded database did not pass the test lookup.');
            }

            rename($tmp, $target);
            GeoIp::reset();
            $this->info('Location database installed ('.round(filesize($target) / 1048576).' MB).');

            return self::SUCCESS;
        } catch (Throwable $e) {
            $this->error('Location database update failed: '.$e->getMessage());
            report($e);

            return self::FAILURE;
        } finally {
            @unlink($gz);
            @unlink($tmp);
        }
    }
}
