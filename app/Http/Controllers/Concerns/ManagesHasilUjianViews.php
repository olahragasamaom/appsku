<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Models\UjianSoal;
use App\Services\RandomSoalService;
use App\Services\Ujian\AttemptService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

trait ManagesHasilUjianViews
{
    /**
     * Finalisasi otomatis attempt `sedang_ujian` yang telah melewati batas waktu
     * maupun batas toleransi 2 jam setelah mulai ujian.
     */
    protected function autoFinalizeExpired(?Ujian $ujian = null): int
    {
        return app(AttemptService::class)->autoSubmitExpired($ujian);
    }

    /**
     * Identitas peserta (online atau offline) untuk tampilan hasil ujian.
     *
     * @return array{nama: string, nomor: string, tipe: string, kelas: string}
     */
    protected function resolvePesertaIdentity(UjianPeserta $peserta): array
    {
        $peserta->loadMissing('user', 'pesertaOffline.kelas');

        return [
            'nama' => $peserta->user?->name ?? $peserta->pesertaOffline?->nama_peserta ?? '-',
            'nomor' => $peserta->user?->username ?? $peserta->user?->email ?? $peserta->pesertaOffline?->nomor_peserta ?? '-',
            'tipe' => $peserta->peserta_offline_id ? 'offline' : 'online',
            'kelas' => $peserta->pesertaOffline?->kelas?->nama_kelas ?? $peserta->pesertaOffline?->nama_kelas ?? '-',
        ];
    }

    /**
     * Format rentang jam pelaksanaan ujian (mis. "26 Nov 2026, 13:13 - 14:45 WIB").
     */
    protected function formatJamUjian(UjianPeserta $attempt): string
    {
        if (! $attempt->waktu_mulai) {
            return '-';
        }

        $mulai = $attempt->waktu_mulai->format('d M Y, H:i');

        if (! $attempt->waktu_selesai) {
            return $mulai . ' WIB';
        }

        $selesai = $attempt->waktu_selesai->isSameDay($attempt->waktu_mulai)
            ? $attempt->waktu_selesai->format('H:i')
            : $attempt->waktu_selesai->format('d M Y, H:i');

        return $mulai . ' - ' . $selesai . ' WIB';
    }

    /**
     * Hitung dan format lama pengerjaan ujian dalam bahasa Indonesia.
     */
    protected function formatDurasiPengerjaan(UjianPeserta $attempt): string
    {
        if (! $attempt->waktu_mulai || ! $attempt->waktu_selesai) {
            return '-';
        }

        $totalSeconds = (int) max(0, $attempt->waktu_mulai->diffInSeconds($attempt->waktu_selesai, false));
        $hours = intdiv($totalSeconds, 3600);
        $minutes = intdiv($totalSeconds % 3600, 60);
        $seconds = $totalSeconds % 60;

        $parts = [];
        if ($hours > 0) {
            $parts[] = $hours . ' jam';
        }
        if ($minutes > 0) {
            $parts[] = $minutes . ' menit';
        }
        if ($seconds > 0 || empty($parts)) {
            $parts[] = $seconds . ' detik';
        }

        return implode(' ', $parts);
    }

    /**
     * Kunci unik peserta dalam satu ujian agar riwayat tidak tercampur.
     */
    protected function participantKey(UjianPeserta $peserta): string
    {
        if ($peserta->peserta_offline_id) {
            return 'offline:' . $peserta->peserta_offline_id;
        }

        if ($peserta->user_id) {
            return 'online:' . $peserta->user_id;
        }

        return 'attempt:' . $peserta->id;
    }

    /**
     * Evaluasi status kelulusan aktual berdasarkan passing grade tiap sub-jenis ujian.
     */
    protected function computeAttemptLulus(UjianPeserta $attempt): bool
    {
        $breakdown = $this->scoring->breakdownPerSubJenis($attempt);

        if (empty($breakdown)) {
            return (bool) $attempt->lulus;
        }

        $hasFailed = collect($breakdown)->contains(fn (array $row): bool => $row['lulus'] === false);
        $allPassed = collect($breakdown)->every(fn (array $row): bool => $row['lulus'] === true);

        return $allPassed && ! $hasFailed;
    }

