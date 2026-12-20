<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Commodity;
use App\Models\DryingBatch;
use App\Models\TelemetryLog;
use App\Services\TelegramNotifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BatchController extends Controller
{
    public function commodities(): JsonResponse
    {
        $items = Commodity::orderBy('name')->get();
        return response()->json(['status' => 'success', 'commodities' => $items]);
    }

    public function storeCommodity(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'target_rh' => 'required|numeric|min:0|max:100',
            'max_temp' => 'required|numeric|min:20|max:120',
            'target_shrinkage_pct' => 'required|numeric|min:1|max:99',
            'default_prep_method' => 'nullable|string|max:50',
            'notes' => 'nullable|string|max:1000',
        ]);
        $c = Commodity::create($validated);
        return response()->json(['status' => 'success', 'commodity' => $c], 201);
    }

    public function active(): JsonResponse
    {
        $batch = DryingBatch::with('commodity')->where('status', 'active')->latest('started_at')->first();
        if (! $batch) {
            return response()->json(['status' => 'success', 'active_batch' => null]);
        }
        $payload = $this->buildPayload($batch);
        return response()->json(['status' => 'success', 'active_batch' => $payload]);
    }

    public function index(): JsonResponse
    {
        $batches = DryingBatch::with('commodity')->orderByDesc('started_at')->limit(50)->get();
        $items = $batches->map(function (DryingBatch $b) {
            $payload = $this->buildPayload($b, false);
            return $payload;
        });
        return response()->json(['status' => 'success', 'batches' => $items]);
    }

    public function show(DryingBatch $batch): JsonResponse
    {
        $batch->load('commodity');
        return response()->json(['status' => 'success', 'batch' => $this->buildPayload($batch, true)]);
    }

    public function start(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'commodity_id' => 'required|exists:commodities,id',
            'initial_weight' => 'required|numeric|min:0',
            'prep_method' => 'nullable|string|max:50',
            'started_at' => 'nullable|date',
        ]);

        $existing = DryingBatch::where('status', 'active')->first();
        if ($existing) {
            return response()->json([
                'status' => 'error',
                'message' => 'Sudah ada batch aktif (1 perangkat = 1 batch aktif). Selesaikan dulu batch aktif.',
                'active_batch_id' => $existing->id,
            ], 409);
        }

        $commodity = Commodity::findOrFail($validated['commodity_id']);
        $initial = (float) $validated['initial_weight'];
        $shrink = (float) $commodity->target_shrinkage_pct;
        $targetWeight = round($initial * (1 - ($shrink / 100)), 2);
        $prep = $validated['prep_method'] ?? $commodity->default_prep_method;
        $startedAt = isset($validated['started_at']) ? Carbon::parse($validated['started_at']) : now();

        $batch = DB::transaction(function () use ($commodity, $initial, $targetWeight, $prep, $startedAt) {
            $code = $this->generateCode($startedAt);
            return DryingBatch::create([
                'commodity_id' => $commodity->id,
                'batch_code' => $code,
                'prep_method' => $prep,
                'initial_weight' => $initial,
                'target_weight' => $targetWeight,
                'status' => 'active',
                'started_at' => $startedAt,
            ]);
        });

        $batch->load('commodity');
        $payload = $this->buildPayload($batch);
        TelegramNotifier::send(
            "🌱 <b>Pintar Tani · Batch Dimulai</b>\n"
            ."Kode: {$batch->batch_code}\n"
            ."Komoditas: {$batch->commodity?->name} ({$batch->prep_method})\n"
            ."Berat awal: {$batch->initial_weight}g · target: {$batch->target_weight}g",
            'Lihat Batch',
            url('/')
        );
        return response()->json(['status' => 'success', 'batch' => $payload], 201);
    }

    public function finish(Request $request, DryingBatch $batch): JsonResponse
    {
        if ($batch->status !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Batch sudah selesai.'], 409);
        }

        $validated = $request->validate([
            'final_weight' => 'nullable|numeric|min:0',
            'rating' => 'nullable|integer|min:1|max:5',
            'quality_notes' => 'nullable|string|max:2000',
        ]);

        $finalWeight = array_key_exists('final_weight', $validated) && $validated['final_weight'] !== null
            ? (float) $validated['final_weight']
            : $this->lastWeightForBatch($batch->id, (float) $batch->initial_weight);

        $batch->update([
            'final_weight' => $finalWeight,
            'rating' => $validated['rating'] ?? null,
            'quality_notes' => $validated['quality_notes'] ?? null,
            'status' => 'completed',
            'ended_at' => now(),
        ]);

        $batch->load('commodity');
        $payload = $this->buildPayload($batch, true);
        TelegramNotifier::send(
            "✅ <b>Pintar Tani · Batch Selesai</b>\n"
            ."Kode: {$batch->batch_code} · {$batch->commodity?->name}\n"
            ."Susut: {$payload['shrinkage_pct']}% · Durasi: {$payload['duration_minutes']} menit"
            .($batch->rating ? " · Rating: {$batch->rating}/5" : ''),
            'Lihat Laporan',
            url('/batch/'.$batch->id.'/report')
        );
        return response()->json(['status' => 'success', 'batch' => $payload]);
    }

    public function abortBatch(DryingBatch $batch): JsonResponse
    {
        if ($batch->status !== 'active') {
            return response()->json(['status' => 'error', 'message' => 'Batch sudah selesai.'], 409);
        }
        $finalWeight = $this->lastWeightForBatch($batch->id, (float) $batch->initial_weight);
        $batch->update([
            'final_weight' => $finalWeight,
            'status' => 'completed',
            'ended_at' => now(),
            'quality_notes' => trim(($batch->quality_notes ? $batch->quality_notes."\n" : '').'[Dibatalkan manual]'),
        ]);
        $batch->load('commodity');
        $payload = $this->buildPayload($batch, true);
        TelegramNotifier::send("⚠️ <b>Pintar Tani · Batch Dibatalkan</b>\nKode: {$batch->batch_code}", 'Dashboard', url('/'));
        return response()->json(['status' => 'success', 'batch' => $payload]);
    }

    public function exportCsv(DryingBatch $batch): StreamedResponse
    {
        $batch->load('commodity');
        $logs = TelemetryLog::where('batch_id', $batch->id)->orderBy('id')->get();
        $summary = $this->buildPayload($batch, true);
        $filename = 'batch_'.$batch->batch_code.'.csv';

        return response()->stream(function () use ($batch, $logs, $summary) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['LAPORAN BATCH PENGERINGAN - PINTAR TANI']);
            fputcsv($out, ['Batch', $batch->batch_code]);
            fputcsv($out, ['Komoditas', $batch->commodity?->name]);
            fputcsv($out, ['Metode', $batch->prep_method]);
            fputcsv($out, ['Status', $batch->status]);
            fputcsv($out, ['Mulai', optional($batch->started_at)->toDateTimeString()]);
            fputcsv($out, ['Selesai', optional($batch->ended_at)->toDateTimeString()]);
            fputcsv($out, ['Berat Awal (g)', $batch->initial_weight]);
            fputcsv($out, ['Berat Akhir (g)', $summary['final_weight'] ?? $batch->final_weight]);
            fputcsv($out, ['Target Berat (g)', $batch->target_weight]);
            fputcsv($out, ['Susut Aktual (%)', $summary['shrinkage_pct']]);
            fputcsv($out, ['Durasi (menit)', $summary['duration_minutes']]);
            fputcsv($out, ['Rating', $batch->rating]);
            fputcsv($out, ['Catatan', $batch->quality_notes]);
            fputcsv($out, []);
            fputcsv($out, ['Distribusi Mode']);
            fputcsv($out, ['Mode', 'Jumlah Sampel', 'Persen']);
            foreach (($summary['mode_distribution'] ?? []) as $d) {
                fputcsv($out, [$d['mode'], $d['count'], $d['pct'].'%']);
            }
            fputcsv($out, []);
            fputcsv($out, ['ID','Waktu','Suhu_In_C','RH_In_%','Suhu_Out_C','RH_Out_%','Delta_RH_%','LDR','Status_Cahaya','Berat_Gram','Mode_Aktuator','Sumber']);
            foreach ($logs as $r) {
                fputcsv($out, [$r->id,$r->created_at,$r->suhu_in,$r->rh_in,$r->suhu_out,$r->rh_out,$r->delta_rh,$r->ldr_value,$r->status_cahaya,$r->berat_gram,$r->mode_aktuator,$r->sumber_keputusan]);
            }
            fclose($out);
        }, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    private function generateCode(Carbon $startedAt): string
    {
        $date = $startedAt->format('Ymd');
        $prefix = 'BATCH-'.$date.'-';
        $n = 1;
        do {
            $code = $prefix.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
            $n++;
        } while (DryingBatch::where('batch_code', $code)->exists());
        return $code;
    }

    private function lastWeightForBatch(int $batchId, float $fallback): float
    {
        $last = TelemetryLog::where('batch_id', $batchId)->orderByDesc('id')->first(['berat_gram']);
        return $last ? (float) $last->berat_gram : $fallback;
    }

    public function buildPayload(DryingBatch $batch, bool $withCurve = false): array
    {
        $batch->loadMissing('commodity');
        $logs = TelemetryLog::where('batch_id', $batch->id)
            ->orderBy('id')
            ->get(['id', 'suhu_in', 'rh_in', 'rh_out', 'berat_gram', 'mode_aktuator', 'created_at']);

        $rate = $this->computeDryingRate($logs);
        $last = $logs->last();
        $currentWeight = $last ? (float) $last->berat_gram : (float) $batch->initial_weight;
        $displayWeight = $batch->status === 'completed' && $batch->final_weight !== null
            ? (float) $batch->final_weight
            : $currentWeight;
        $targetWeight = $batch->target_weight !== null ? (float) $batch->target_weight : null;
        $initial = (float) $batch->initial_weight;

        $etaMinutes = null;
        $etaText = null;
        if ($batch->status === 'active' && $targetWeight !== null && $currentWeight > $targetWeight && $rate !== null && $rate > 0.5) {
            $etaMinutes = (int) round((($currentWeight - $targetWeight) / $rate) * 60);
            $etaText = $this->formatEta($etaMinutes);
        } elseif ($targetWeight !== null && $displayWeight <= $targetWeight) {
            $etaMinutes = 0;
            $etaText = 'Target tercapai';
        }

        $shrinkPct = null;
        if ($initial > 0) {
            $shrinkPct = round((($initial - $displayWeight) / $initial) * 100, 2);
        }
        $progressPct = null;
        if ($targetWeight !== null && $initial > $targetWeight) {
            $progressPct = round(max(0, min(100, (($initial - $displayWeight) / ($initial - $targetWeight)) * 100)), 1);
        }

        $distribution = $this->modeDistribution($logs);
        $durationMinutes = null;
        $start = $batch->started_at;
        $end = $batch->ended_at ?? now();
        if ($start) {
            $durationMinutes = (int) $start->diffInMinutes($end);
        }

        $payload = [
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
            'current_weight' => $displayWeight,
            'final_weight' => $batch->final_weight !== null ? (float) $batch->final_weight : null,
            'target_weight' => $targetWeight,
            'shrinkage_pct' => $shrinkPct,
            'progress_pct' => $progressPct,
            'drying_rate_g_per_h' => $rate !== null ? round($rate, 2) : null,
            'eta_minutes' => $etaMinutes,
            'eta_text' => $etaText,
            'started_at' => optional($batch->started_at)->toIso8601String(),
            'ended_at' => optional($batch->ended_at)->toIso8601String(),
            'duration_minutes' => $durationMinutes,
            'rating' => $batch->rating,
            'quality_notes' => $batch->quality_notes,
            'mode_distribution' => $distribution,
            'samples' => $logs->count(),
        ];

        if ($withCurve) {
            $payload['curve'] = $this->curvePoints($logs);
        }
        return $payload;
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
            $window = $logs->slice(-60)->values();
        }
        if ($window->count() < 2) {
            return null;
        }
        $first = $window->first();
        $last = $window->last();
        $minutes = max(1, $first->created_at->diffInSeconds($last->created_at) / 60);
        $deltaGram = (float) $first->berat_gram - (float) $last->berat_gram; // + = susut
        return ($deltaGram / $minutes) * 60;
    }

    private function formatEta(int $minutes): string
    {
        if ($minutes < 60) return "± {$minutes} menit";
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
            if (isset($counts[$m])) $counts[$m]++;
        }
        $total = array_sum($counts);
        $out = [];
        foreach ($counts as $mode => $n) {
            $out[] = ['mode' => $mode, 'count' => $n, 'pct' => $total > 0 ? round(($n / $total) * 100, 1) : 0.0];
        }
        return $out;
    }

    /**
     * Downsample kurva agar ringan untuk chart (maks ~120 titik).
     * @param \Illuminate\Support\Collection<int,TelemetryLog> $logs
     */
    private function curvePoints($logs): array
    {
        $n = $logs->count();
        if ($n === 0) return [];
        $step = max(1, (int) ceil($n / 120));
        $points = [];
        foreach ($logs->values() as $i => $l) {
            if ($i % $step !== 0 && $i !== $n - 1) continue;
            $points[] = [
                't' => optional($l->created_at)->format('H:i'),
                'ts' => optional($l->created_at)->toIso8601String(),
                'berat' => (float) $l->berat_gram,
                'suhu_in' => (float) $l->suhu_in,
                'rh_in' => (float) $l->rh_in,
            ];
        }
        return $points;
    }
}
