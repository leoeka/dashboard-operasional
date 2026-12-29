<?php

namespace App\Services\Renewal;

use App\Models\ClientWebsite;
use App\Models\OpsAlert;
use App\Models\WebsiteIncident;
use App\Services\Article\PublicUrlGuard;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Monitoring uptime & SSL (REN-07).
 *
 * Agar tidak menimbulkan alarm palsu:
 *  - website baru dianggap DOWN setelah gagal beberapa kali berturut-turut;
 *  - bila SEMUA website gagal dalam satu putaran, yang bermasalah kemungkinan
 *    server pemantau sendiri, jadi tidak ada website yang ditandai down;
 *  - kode 401/403/429 dianggap online (situs hidup tapi menolak bot).
 */
class UptimeMonitor
{
    private const UA = 'Mozilla/5.0 (compatible; ExitoUptimeMonitor/1.0)';

    public function __construct(private PublicUrlGuard $guard, private SslInspector $ssl, private OpsNotifier $notifier)
    {
    }

    /** @return array{checked:int, down:int, checker_problem:bool} */
    public function checkAll(): array
    {
        $websites = ClientWebsite::where('status', 'active')->where('monitor_uptime', true)->get();
        $results = [];
        foreach ($websites as $website) {
            $results[$website->id] = $this->probe($website->url);
        }

        $failed = collect($results)->where('ok', false)->count();
        $checkerProblem = count($results) >= 3 && $failed === count($results);

        $down = 0;
        foreach ($websites as $website) {
            $result = $results[$website->id];
            if ($checkerProblem) {
                $website->forceFill([
                    'last_check_status' => 'error',
                    'last_checked_at' => now(),
                    'last_check_error' => 'Server pemantau tidak bisa terhubung ke internet; hasil putaran ini diabaikan.',
                ])->save();
                continue;
            }
            if ($this->record($website, $result) === 'down') {
                $down++;
            }
        }

        if ($checkerProblem) {
            OpsAlert::raise('uptime-checker:' . now()->format('Y-m-d-H'), 'uptime', 'Pemantau uptime tidak bisa terhubung', 'Semua website gagal dicek sekaligus. Kemungkinan masalah di server dashboard, bukan di website klien.', 'warning');
        }

        return ['checked' => count($results), 'down' => $down, 'checker_problem' => $checkerProblem];
    }

    /** @return array{ok:bool, code:?int, ms:?int, error:?string} */
    public function probe(string $url): array
    {
        if (!$this->guard->isSafe($url)) {
            return ['ok' => false, 'code' => null, 'ms' => null, 'error' => 'Alamat tidak bisa di-resolve (DNS).'];
        }

        $started = microtime(true);
        try {
            $response = Http::timeout((int) config('renewal.uptime.timeout', 15))
                ->withHeaders(['User-Agent' => self::UA])
                ->withOptions(['allow_redirects' => ['max' => 5]])
                ->get($url);
        } catch (ConnectionException $e) {
            return ['ok' => false, 'code' => null, 'ms' => null, 'error' => str_contains(strtolower($e->getMessage()), 'timed out') ? 'Timeout (tidak merespons)' : 'Koneksi gagal'];
        } catch (\Throwable) {
            return ['ok' => false, 'code' => null, 'ms' => null, 'error' => 'Koneksi gagal'];
        }

        $ms = (int) round((microtime(true) - $started) * 1000);
        $code = $response->status();
        $ok = $code < 400 || in_array($code, [401, 403, 429], true);

        return ['ok' => $ok, 'code' => $code, 'ms' => $ms, 'error' => $ok ? null : "HTTP {$code}"];
    }