    /**
     * Daftar peringkat berdasarkan percobaan PERTAMA tiap peserta, dilengkapi jumlah percobaan dan kelulusan aktual.
     */
    protected function buildFirstAttemptRanking(Ujian $ujian): Collection
    {
        $firstAttempts = $this->scoring->rankFirstAttemptOnly($ujian);

        if ($firstAttempts->isEmpty()) {
            return collect();
        }

        $models = UjianPeserta::with(['user', 'pesertaOffline'])
            ->whereIn('id', $firstAttempts->pluck('id'))
            ->get()
            ->keyBy('id');

        $attemptCounts = $ujian->peserta()
            ->where('status', 'selesai')
            ->get(['id', 'user_id', 'peserta_offline_id'])
            ->groupBy(fn (UjianPeserta $row): string => $this->participantKey($row))
            ->map->count();

        return $firstAttempts->map(function (object $row) use ($models, $attemptCounts): ?UjianPeserta {
            $model = $models->get((int) $row->id);
            if (! $model) {
                return null;
            }

            $model->attempt_count = $attemptCounts->get($this->participantKey($model), 1);
            $model->lulus = $this->computeAttemptLulus($model);

            return $model;
        })->filter()->values();
    }

    /**
     * Semua percobaan peserta pada ujian ini diurutkan ASC (Ujian ke-1, ke-2, dst).
     */
    protected function buildPesertaAttempts(Ujian $ujian, UjianPeserta $peserta): Collection
    {
        return $ujian->peserta()
            ->with(['user', 'pesertaOffline.kelas'])
            ->where(function ($query) use ($peserta): void {
                if ($peserta->peserta_offline_id) {
                    $query->where('peserta_offline_id', $peserta->peserta_offline_id);
                } elseif ($peserta->user_id) {
                    $query->where('user_id', $peserta->user_id);
                } else {
                    $query->where('id', $peserta->id);
                }
            })
            ->orderBy('id', 'asc')
            ->get()
            ->values()
            ->map(function (UjianPeserta $attempt, int $idx): UjianPeserta {
                $attempt->attempt_number = $idx + 1;
                $attempt->jam_ujian = $this->formatJamUjian($attempt);
                $attempt->durasi_pengerjaan = $this->formatDurasiPengerjaan($attempt);
                $attempt->computed_lulus = $attempt->status === 'selesai'
                    ? $this->computeAttemptLulus($attempt)
                    : null;

                return $attempt;
            });
    }

    /**
     * Siapkan data halaman Riwayat Percobaan peserta untuk Superadmin/Pengawas.
     *
     * @return array<string, mixed>
     */
    protected function buildPesertaRiwayatData(Ujian $ujian, UjianPeserta $peserta, string $routePrefix, string $layout): array
    {
        abort_unless($peserta->ujian_id === $ujian->id, 404);

        $peserta->load('user', 'pesertaOffline');
        $attempts = $this->buildPesertaAttempts($ujian, $peserta);

        $firstAttempt = $attempts->first();
        $firstAttemptRanking = ($firstAttempt && $firstAttempt->status === 'selesai')
            ? $this->scoring->positionOfFirstAttempt($firstAttempt)
            : ['rank' => null, 'total' => $this->scoring->rankFirstAttemptOnly($ujian)->count()];

        $identity = $this->resolvePesertaIdentity($peserta);

        return compact(
            'ujian',
            'peserta',
            'attempts',
            'firstAttemptRanking',
            'identity',
            'routePrefix',
            'layout',
        );
    }

    /**
     * Siapkan data halaman Detail Poin & Analisis Kemampuan untuk percobaan tertentu.
     *
     * @return array<string, mixed>
     */
    protected function buildDetailHasilData(Ujian $ujian, UjianPeserta $peserta, string $routePrefix, string $layout): array
    {
        abort_unless($peserta->ujian_id === $ujian->id, 404);

        $peserta->load('user', 'pesertaOffline', 'jawaban');
        $attempts = $this->buildPesertaAttempts($ujian, $peserta);
        $attemptNumber = $attempts->firstWhere('id', $peserta->id)?->attempt_number ?? 1;

        $breakdown = $this->scoring->breakdownPerJenis($peserta);
        $breakdownSubJenis = $this->scoring->breakdownPerSubJenis($peserta);
        $breakdownSubIndikator = $this->scoring->breakdownPerSubIndikator($peserta);
        $identity = $this->resolvePesertaIdentity($peserta);

        return compact(
            'ujian',
            'peserta',
            'attemptNumber',
            'breakdown',
            'breakdownSubJenis',
            'breakdownSubIndikator',
            'identity',
            'routePrefix',
            'layout',
        );
    }

