<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginPesertaOfflineRequest;
use App\Models\OfflineParticipantSession;
use App\Models\PesertaOffline;
use App\Models\Ujian;
use App\Models\UjianPeserta;
use App\Services\Ujian\AttemptService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * CONTROLLER: OfflinePortalController (P5-T6 revised + monitoring)
 * ====================================
 * New flow: login → daftar ujian → ikuti ujian (dengan attendance check)
 * With multi-device prevention & pengawas monitoring support.
 */
class OfflinePortalController extends Controller
{
    public function __construct(
        private readonly AttemptService $attemptService
    ) {}

    public function index(): View
    {
        return view('peserta.ujian.offline.portal');
    }

    public function login(LoginPesertaOfflineRequest $request): RedirectResponse
    {
        $peserta = PesertaOffline::where('nomor_peserta', $request->nomor_peserta)
            ->first();

        if (! $peserta || ! Hash::check($request->kode_akses, $peserta->kode_akses)) {
            throw ValidationException::withMessages([
                'kode_akses' => 'Nomor peserta atau kode akses salah.',
            ]);
        }

        // Cek apakah peserta di-blokir
        if ($peserta->is_blocked) {
            throw ValidationException::withMessages([
                'kode_akses' => 'Akun Anda telah diblokir. Alasan: '.($peserta->blocked_reason ?? 'Tidak dijelaskan'),
            ]);
        }

        // Force logout any existing active sessions (anti multi-device)
        OfflineParticipantSession::where('peserta_offline_id', $peserta->id)
            ->whereIn('status', ['logged_in', 'sedang_ujian'])
            ->update([
                'status' => 'logout',
                'logout_at' => now(),
                'logout_reason' => 'Login dari perangkat lain',
            ]);

        // Create new session
        $sessionToken = Str::random(64);
        OfflineParticipantSession::create([
            'peserta_offline_id' => $peserta->id,
            'ujian_id' => null,
            'session_token' => $sessionToken,
            'status' => 'logged_in',
            'device_info' => [
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ],
            'login_at' => now(),
            'last_activity_at' => now(),
        ]);

        $request->session()->put('offline_peserta_id', $peserta->id);
        $request->session()->put('offline_session_token', $sessionToken);

        return redirect()->route('peserta.offline.exams');
    }

    public function exams(Request $request): View
    {
        app(\App\Services\Ujian\AttemptService::class)->autoSubmitExpired();

        $pesertaId = $request->session()->get('offline_peserta_id');

        if (! $pesertaId) {
            abort(403);
        }

        $peserta = PesertaOffline::with(['ujianPeserta', 'ujians'])->findOrFail($pesertaId);

        // Get ujian offline yang peserta terdaftar di dalamnya.
        // Rentang akses: tanggal_ujian <= now() <= batas_keterlambatan
        // Jika batas_keterlambatan null, fallback ke tanggal_ujian + durasi.
        $now = now();

        $enrolledUjianIds = $peserta->ujians->pluck('id')->all();
        if ($peserta->ujian_id && ! in_array($peserta->ujian_id, $enrolledUjianIds, true)) {
            $enrolledUjianIds[] = $peserta->ujian_id;
        }

        $ujians = Ujian::whereIn('id', $enrolledUjianIds)
            ->where('tipe_ujian', 'offline_kelas')
            ->where('status', 'aktif')
            ->where(function ($query) use ($now) {
                // tanggal_ujian harus sudah dimulai (atau null = tidak dibatasi)
                $query->whereNull('tanggal_ujian')
                    ->orWhere('tanggal_ujian', '<=', $now);
            })
            ->where(function ($query) use ($now) {
                // belum lewat batas_keterlambatan (atau null = tidak dibatasi)
                $query->whereNull('batas_keterlambatan')
                    ->orWhere('batas_keterlambatan', '>=', $now);
            })
            ->orderBy('tanggal_ujian', 'asc')
            ->get();

        return view('peserta.ujian.offline.exams', compact('ujians', 'peserta'));
    }

