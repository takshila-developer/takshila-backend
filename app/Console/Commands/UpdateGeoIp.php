<?php

namespace App\Console\Commands;

use App\Hub\GeoIp;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use MaxMind\Db\Reader;
use Throwable;

/**
 * Downloads this month's DB-IP City Lite database (free, CC BY 4.0), which gives the hub each
 * visitor's country, state and city. DB-IP publishes a new file at the start of each month; until
 * it is out, last month's is used.
 */
class UpdateGeoIp extends Command
{
    protected $signature = 'hub:update-geoip {--if-missing : Only download when there is no database yet}';

    protected $description = 'Download the DB-IP City Lite database used to place hub visitors';

    private const URL = 'https://download.db-ip.com/free/dbip-city-lite-%s.mmdb.gz';

    public function handle(): int
    {
        $path = GeoIp::path();
        if ($this->option('if-missing') && is_file($path)) {
            $this->info('GeoIP database already present.');

            return self::SUCCESS;
        }

        $dir = dirname($path);
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            $this->error("Cannot create {$dir}.");

            return self::FAILURE;
        }

        $gz = $path.'.download.gz';
        $tmp = $path.'.download';
        try {
            foreach ([Carbon::now('UTC'), Carbon::now('UTC')->startOfMonth()->subMonth()] as $month) {
                $url = sprintf(self::URL, $month->format('Y-m'));
                $response = Http::timeout(300)->sink($gz)->get($url);
                if ($response->successful()) {
                    $this->unzip($gz, $tmp);
                    (new Reader($tmp))->close();
                    if (! rename($tmp, $path)) {
                        throw new \RuntimeException("Cannot move the database to {$path}.");
                    }
                    GeoIp::forget();
                    $this->info("GeoIP database updated from {$url}.");

                    return self::SUCCESS;
                }
            }
            $this->error('No DB-IP City Lite database could be downloaded.');

            return self::FAILURE;
        } catch (Throwable $e) {
            $this->error('GeoIP update failed: '.$e->getMessage());

            return self::FAILURE;
        } finally {
            @unlink($gz);
            @unlink($tmp);
        }
    }

    private function unzip(string $from, string $to): void
    {
        $in = gzopen($from, 'rb');
        $out = fopen($to, 'wb');
        if ($in === false || $out === false) {
            throw new \RuntimeException('Cannot open the downloaded database.');
        }
        try {
            while (! gzeof($in)) {
                $chunk = gzread($in, 1 << 20);
                if ($chunk === false) {
                    throw new \RuntimeException('The downloaded database is corrupt.');
                }
                fwrite($out, $chunk);
            }
        } finally {
            gzclose($in);
            fclose($out);
        }
    }
}