    /**
     * Siapkan data halaman Review Jawaban (simulasi interaktif) untuk percobaan tertentu.
     *
     * @return array<string, mixed>
     */
    protected function buildReviewPesertaData(Ujian $ujian, UjianPeserta $peserta, string $routePrefix, string $layout): array
    {
        abort_unless($peserta->ujian_id === $ujian->id, 404);

        $peserta->load('user', 'pesertaOffline', 'jawaban');
        $attempts = $this->buildPesertaAttempts($ujian, $peserta);
        $attemptNumber = $attempts->firstWhere('id', $peserta->id)?->attempt_number ?? 1;

        $ujianSoals = $ujian->ujianSoals()
            ->with('soal.subIndikator.subJenisUjian', 'jenisUjian')
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $ujianSoals = UjianSoal::sortBySubJenisAndIndikator($ujianSoals);
        $ujianSoals = app(RandomSoalService::class)->reorderSoalsByList($ujianSoals, $peserta->soal_order);

        $jawabanMap = $peserta->jawaban->keyBy('ujian_soal_id');
        $breakdown = $this->scoring->breakdownPerJenis($peserta);
        $breakdownSubJenis = $this->scoring->breakdownPerSubJenis($peserta);
        $identity = $this->resolvePesertaIdentity($peserta);

        return compact(
            'ujian',
            'peserta',
            'attemptNumber',
            'ujianSoals',
            'jawabanMap',
            'breakdown',
            'breakdownSubJenis',
            'identity',
            'routePrefix',
            'layout',
        );
    }