    public function start(Request $request, Ujian $ujian): RedirectResponse
    {
        $pesertaId = $request->session()->get('offline_peserta_id');
        $sessionToken = $request->session()->get('offline_session_token');

        if (! $pesertaId || ! $sessionToken) {
            abort(403);
        }

        $peserta = PesertaOffline::with('ujians')->findOrFail($pesertaId);

        // Validasi 1: Ujian harus aktif
        if ($ujian->status !== 'aktif') {
            abort(403, 'Ujian belum diaktifkan.');
        }

        // Validasi 2: Ujian harus dalam rentang akses (tanggal_ujian s/d batas_keterlambatan)
        $now = now();
        if ($ujian->tanggal_ujian && $ujian->tanggal_ujian->greaterThan($now)) {
            abort(403, 'Ujian belum dimulai.');
        }
        if ($ujian->batas_keterlambatan && $ujian->batas_keterlambatan->lessThan($now)) {
            abort(403, 'Ujian ini sudah berakhir (lewat batas keterlambatan).');
        }

        // Validasi 3: Peserta harus terdaftar di ujian ini (baik via pivot atau legacy column)
        $pivot = $peserta->ujians->firstWhere('id', $ujian->id)?->pivot;
        $isEnrolled = $pivot !== null || $peserta->ujian_id === $ujian->id;
        if (! $isEnrolled) {
            abort(403, 'Anda tidak terdaftar di ujian ini.');
        }

        // Validasi 4: Peserta harus diaktifkan oleh admin/pengawas (is_active = true pada ujian ini)
        $isActive = $pivot ? (bool) $pivot->is_active : (bool) $peserta->is_active;
        if (! $isActive) {
            abort(403, 'Anda belum diaktifkan oleh admin. Silakan hubungi pengawas untuk aktivasi.');
        }

        // Validasi 5: Token Ujian
        $inputToken = trim((string) $request->input('token'));
        if (empty($inputToken)) {
            return back()->with('error', 'Token ujian wajib diisi. Silakan minta token kepada pengawas ujian.');
        }

        if (! empty($ujian->token_ujian) && ! hash_equals(strtoupper($ujian->token_ujian), strtoupper($inputToken))) {
            return back()->with('error', 'Token ujian yang Anda masukkan salah. Silakan periksa kembali atau tanyakan kepada pengawas.');
        }

        // Cek apakah ada attempt untuk ujian ini
        $attempt = null;
        if ($pivot && $pivot->ujian_peserta_id) {
            $attempt = UjianPeserta::find($pivot->ujian_peserta_id);
        }
        if (! $attempt) {
            $attempt = UjianPeserta::where('ujian_id', $ujian->id)
                ->where('peserta_offline_id', $peserta->id)
                ->latest('id')
                ->first();
        }
        if (! $attempt && $peserta->ujian_id === $ujian->id) {
            $attempt = $peserta->ujianPeserta;
        }

        if ($attempt && $attempt->is_paused) {
            $attempt->update(['is_paused' => false]);
        } elseif ($attempt && $attempt->status === 'selesai') {
            // Ini adalah ujian ulang (attempt ke-2 dan seterusnya), acak soal per sub-indikator
            $soalOrder = app(\App\Services\RandomSoalService::class)->generateSoalOrderForUjian($ujian);

            $attempt = UjianPeserta::create([
                'ujian_id' => $ujian->id,
                'user_id' => null,
                'peserta_offline_id' => $peserta->id,
                'status' => 'sedang_ujian',
                'waktu_mulai' => now(),
                'last_activity_at' => now(),
                'batas_waktu' => now()->addMinutes($ujian->durasi_ujian ?? 90),
                'soal_order' => ! empty($soalOrder) ? $soalOrder : null,
            ]);

            // Sync ke pivot
            if ($peserta->ujians()->where('panritta_ujian.id', $ujian->id)->exists()) {
                $peserta->ujians()->updateExistingPivot($ujian->id, [
                    'ujian_peserta_id' => $attempt->id,
                ]);
            }

            // Sync legacy column
            $peserta->update([
                'ujian_id' => $ujian->id,
                'ujian_peserta_id' => $attempt->id,
                'is_active' => true,
            ]);
        } elseif (! $attempt) {
            $soalOrder = null;
            if ($ujian->acak_soal) {
                $soalOrder = app(\App\Services\RandomSoalService::class)->generateSoalOrderForUjian($ujian);
            }

            $attempt = UjianPeserta::create([
                'ujian_id' => $ujian->id,
                'user_id' => null,
                'peserta_offline_id' => $peserta->id,
                'status' => 'sedang_ujian',
                'waktu_mulai' => now(),
                'last_activity_at' => now(),
                'batas_waktu' => now()->addMinutes($ujian->durasi_ujian ?? 90),
                'soal_order' => ! empty($soalOrder) ? $soalOrder : null,
            ]);

            // Sync ke pivot
            if ($peserta->ujians()->where('panritta_ujian.id', $ujian->id)->exists()) {
                $peserta->ujians()->updateExistingPivot($ujian->id, [
                    'ujian_peserta_id' => $attempt->id,
                ]);
            }

            // Sync legacy column jika belum ada atau sesuai
            if ($peserta->ujian_id === $ujian->id || ! $peserta->ujian_id) {
                $peserta->update([
                    'ujian_id' => $ujian->id,
                    'ujian_peserta_id' => $attempt->id,
                    'is_active' => true,
                ]);
            }
        }

        // Update session status: peserta sekarang sedang ujian
        OfflineParticipantSession::where('session_token', $sessionToken)
            ->update([
                'ujian_id' => $ujian->id,
                'status' => 'sedang_ujian',
                'last_activity_at' => now(),
            ]);

        $request->session()->put([
            'offline_ujian_id' => $ujian->id,
            'offline_attempt_id' => $attempt->id,
        ]);

        return redirect()->route('peserta.ujian.kerjakan', $ujian->id);
    }

    public function logout(Request $request): RedirectResponse
    {
        $sessionToken = $request->session()->get('offline_session_token');

        // Update session status di database
        if ($sessionToken) {
            OfflineParticipantSession::where('session_token', $sessionToken)
                ->update([
                    'status' => 'logout',
                    'logout_at' => now(),
                    'logout_reason' => 'Logout oleh peserta',
                ]);
        }

        $request->session()->forget([
            'offline_peserta_id',
            'offline_session_token',
            'offline_ujian_id',
            'offline_attempt_id',
        ]);

        return redirect()->route('home')
            ->with('success', 'Anda telah logout.');
    }
}