    /** Simpan hasil cek, buka/tutup insiden, dan kirim notifikasi. Mengembalikan status akhir. */
    public function record(ClientWebsite $website, array $result): string
    {
        $threshold = max(1, (int) config('renewal.uptime.failures_before_alert', 2));
        $open = $website->openIncident();

        if ($result['ok']) {
            $status = ($result['ms'] ?? 0) > (int) config('renewal.uptime.slow_ms', 5000) ? 'slow' : 'up';
            $website->forceFill([
                'last_check_status' => $status, 'last_checked_at' => now(), 'last_response_ms' => $result['ms'],
                'last_http_code' => $result['code'], 'last_check_error' => null, 'consecutive_failures' => 0,
            ])->save();

            if ($open) {
                $open->update(['resolved_at' => now()]);
                OpsAlert::raise("incident:{$open->id}:resolved", 'uptime', "{$website->domain} kembali online",
                    'Down selama ' . $open->durationLabel() . '.', 'info', route('renewal.uptime', [], false));
            }

            return $status;
        }

        $failures = $website->consecutive_failures + 1;
        $status = $failures >= $threshold ? 'down' : 'error';
        $website->forceFill([
            'last_check_status' => $status, 'last_checked_at' => now(), 'last_response_ms' => $result['ms'],
            'last_http_code' => $result['code'], 'last_check_error' => $result['error'], 'consecutive_failures' => $failures,
        ])->save();

        if ($status === 'down' && !$open) {
            $incident = WebsiteIncident::create([
                'client_website_id' => $website->id,
                'started_at' => now()->subMinutes(((int) config('renewal.uptime.interval_minutes', 10)) * ($failures - 1)),
                'reason' => (string) $result['error'],
                'http_code' => $result['code'],
            ]);
            $alert = OpsAlert::raise("incident:{$incident->id}:open", 'uptime', "{$website->domain} DOWN",
                "{$result['error']} · gagal {$failures}× berturut-turut.", 'danger', route('renewal.uptime', [], false));
            if ($alert) {
                $this->notifier->sendNow($alert);
            }
        }

        return $status;
    }

    /** Cek tanggal kedaluwarsa SSL semua website aktif (sekali sehari). */
    public function checkSsl(): int
    {
        $alerts = 0;
        $thresholds = collect(config('renewal.ssl_alert_days', [30, 14, 7, 3]))->map(fn ($d) => (int) $d)->sort()->values();

        foreach (ClientWebsite::where('status', 'active')->get() as $website) {
            if (!str_starts_with(strtolower($website->url), 'https://')) {
                continue;
            }

            $info = $this->ssl->inspect($website->domain);
            if (isset($info['error'])) {
                $website->forceFill(['ssl_checked_at' => now(), 'ssl_error' => $info['error']])->save();
                continue;
            }

            $website->forceFill([
                'ssl_expires_at' => $info['expires_at'], 'ssl_issuer' => $info['issuer'] ?: null,
                'ssl_checked_at' => now(), 'ssl_error' => null,
            ])->save();

            $days = (int) floor(now()->diffInDays($info['expires_at'], false));
            $expiry = $info['expires_at']->format('Y-m-d');

            if ($days < 0) {
                $alert = OpsAlert::raise("ssl:{$website->id}:{$expiry}:expired", 'ssl', "SSL {$website->domain} sudah kedaluwarsa",
                    'Pengunjung akan melihat peringatan "Not secure". Perpanjang segera.', 'danger', route('renewal.uptime', [], false));
                $alerts += $alert ? 1 : 0;
                continue;
            }

            // Hanya satu notifikasi per ambang terdekat yang terlewati (mis. sisa 10 hari = ambang 14).
            $crossed = $thresholds->first(fn ($t) => $days <= $t);
            if ($crossed !== null) {
                $alert = OpsAlert::raise("ssl:{$website->id}:{$expiry}:{$crossed}", 'ssl', "SSL {$website->domain} habis dalam {$days} hari",
                    'Berlaku sampai ' . $info['expires_at']->format('d-m-Y') . ($info['issuer'] ? " · {$info['issuer']}" : '') . '.',
                    $days <= 7 ? 'danger' : 'warning', route('renewal.uptime', [], false));
                $alerts += $alert ? 1 : 0;
            }
        }

        return $alerts;
    }
}