    /**
     * Generate laporan PDF hasil ujian per 1 percobaan (untuk orang tua peserta).
     */
    protected function buildPesertaHasilPdfResponse(Request $request, Ujian $ujian, UjianPeserta $peserta): Response
    {
        abort_unless($peserta->ujian_id === $ujian->id, 404);

        $peserta->load('user', 'pesertaOffline.kelas', 'jawaban');
        $attempts = $this->buildPesertaAttempts($ujian, $peserta);
        $attemptNumber = $attempts->firstWhere('id', $peserta->id)?->attempt_number ?? 1;

        $firstAttempt = $attempts->first();
        $firstAttemptRanking = ($firstAttempt && $firstAttempt->status === 'selesai')
            ? $this->scoring->positionOfFirstAttempt($firstAttempt)
            : ['rank' => null, 'total' => $this->scoring->rankFirstAttemptOnly($ujian)->count()];

        $identity = $this->resolvePesertaIdentity($peserta);
        $jamUjian = $this->formatJamUjian($peserta);
        $lamaMengerjakan = $this->formatDurasiPengerjaan($peserta);

        $breakdownJenis = $this->scoring->breakdownPerJenis($peserta);
        $breakdownSubJenis = $this->scoring->breakdownPerSubJenis($peserta);
        $breakdownList = ! empty($breakdownSubJenis) ? $breakdownSubJenis : $breakdownJenis;

        $hasFailedSubJenis = collect($breakdownList)->contains(fn (array $row): bool => $row['lulus'] === false);
        $allSubJenisPassed = collect($breakdownList)->every(fn (array $row): bool => $row['lulus'] === true);
        $overallLulus = count($breakdownList) > 0 && $allSubJenisPassed && ! $hasFailedSubJenis;

        $breakdownSubIndikator = $this->scoring->breakdownPerSubIndikator($peserta);

        $totalSoal = $ujian->ujianSoals()->count();
        $dijawab = $peserta->jawaban->filter(fn ($j): bool => $j->jawaban !== null && $j->jawaban !== '')->count();
        $benar = $peserta->jawaban->filter(fn ($j): bool => (bool) $j->benar)->count();

        $ringkasanSoal = [
            'total_soal' => $totalSoal,
            'dijawab' => $dijawab,
            'kosong' => max(0, $totalSoal - $dijawab),
            'benar' => $benar,
            'salah' => max(0, $dijawab - $benar),
        ];

        $generatedAt = now()->format('d M Y, H:i') . ' WIB';

        $pdf = Pdf::loadView('superadmin.hasil-ujian.pdf-hasil', compact(
            'ujian',
            'peserta',
            'identity',
            'attemptNumber',
            'firstAttemptRanking',
            'jamUjian',
            'lamaMengerjakan',
            'breakdownList',
            'overallLulus',
            'breakdownSubIndikator',
            'ringkasanSoal',
            'generatedAt',
        ))->setPaper('a4', 'portrait');

        $filename = 'laporan-hasil-' . str($identity['nama'])->slug() . '-ujian-ke-' . $attemptNumber . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    /**
     * Generate laporan PDF rangkuman seluruh percobaan peserta pada ujian ini (untuk orang tua peserta).
     */
    protected function buildPesertaRiwayatPdfResponse(Request $request, Ujian $ujian, UjianPeserta $peserta): Response
    {
        abort_unless($peserta->ujian_id === $ujian->id, 404);

        $peserta->load('user', 'pesertaOffline.kelas');
        $attempts = $this->buildPesertaAttempts($ujian, $peserta);

        $firstAttempt = $attempts->first();
        $firstAttemptRanking = ($firstAttempt && $firstAttempt->status === 'selesai')
            ? $this->scoring->positionOfFirstAttempt($firstAttempt)
            : ['rank' => null, 'total' => $this->scoring->rankFirstAttemptOnly($ujian)->count()];

        $identity = $this->resolvePesertaIdentity($peserta);

        $subJenisHeaders = [];
        $attemptSummaries = $attempts->map(function (UjianPeserta $attempt) use (&$subJenisHeaders): array {
            $subBreakdown = $attempt->status === 'selesai'
                ? $this->scoring->breakdownPerSubJenis($attempt)
                : [];

            $subMap = [];
            foreach ($subBreakdown as $row) {
                $nama = (string) ($row['nama'] ?? '-');
                if (! in_array($nama, $subJenisHeaders, true)) {
                    $subJenisHeaders[] = $nama;
                }
                $subMap[$nama] = $row;
            }

            return [
                'attempt_number' => $attempt->attempt_number,
                'status' => $attempt->status,
                'jam_ujian' => $attempt->jam_ujian ?? $this->formatJamUjian($attempt),
                'lama_mengerjakan' => $attempt->durasi_pengerjaan ?? $this->formatDurasiPengerjaan($attempt),
                'total_nilai' => (float) ($attempt->total_nilai ?? 0),
                'lulus' => $attempt->computed_lulus,
                'sub_map' => $subMap,
            ];
        })->values();

        $selesaiAttempts = $attemptSummaries->where('status', 'selesai')->values();
        $nilaiAwal = $selesaiAttempts->first()['total_nilai'] ?? null;
        $nilaiTerakhir = $selesaiAttempts->last()['total_nilai'] ?? null;

        $rekap = [
            'total_percobaan' => $attempts->count(),
            'total_selesai' => $selesaiAttempts->count(),
            'lulus_count' => $selesaiAttempts->where('lulus', true)->count(),
            'nilai_tertinggi' => $selesaiAttempts->isNotEmpty() ? (float) $selesaiAttempts->max('total_nilai') : null,
            'nilai_terendah' => $selesaiAttempts->isNotEmpty() ? (float) $selesaiAttempts->min('total_nilai') : null,
            'rata_rata' => $selesaiAttempts->isNotEmpty() ? round((float) $selesaiAttempts->avg('total_nilai'), 2) : null,
            'nilai_awal' => $nilaiAwal,
            'nilai_terakhir' => $nilaiTerakhir,
            'selisih_nilai' => ($nilaiAwal !== null && $nilaiTerakhir !== null)
                ? round((float) $nilaiTerakhir - (float) $nilaiAwal, 2)
                : null,
        ];

        $generatedAt = now()->format('d M Y, H:i') . ' WIB';

        $pdf = Pdf::loadView('superadmin.hasil-ujian.pdf-riwayat', compact(
            'ujian',
            'peserta',
            'identity',
            'firstAttemptRanking',
            'attemptSummaries',
            'subJenisHeaders',
            'rekap',
            'generatedAt',
        ))->setPaper('a4', 'portrait');

        $filename = 'laporan-rangkuman-' . str($identity['nama'])->slug() . '-' . str($ujian->nama_ujian)->slug() . '.pdf';

        return $request->boolean('download') ? $pdf->download($filename) : $pdf->stream($filename);
    }

    /**
     * Reset hasil ujian peserta pada satu ujian (hapus semua percobaan atau 1 percobaan saja) agar kembali bersih/nol.
     */
    protected function executeResetPeserta(
        Request $request,
        Ujian $ujian,
        UjianPeserta $peserta,
        string $routePrefix
    ): RedirectResponse {
        abort_unless($peserta->ujian_id === $ujian->id, 404);

        $scope = $request->input('scope', 'all') === 'attempt' ? 'attempt' : 'all';
        $identity = $this->resolvePesertaIdentity($peserta);
        $nama = $identity['nama'];

        $pesertaOfflineId = $peserta->peserta_offline_id;
        $userId = $peserta->user_id;

        DB::transaction(function () use ($ujian, $peserta, $scope, $pesertaOfflineId, $userId): void {
            if ($scope === 'attempt') {
                $targetAttemptIds = [$peserta->id];
            } else {
                $targetAttemptIds = $ujian->peserta()
                    ->where(function ($query) use ($peserta, $pesertaOfflineId, $userId): void {
                        if ($pesertaOfflineId) {
                            $query->where('peserta_offline_id', $pesertaOfflineId);
                        } elseif ($userId) {
                            $query->where('user_id', $userId);
                        } else {
                            $query->where('id', $peserta->id);
                        }
                    })
                    ->pluck('id')
                    ->all();
            }

            if (empty($targetAttemptIds)) {
                return;
            }

            DB::table('panritta_ujian_jawaban')->whereIn('ujian_peserta_id', $targetAttemptIds)->delete();
            DB::table('panritta_ujian_peserta_kategori')->whereIn('ujian_peserta_id', $targetAttemptIds)->delete();
            DB::table('panritta_time_extensions')->whereIn('ujian_peserta_id', $targetAttemptIds)->delete();

            UjianPeserta::whereIn('id', $targetAttemptIds)->delete();

            if ($pesertaOfflineId) {
                $remainingLatestId = $ujian->peserta()
                    ->where('peserta_offline_id', $pesertaOfflineId)
                    ->max('id');

                DB::table('panritta_ujian_peserta_offline')
                    ->where('ujian_id', $ujian->id)
                    ->where('peserta_offline_id', $pesertaOfflineId)
                    ->update([
                        'ujian_peserta_id' => $remainingLatestId ?: null,
                        'updated_at' => now(),
                    ]);

                DB::table('panritta_peserta_offline')
                    ->where('id', $pesertaOfflineId)
                    ->whereIn('ujian_peserta_id', $targetAttemptIds)
                    ->update([
                        'ujian_peserta_id' => $remainingLatestId ?: null,
                        'updated_at' => now(),
                    ]);

                if (! $remainingLatestId) {
                    DB::table('offline_participant_sessions')
                        ->where('peserta_offline_id', $pesertaOfflineId)
                        ->where('ujian_id', $ujian->id)
                        ->where('status', '!=', 'logout')
                        ->update([
                            'status' => 'logout',
                            'logout_at' => now(),
                            'logout_reason' => 'Hasil ujian direset oleh admin/pengawas',
                            'updated_at' => now(),
                        ]);
                }
            }
        });

        $message = $scope === 'attempt'
            ? "Percobaan ujian milik {$nama} berhasil dihapus / direset."
            : "Hasil ujian {$nama} pada ujian ini berhasil direset ke kondisi awal (nol / belum mengerjakan).";

        if ($request->input('redirect_to') === 'riwayat') {
            $remainingLatest = $ujian->peserta()
                ->where(function ($query) use ($pesertaOfflineId, $userId): void {
                    if ($pesertaOfflineId) {
                        $query->where('peserta_offline_id', $pesertaOfflineId);
                    } elseif ($userId) {
                        $query->where('user_id', $userId);
                    }
                })
                ->latest('id')
                ->first();

            if ($remainingLatest) {
                return redirect()
                    ->route($routePrefix . '.hasil-ujian.peserta-riwayat', ['ujian' => $ujian, 'peserta' => $remainingLatest->id])
                    ->with('success', $message);
            }

            $fallbackRoute = $routePrefix === 'superadmin'
                ? 'superadmin.hasil-ujian.final-score'
                : 'pengawas.hasil-ujian.show';

            return redirect()
                ->route($fallbackRoute, $ujian)
                ->with('success', $message);
        }

        return back()->with('success', $message);
    }
}
