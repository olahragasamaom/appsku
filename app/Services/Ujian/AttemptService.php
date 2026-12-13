<?php

namespace App\Services\Ujian;

use App\Models\PesertaLangganan;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AttemptService
{
    public function __construct(
        private readonly UjianScoringService $scoring
    ) {}

    /**
     * Start (or re-take) an online/offline attempt for the given user.
     *
     * Online attempts consume quota atomically and snapshot the deadline from
     * the active subscription. Re-takes always create a new attempt row (AD-9).
     */
    public function start(Ujian $ujian, int $userId): UjianPeserta
    {
        if ($ujian->isOffline()) {
            return $this->createAttempt($ujian, $userId, [
                'batas_waktu' => $this->offlineDeadline($ujian),
            ]);
        }

        return DB::transaction(function () use ($ujian, $userId): UjianPeserta {
            $langganan = $this->lockActiveSubscription($ujian, $userId);

            $unlimited = $langganan->paket?->kuota_ujian === null;

            if (! $unlimited && (int) $langganan->sisa_kuota_ujian <= 0) {
                throw ValidationException::withMessages([
                    'kuota' => 'Kuota ujian Anda sudah habis.',
                ]);
            }

            if (! $unlimited) {
                $langganan->decrement('sisa_kuota_ujian');
            }

            return $this->createAttempt($ujian, $userId, [
                'langganan_id' => $langganan->id,
                'batas_waktu' => $langganan->berakhir_pada,
            ]);
        });
    }

    /**
     * Start an offline attempt via participant credentials (C-4).
     */
    public function startOffline(string $nomorPeserta, string $kodeAkses, Ujian $ujian): UjianPeserta
    {
        $pesertaOffline = $ujian->pesertaOffline()
            ->where('nomor_peserta', $nomorPeserta)
            ->first();

        if (! $pesertaOffline || ! Hash::check($kodeAkses, $pesertaOffline->kode_akses)) {
            throw ValidationException::withMessages([
                'kode_akses' => 'Nomor peserta atau kode akses salah.',
            ]);
        }

        $attempt = $this->createAttempt($ujian, null, [
            'batas_waktu' => $this->offlineDeadline($ujian),
        ]);

        $pesertaOffline->forceFill(['ujian_peserta_id' => $attempt->id])->save();

        return $attempt;
    }

    /**
     * Finalize an attempt. No-op when already finished (idempotent).
     */
    public function submit(UjianPeserta $peserta): void
    {
        if ($peserta->status === 'selesai') {
            return;
        }

        $this->scoring->finalize($peserta);
    }

    /**
     * Auto-submit every attempt past its deadline OR past the 2-hour tolerance after start.
     *
     * Kondisi auto-finalize:
     * 1. batas_waktu sudah lewat (ketika tidak sedang di-pause)
     * 2. waktu_mulai sudah melewati batas toleransi (default 2 jam / 120 menit setelah mulai ujian,
     *    atau sesuai durasi_ujian bila durasi ujian > 120 menit)
     * 3. last_activity_at melewati inactivity_timeout_minutes (default 120 menit)
     */
    public function autoSubmitExpired(?Ujian $ujian = null): int
    {
        $now = now();
        $inactivityMinutes = (int) config('ujian.inactivity_timeout_minutes', 120);
        $toleranceMinutes = (int) config('ujian.max_tolerance_after_start_minutes', 120);
        $inactivityThreshold = $now->copy()->subMinutes($inactivityMinutes);
        $toleranceThreshold = $now->copy()->subMinutes($toleranceMinutes);

        $candidates = UjianPeserta::query()
            ->with('ujian')
            ->when($ujian !== null, fn ($q) => $q->where('ujian_id', $ujian->id))
            ->where('status', 'sedang_ujian')
            ->where(function ($query) use ($now, $inactivityThreshold, $toleranceThreshold) {
                // Kondisi 1: batas_waktu lewat (tidak paused)
                $query->where(function ($q) use ($now) {
                    $q->where('is_paused', false)
                        ->whereNotNull('batas_waktu')
                        ->where('batas_waktu', '<=', $now);
                });

                // Kondisi 2: melewati batas toleransi sejak waktu_mulai (default 2 jam)
                $query->orWhere(function ($q) use ($toleranceThreshold) {
                    $q->whereNotNull('waktu_mulai')
                        ->where('waktu_mulai', '<=', $toleranceThreshold);
                });

                // Kondisi 3: inactive terlalu lama (last_activity_at <= threshold)
                $query->orWhere(function ($q) use ($inactivityThreshold) {
                    $q->where('is_paused', false)
                        ->whereNotNull('last_activity_at')
                        ->where('last_activity_at', '<=', $inactivityThreshold);
                });
            })
            ->get();

        $finalizedCount = 0;

        foreach ($candidates as $peserta) {
            $durasiUjian = (int) ($peserta->ujian?->durasi_ujian ?? 0);
            $effectiveWindowMinutes = max($toleranceMinutes, $durasiUjian);

            $deadlineByStart = $peserta->waktu_mulai?->copy()->addMinutes($effectiveWindowMinutes);
            $normalDeadlinePassed = ! $peserta->is_paused
                && $peserta->batas_waktu !== null
                && $peserta->batas_waktu->lte($now);
            $tolerancePassed = $deadlineByStart !== null && $deadlineByStart->lte($now);
            $inactivityPassed = ! $peserta->is_paused
                && $peserta->last_activity_at !== null
                && $peserta->last_activity_at->lte($inactivityThreshold);

            if (! $normalDeadlinePassed && ! $tolerancePassed && ! $inactivityPassed) {
                continue;
            }

            // Pilih waktu_selesai yang realistis (tidak melampaui waktu batas/toleransi jika server sempat mati lama)
            $waktuSelesai = $now;
            if ($normalDeadlinePassed && $peserta->batas_waktu->lt($now)) {
                $waktuSelesai = $peserta->batas_waktu;
            } elseif ($tolerancePassed && $deadlineByStart->lt($now)) {
                $waktuSelesai = $deadlineByStart;
            }

            $peserta->forceFill([
                'auto_submitted' => true,
                'is_paused' => false,
                'waktu_selesai' => $peserta->waktu_selesai ?? $waktuSelesai,
            ])->save();

            $this->submit($peserta);

            if ($peserta->peserta_offline_id) {
                DB::table('offline_participant_sessions')
                    ->where('peserta_offline_id', $peserta->peserta_offline_id)
                    ->where('ujian_id', $peserta->ujian_id)
                    ->where('status', '!=', 'logout')
                    ->update([
                        'status' => 'logout',
                        'logout_at' => $now,
                        'logout_reason' => 'Otomatis selesai (melewati batas waktu / toleransi ujian)',
                        'updated_at' => $now,
                    ]);
            }

            $finalizedCount++;
        }

        return $finalizedCount;
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createAttempt(Ujian $ujian, ?int $userId, array $attributes): UjianPeserta
    {
        return $ujian->peserta()->create(array_merge([
            'user_id' => $userId,
            'status' => 'sedang_ujian',
            'waktu_mulai' => now(),
            'last_activity_at' => now(),
        ], $attributes));
    }

    private function offlineDeadline(Ujian $ujian): ?\Illuminate\Support\Carbon
    {
        if (! $ujian->durasi_ujian) {
            return null;
        }

        return now()->addMinutes($ujian->durasi_ujian);
    }

    private function lockActiveSubscription(Ujian $ujian, int $userId): PesertaLangganan
    {
        $paketIds = $ujian->pakets()->pluck('panritta_paket.id')->all();

        $langganan = PesertaLangganan::query()
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->when($paketIds !== [], fn ($query) => $query->whereIn('paket_id', $paketIds))
            ->lockForUpdate()
            ->first();

        if (! $langganan) {
            throw ValidationException::withMessages([
                'langganan' => 'Anda tidak memiliki langganan aktif untuk ujian ini.',
            ]);
        }

        return $langganan;
    }
}
