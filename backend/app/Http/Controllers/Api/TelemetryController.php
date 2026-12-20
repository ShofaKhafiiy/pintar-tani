<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commodity;
use App\Models\DeviceControl;
use App\Models\DryingBatch;
use App\Models\TelemetryLog;
use App\Services\TelegramNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TelemetryController extends Controller
{
    /**
     * POST /api/telemetry
     * Menerima data sensor + prediksi AI Random Forest, lalu menerapkan guardrail v2.
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'suhu_in' => 'required|numeric',
            'rh_in' => 'required|numeric',
            'suhu_out' => 'required|numeric',
            'rh_out' => 'required|numeric',
            'ldr_value' => 'required|integer',
            'berat_gram' => 'nullable|numeric',
            'mode_aktuator' => 'nullable|in:EXHAUST,RECIRCULATE,HOLD',
            'sumber_keputusan' => 'nullable|in:AI_RF,MANUAL_WEB,SIMULATOR',
        ]);

        $ambangCahaya = 1200;
        $statusCahaya = ($validated['ldr_value'] < $ambangCahaya) ? 'GELAP' : 'TERANG';
        $deltaRh = round($validated['rh_in'] - $validated['rh_out'], 2);
        $berat = (float) ($validated['berat_gram'] ?? 0.0);

        $control = DeviceControl::firstOrCreate(
            ['id' => 1],
            ['control_type' => 'AUTO', 'manual_mode' => 'HOLD']
        );

        $activeBatch = DryingBatch::with('commodity')
            ->where('status', 'active')
            ->latest('started_at')
            ->first();

        $reasons = [];

        if ($control->control_type === 'MANUAL') {
            $finalMode = $control->manual_mode;
            $sumberKeputusan = 'MANUAL_WEB';
        } else {
            $modeDikirim = $validated['mode_aktuator'] ?? null;
            $sumberDikirim = $validated['sumber_keputusan'] ?? null;
            $sumberValid = in_array($sumberDikirim, ['AI_RF', 'SIMULATOR'], true);

            if ($modeDikirim === null || ! $sumberValid) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Mode AUTO wajib menyertakan mode_aktuator hasil inferensi RF dan sumber_keputusan (AI_RF/SIMULATOR). Data ditolak agar tidak dilabeli AI_RF secara palsu.',
                ], 422);
            }

            $finalMode = $modeDikirim;
            $sumberKeputusan = $sumberDikirim;

            // Guardrail v2 (rule-based, di atas prediksi AI) — hanya saat ada batch aktif.
            if ($activeBatch && $activeBatch->commodity) {
                [$finalMode, $reasons] = $this->applyGuardrails(
                    $finalMode,
                    $validated,
                    $activeBatch,
                    $activeBatch->commodity
                );
                if (! empty($reasons)) {
                    // Sumber tetap AI_RF/SIMULATOR; alasan guardrail dikembalikan terpisah.
                }
            }
        }

        $log = TelemetryLog::create([
            'batch_id' => $activeBatch?->id,
            'suhu_in' => $validated['suhu_in'],
            'rh_in' => $validated['rh_in'],
            'suhu_out' => $validated['suhu_out'],
            'rh_out' => $validated['rh_out'],
            'delta_rh' => $deltaRh,
            'ldr_value' => $validated['ldr_value'],
            'status_cahaya' => $statusCahaya,
            'berat_gram' => $berat,
            'mode_aktuator' => $finalMode,
            'sumber_keputusan' => $sumberKeputusan,
        ]);

        if ($activeBatch) {
            $this->notifyTelegram($activeBatch, $log, $reasons, $control->control_type, $finalMode);
        }

        return response()->json([
            'status' => 'success',
            'inserted_id' => $log->id,
            'batch_id' => $activeBatch?->id,
            'active_mode' => $finalMode,
            'control_type' => $control->control_type,
            'sumber_keputusan' => $sumberKeputusan,
            'servo_angle' => ($finalMode === 'EXHAUST') ? 0 : 90,
            'fan_state' => ($finalMode === 'HOLD') ? 'OFF' : 'ON',
            'guardrail_reasons' => $reasons,
        ], 201);
    }

    /**
     * Guardrail rule-based di jalur AUTO.
     * @return array{0:string,1:array<int,string>}
     */
    private function applyGuardrails(string $mode, array $sensor, DryingBatch $batch, Commodity $commodity): array
    {
        $reasons = [];
        $suhu = (float) $sensor['suhu_in'];
        $rhIn = (float) $sensor['rh_in'];
        $berat = (float) ($sensor['berat_gram'] ?? 0.0);
        $maxTemp = (float) $commodity->max_temp;
        $targetWeight = $batch->target_weight !== null ? (float) $batch->target_weight : null;

        // 1) Target kering tercapai -> HOLD (namun overheat tetap boleh override di bawah)
        $targetReached = $targetWeight !== null && $berat > 0 && $berat <= $targetWeight;
        if ($targetReached) {
            $mode = 'HOLD';
            $reasons[] = "Target tercapai: berat {$berat}g <= target {$targetWeight}g, alihkan HOLD.";
        }

        // 2) Anti-kondensasi & anti-jamur: RH tinggi bertahan 30-60 menit saat HOLD
        //    -> pulse EXHAUST berkala 3 menit / 10 menit (deterministik, tanpa state).
        if ($mode === 'HOLD' && $rhIn > 70.0 && ! $targetReached) {
            $windowStart = now()->subMinutes(45);
            $recent = TelemetryLog::where('batch_id', $batch->id)
                ->where('created_at', '>=', $windowStart)
                ->orderBy('id', 'desc')
                ->get(['rh_in', 'created_at']);
            $recentCount = $recent->count();
            $allHigh = $recentCount >= 6 && $recent->every(fn ($r) => (float) $r->rh_in > 70.0);
            $heldLong = $recentCount >= 2
                && $recent->last()->created_at->diffInMinutes($recent->first()->created_at) >= 30;
            if ($allHigh && $heldLong) {
                $minuteInBucket = ((int) now()->format('i')) % 10;
                if ($minuteInBucket < 3) {
                    $mode = 'EXHAUST';
                    $reasons[] = 'Anti-kondensasi: RH_in > 70% bertahan >=30 menit saat HOLD, pulse EXHAUST (3 menit/10 menit).';
                } else {
                    $reasons[] = 'Anti-kondensasi aktif (RH tinggi bertahan); jendela HOLD sebelum pulse EXHAUST berikutnya.';
                }
            }
        }

        // 3) Deteksi drying stagnation: berat hampir tidak turun >=2 jam saat target belum tercapai.
        if ($targetWeight !== null && $berat > $targetWeight) {
            $stagnant = $this->isStagnant($batch->id);
            if ($stagnant) {
                $reasons[] = 'Stagnasi pengeringan: berat hampir tidak turun >=2 jam padahal target belum tercapai (cek sirkulasi/panas).';
                if ($mode === 'HOLD' && $suhu <= $maxTemp) {
                    $mode = 'RECIRCULATE';
                    $reasons[] = 'Stagnasi: alihkan ke RECIRCULATE untuk mengaduk udara (suhu aman).';
                }
            }
        }

        // 4) Proteksi Overheat (prioritas keselamatan tertinggi)
        if ($suhu > $maxTemp) {
            $mode = 'EXHAUST';
            $reasons[] = "Overheat: suhu_in {$suhu}°C > max_temp {$maxTemp}°C, paksa EXHAUST.";
        }

        return [$mode, $reasons];
    }

    /**
     * Kirim notifikasi gratis via Telegram Bot API untuk event kritis & risiko jamur.
     * Throttle per batch+event agar tidak spam (interval 5 detik).
     */
    private function notifyTelegram(
        DryingBatch $batch,
        TelemetryLog $log,
        array $guardrailReasons,
        string $controlType,
        string $finalMode
    ): void {
        if (! TelegramNotifier::enabled()) {
            return;
        }

        $events = [];
        $batch->loadMissing('commodity');

        // A. Guardrail (jalur AUTO)
        foreach ($guardrailReasons as $r) {
            if (str_contains($r, 'Overheat')) {
                $events[] = ['key'=>'overheat','ttl'=>1800,'icon'=>'🔥','label'=>'OVERHEAT','msg'=>$r];
            } elseif (str_contains($r, 'Target tercapai')) {
                $events[] = ['key'=>'target','ttl'=>1800,'icon'=>'🎯','label'=>'TARGET TERCAPAI','msg'=>$r];
            } elseif (str_contains($r, 'Stagnasi pengeringan')) {
                $events[] = ['key'=>'stagnant','ttl'=>7200,'icon'=>'⚠️','label'=>'STAGNASI','msg'=>$r];
            } elseif (str_contains($r, 'Anti-kondensasi')) {
                $events[] = ['key'=>'antikondensasi','ttl'=>3600,'icon'=>'💧','label'=>'ANTI-KONDENSASI','msg'=>$r];
            }
        }

        // B. Alert hasil analisis kondisi (banner dashboard)
        foreach ($this->buildAlerts($batch, $log) as $a) {
            $map = [
                'OVERHEAT' => ['overheat',1800,'🔥','OVERHEAT'],
                'NEAR_OVERHEAT' => ['nearoverheat',3600,'🌡️','SUHU MENDEKAT BATAS'],
                'TARGET_REACHED' => ['target',1800,'🎯','TARGET TERCAPAI'],
                'HIGH_RH_IN' => ['highrh',3600,'🍄','RISIKO JAMUR / RH DALAM TINGGI'],
                'RAIN_RISK' => ['rain',3600,'🌧️','RH LUAR TINGGI (HUJAN)'],
                'STAGNANT' => ['stagnant',7200,'⚠️','STAGNASI'],
            ];
            if (! isset($map[$a['code']])) continue;
            [$key,$ttl,$icon,$label] = $map[$a['code']];
            // hindari duplikat dengan event guardrail
            if (collect($events)->contains(fn ($e) => $e['key'] === $key)) continue;
            $events[] = ['key'=>$key,'ttl'=>$ttl,'icon'=>$icon,'label'=>$label,'msg'=>$a['message']];
        }

        if (empty($events)) return;

        $batch->loadMissing('commodity');
        $lines = [];
        foreach ($events as $e) {
            $cacheKey = "tg:{$e['key']}:{$batch->id}";
            if (! Cache::add($cacheKey, 1, $e['ttl'])) continue; // throttle
            $lines[] = "{$e['icon']} <b>{$e['label']}</b>
{$e['msg']}";
        }
        if (empty($lines)) return;

        $modeNote = $controlType === 'MANUAL'
            ? "Kontrol: MANUAL ({$finalMode})"
            : "Kontrol: AUTO · mode final: {$finalMode}";
        $text = "<b>�plyr Pintar Tani · {$batch->batch_code}</b>
"
            . ($batch->commodity ? "Komoditas: {$batch->commodity->name}
" : '')
            . "Suhu in: {$log->suhu_in}°C · RH in: {$log->rh_in}% · Berat: {$log->berat_gram}g
"
            . $modeNote."

".implode("

", $lines);

        // emoji aneh direplace (jaga-jaga)
        $text = str_replace('�plyr', '🌱', $text);
        TelegramNotifier::send($text, 'Buka Dashboard', url('/'));
    }

    private function isStagnant(int $batchId): bool
    {
        $windowStart = now()->subHours(2);
        $samples = TelemetryLog::where('batch_id', $batchId)
            ->where('created_at', '>=', $windowStart)
            ->orderBy('id')
            ->get(['berat_gram', 'created_at']);

        if ($samples->count() < 6) {
            return false;
        }
        $spanMin = $samples->first()->created_at->diffInMinutes($samples->last()->created_at);
        if ($spanMin < 90) {
            return false; // butuh cakrawala cukup panjang
        }
        $first = (float) $samples->first()->berat_gram;
        $last = (float) $samples->last()->berat_gram;
        // Stagnan bila turun < 2 gram selama >= 90 menit
        return ($first - $last) < 2.0;
    }

    /**
     * GET /api/latest
     * Data terbaru + riwayat + ringkasan label + status batch aktif (v2).
     */
    public function latest(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->query('limit', 30), 5), 200);

        $latest = TelemetryLog::latest('id')->first();
        $history = TelemetryLog::latest('id')->take($limit)->get()->reverse()->values();

        $totalRecords = TelemetryLog::count();
        $labelSummary = TelemetryLog::select('mode_aktuator', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('mode_aktuator')
            ->get();

        $control = DeviceControl::firstOrCreate(
            ['id' => 1],
            ['control_type' => 'AUTO', 'manual_mode' => 'HOLD']
        );

        $activeBatch = DryingBatch::with('commodity')
            ->where('status', 'active')
            ->latest('started_at')
            ->first();

        $batchPayload = null;
        $alerts = [];
        if ($activeBatch) {
            $batchPayload = $this->buildBatchPayload($activeBatch, $latest);
            $alerts = $this->buildAlerts($activeBatch, $latest);
        }

        return response()->json([
            'status' => 'success',
            'total_records' => $totalRecords,
            'label_summary' => $labelSummary,
            'control' => $control,
            'active_batch' => $batchPayload,
            'alerts' => $alerts,
            'latest' => $latest,
            'history' => $history,
        ]);
    }

    /**
     * Ringkasan batch aktif + ETA + drying rate (moving average 15-30 menit).
     */
    public function buildBatchPayload(DryingBatch $batch, ?TelemetryLog $latest): array
    {
        $batch->loadMissing('commodity');
        $logs = TelemetryLog::where('batch_id', $batch->id)
            ->orderBy('id')
            ->get(['id', 'suhu_in', 'rh_in', 'berat_gram', 'mode_aktuator', 'created_at']);

        $rate = $this->computeDryingRate($logs); // gram/jam (positif = turun)
        $currentWeight = $latest && $latest->batch_id === $batch->id
            ? (float) $latest->berat_gram
            : ($logs->last() ? (float) $logs->last()->berat_gram : (float) $batch->initial_weight);
        $targetWeight = $batch->target_weight !== null ? (float) $batch->target_weight : null;

        $etaMinutes = null;
        $etaText = null;
        if ($targetWeight !== null && $currentWeight > $targetWeight && $rate > 0.5) {
            $etaMinutes = (int) round((($currentWeight - $targetWeight) / $rate) * 60);
            $etaText = $this->formatEta($etaMinutes);
        } elseif ($targetWeight !== null && $currentWeight <= $targetWeight) {
            $etaMinutes = 0;
            $etaText = 'Target tercapai';
        }

        $shrinkPct = null;
        $initial = (float) $batch->initial_weight;
        if ($initial > 0) {
            $shrinkPct = round((($initial - $currentWeight) / $initial) * 100, 2);
        }

        $distribution = $this->modeDistribution($logs);
        $progressPct = null;
        if ($targetWeight !== null && $initial > $targetWeight) {
            $progressPct = round(max(0, min(100, (($initial - $currentWeight) / ($initial - $targetWeight)) * 100)), 1);
        }

        return [
            'id' => $batch->id,
            'batch_code' => $batch->batch_code,
            'status' => $batch->status,
            'commodity' => $batch->commodity ? [
                'id' => $batch->commodity->id,
                'name' => $batch->commodity->name,
                'target_rh' => $batch->commodity->target_rh,
                'max_temp' => $batch->commodity->max_temp,
                'target_shrinkage_pct' => $batch->commodity->target_shrinkage_pct,
            ] : null,
            'prep_method' => $batch->prep_method,
            'initial_weight' => $initial,
            'current_weight' => $currentWeight,
            'target_weight' => $targetWeight,
            'shrinkage_pct' => $shrinkPct,
            'progress_pct' => $progressPct,
            'drying_rate_g_per_h' => $rate !== null ? round($rate, 2) : null,
            'eta_minutes' => $etaMinutes,
            'eta_text' => $etaText,
            'started_at' => optional($batch->started_at)->toIso8601String(),
            'duration_minutes' => $batch->started_at ? (int) $batch->started_at->diffInMinutes(now()) : null,
            'mode_distribution' => $distribution,
            'samples' => $logs->count(),
        ];
    }

    /**
     * @param \Illuminate\Support\Collection<int,TelemetryLog> $logs
     */
    private function computeDryingRate($logs): ?float
    {
        if ($logs->count() < 2) {
            return null;
        }
        $windowStart = now()->subMinutes(30);
        $window = $logs->filter(fn ($l) => $l->created_at && $l->created_at >= $windowStart)->values();
        if ($window->count() < 2) {
            // fallback: ambil sampai 60 titik terakhir agar ada laju meski interval besar
            $window = $logs->slice(-60)->values();
        }
        if ($window->count() < 2) {
            return null;
        }
        $first = $window->first();
        $last = $window->last();
        $minutes = $first->created_at->diffInMinutes($last->created_at);
        if ($minutes < 1) {
            $minutes = max(1, $first->created_at->diffInSeconds($last->created_at) / 60);
        }
        $deltaGram = (float) $first->berat_gram - (float) $last->berat_gram; // positif = susut
        $ratePerHour = ($deltaGram / $minutes) * 60;
        return $ratePerHour; // bisa negatif bila berat naik (noise) -> caller tangani
    }

    private function formatEta(int $minutes): string
    {
        if ($minutes < 60) {
            return "± {$minutes} menit";
        }
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;
        return $m > 0 ? "± {$h} jam {$m} menit" : "± {$h} jam";
    }

    /**
     * @param \Illuminate\Support\Collection<int,TelemetryLog> $logs
     */
    private function modeDistribution($logs): array
    {
        $counts = ['EXHAUST' => 0, 'RECIRCULATE' => 0, 'HOLD' => 0];
        foreach ($logs as $l) {
            $m = $l->mode_aktuator;
            if (isset($counts[$m])) {
                $counts[$m]++;
            }
        }
        $total = array_sum($counts);
        $out = [];
        foreach ($counts as $mode => $n) {
            $out[] = [
                'mode' => $mode,
                'count' => $n,
                'pct' => $total > 0 ? round(($n / $total) * 100, 1) : 0.0,
            ];
        }
        return $out;
    }

    private function buildAlerts(DryingBatch $batch, ?TelemetryLog $latest): array
    {
        $alerts = [];
        $batch->loadMissing('commodity');
        $c = $batch->commodity;
        if (! $c || ! $latest || $latest->batch_id !== $batch->id) {
            return $alerts;
        }
        $suhu = (float) $latest->suhu_in;
        $rhIn = (float) $latest->rh_in;
        $rhOut = (float) $latest->rh_out;
        $berat = (float) $latest->berat_gram;
        $target = $batch->target_weight !== null ? (float) $batch->target_weight : null;

        if ($suhu > (float) $c->max_temp) {
            $alerts[] = ['level' => 'danger', 'code' => 'OVERHEAT', 'message' => "Suhu dalam {$suhu}°C melebihi batas {$c->max_temp}°C (overheat)."];
        } elseif ($suhu > ((float) $c->max_temp - 3)) {
            $alerts[] = ['level' => 'warn', 'code' => 'NEAR_OVERHEAT', 'message' => "Suhu dalam {$suhu}°C mendekati batas {$c->max_temp}°C."];
        }

        if ($target !== null && $berat > 0 && $berat <= $target) {
            $alerts[] = ['level' => 'success', 'code' => 'TARGET_REACHED', 'message' => "Target kering tercapai (berat {$berat}g ≤ target {$target}g). Batch siap diangkat."];
        }

        if ($rhIn > 85) {
            $alerts[] = ['level' => 'warn', 'code' => 'HIGH_RH_IN', 'message' => "RH dalam tinggi ({$rhIn}%) — risiko kondensasi/jamur, pantau sirkulasi."];
        }
        if ($rhOut >= 90) {
            $alerts[] = ['level' => 'warn', 'code' => 'RAIN_RISK', 'message' => "RH luar {$rhOut}% (indikasi hujan/udara sangat lembap) — hindari masuk udara luar."];
        }

        // Stagnasi
        if ($target !== null && $berat > $target && $this->isStagnant($batch->id)) {
            $alerts[] = ['level' => 'warn', 'code' => 'STAGNANT', 'message' => 'Berat hampir tidak turun >=2 jam padahal target belum tercapai (stagnasi pengeringan).'];
        }

        return $alerts;
    }

    /**
     * POST /api/control
     * Mengubah mode AUTO (AI) atau MANUAL (Override Web)
     */
    public function updateControl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'control_type' => 'required|in:AUTO,MANUAL',
            'manual_mode' => 'required|in:EXHAUST,RECIRCULATE,HOLD',
        ]);

        $control = DeviceControl::updateOrCreate(
            ['id' => 1],
            [
                'control_type' => $validated['control_type'],
                'manual_mode' => $validated['manual_mode'],
            ]
        );

        // Antrean perintah untuk USB Serial Bridge. Mode MANUAL langsung
        // diteruskan ke ESP32 pada loop berikutnya tanpa menunggu telemetri
        // berikutnya (5 detik). AUTO mengosongkan antrean.
        $perintah = $validated['control_type'] === 'MANUAL'
            ? ['mode' => $validated['manual_mode'], 'ts' => time()]
            : null;
        file_put_contents(
            storage_path('app/serial_command.json'),
            $perintah ? json_encode($perintah) : ''
        );

        return response()->json([
            'status' => 'success',
            'control' => $control,
        ]);
    }

    /**
     * GET /api/export-csv
     * Unduh rekaman data sensor ke CSV untuk Laporan Akhir PDF (termasuk batch).
     */
    public function exportCsv(): StreamedResponse
    {
        $logs = TelemetryLog::with('batch:id,batch_code')->orderBy('id', 'asc')->get();
        $filename = 'rekaman_pintar_tani_'.date('Ymd_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($logs) {
            $file = fopen('php://output', 'w');
            fputcsv($file, [
                'ID',
                'Waktu',
                'Batch_ID',
                'Batch_Code',
                'Suhu_In_C',
                'RH_In_%',
                'Suhu_Out_C',
                'RH_Out_%',
                'Delta_RH_%',
                'LDR_ADC',
                'Status_Cahaya',
                'Berat_Gram',
                'Label_Mode_Aktuator',
                'Sumber_Keputusan',
            ]);

            foreach ($logs as $row) {
                fputcsv($file, [
                    $row->id,
                    $row->created_at,
                    $row->batch_id,
                    $row->batch?->batch_code,
                    $row->suhu_in,
                    $row->rh_in,
                    $row->suhu_out,
                    $row->rh_out,
                    $row->delta_rh,
                    $row->ldr_value,
                    $row->status_cahaya,
                    $row->berat_gram,
                    $row->mode_aktuator,
                    $row->sumber_keputusan,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
