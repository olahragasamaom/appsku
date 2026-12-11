@extends($layout ?? 'superadmin.layouts.app')

@section('title', 'Riwayat Pengerjaan - ' . ($identity['nama'] ?? 'Peserta'))

@section('breadcrumb')
    <a href="{{ route($routePrefix . '.hasil-ujian.index') }}" class="text-secondary-500 hover:text-secondary-700">Hasil Ujian</a>
    <span class="mx-2 text-secondary-400">/</span>
    <a href="{{ route($routePrefix . '.hasil-ujian.show', $ujian) }}" class="text-secondary-500 hover:text-secondary-700">{{ $ujian->nama_ujian }}</a>
    <span class="mx-2 text-secondary-400">/</span>
    @if($routePrefix === 'superadmin')
        <a href="{{ route('superadmin.hasil-ujian.final-score', $ujian) }}" class="text-secondary-500 hover:text-secondary-700">Skor Akhir</a>
        <span class="mx-2 text-secondary-400">/</span>
    @endif
    <span class="text-secondary-900 font-medium">Riwayat Peserta</span>
@endsection

@section('header')
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h2 class="font-semibold text-xl text-secondary-800">Riwayat Hasil Ujian Peserta</h2>
            <p class="text-sm text-secondary-500">{{ $ujian->nama_ujian }}</p>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            @if(count($attempts) > 0)
                <form action="{{ route($routePrefix . '.hasil-ujian.peserta-reset', ['ujian' => $ujian, 'peserta' => $peserta->id]) }}"
                      method="POST"
                      class="inline"
                      onsubmit="return confirm('Reset SEMUA riwayat & nilai ujian {{ addslashes($identity['nama'] ?? 'peserta') }} pada ujian ini menjadi nol / belum mengerjakan?')">
                    @csrf
                    <input type="hidden" name="scope" value="all">
                    <input type="hidden" name="redirect_to" value="riwayat">
                    <button type="submit"
                            class="btn btn-sm inline-flex items-center gap-1.5"
                            style="background-color: #fff1f2; color: #be123c; border: 1px solid #fecdd3;">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Reset Semua Hasil
                    </button>
                </form>
            @endif
            <a href="{{ route($routePrefix . '.hasil-ujian.peserta-riwayat-pdf', ['ujian' => $ujian, 'peserta' => $peserta->id]) }}"
               target="_blank"
               class="btn btn-primary btn-sm inline-flex items-center gap-1.5">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                Cetak PDF Rangkuman
            </a>
            <a href="{{ route($routePrefix === 'superadmin' ? 'superadmin.hasil-ujian.final-score' : 'pengawas.hasil-ujian.show', $ujian) }}"
               class="btn btn-secondary btn-sm">
                &larr; Kembali ke Peringkat
            </a>
        </div>
    </div>
@endsection

@section('content')
    <div class="max-w-5xl mx-auto">
        {{-- Card Identitas Peserta & Peringkat Tes Pertama --}}
        <div class="card">
            <div class="card-body flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 flex-wrap mb-1">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold {{ $identity['tipe'] === 'offline' ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-primary-50 text-primary-700 border border-primary-200' }}">
                            {{ $identity['tipe'] === 'offline' ? 'Peserta Offline' : 'Peserta Online' }}
                        </span>
                        <span class="text-xs font-mono text-secondary-500">{{ $identity['nomor'] }}</span>
                    </div>
                    <h1 class="text-2xl font-bold text-slate-800">{{ $identity['nama'] }}</h1>
                    <p class="text-sm text-slate-500 mt-0.5">{{ $ujian->nama_ujian }} &middot; {{ count($attempts) }} Percobaan</p>
                </div>

                @if(isset($firstAttemptRanking) && $firstAttemptRanking['rank'] !== null)
                    <div class="flex items-center gap-3 px-4 py-3 rounded-xl border border-primary-200 bg-primary-50/70 flex-shrink-0">
                        <div class="w-12 h-12 rounded-xl flex items-center justify-center font-extrabold text-xl text-white shadow-sm"
                             style="background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);">
                            #{{ $firstAttemptRanking['rank'] }}
                        </div>
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-wider text-primary-700">Peringkat Tes Pertama</p>
                            <p class="text-sm font-bold text-slate-800">
                                Peringkat #{{ $firstAttemptRanking['rank'] }}
                                <span class="font-normal text-slate-500">dari {{ $firstAttemptRanking['total'] }} peserta</span>
                            </p>
                            <p class="text-[11px] text-slate-500">Diambil dari hasil Ujian ke-1</p>
                        </div>
                    </div>
                @else
                    <div class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-right flex-shrink-0">
                        <p class="text-xs font-semibold text-slate-500">Peringkat Tes Pertama</p>
                        <p class="text-sm font-bold text-slate-700">Belum tersedia</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- Daftar Riwayat Percobaan (Urut ASC Ujian ke-1 dst) --}}
        @if(count($attempts) > 0)
            <div class="card mt-6">
                <div class="card-body">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-base font-bold text-slate-800">Daftar Percobaan Ujian</h3>
                        <span class="text-xs text-slate-500">Diurutkan dari percobaan pertama</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200">
                                    <th class="text-left py-3 px-4 font-semibold text-slate-700">Percobaan</th>
                                    <th class="text-left py-3 px-4 font-semibold text-slate-700">Jam Ujian &amp; Durasi</th>
                                    <th class="text-center py-3 px-4 font-semibold text-slate-700">Nilai Akhir</th>
                                    <th class="text-center py-3 px-4 font-semibold text-slate-700">Kelulusan</th>
                                    <th class="text-center py-3 px-4 font-semibold text-slate-700">Status</th>
                                    <th class="text-center py-3 px-4 font-semibold text-slate-700">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($attempts as $index => $attempt)
                                    @php
                                        $noPercobaan = $attempt->attempt_number ?? ($index + 1);
                                        $isLulusAttempt = $attempt->computed_lulus;
                                    @endphp
                                    <tr class="border-b border-slate-100 hover:bg-slate-50">
                                        <td class="py-3.5 px-4">
                                            <div class="flex items-center gap-2.5">
                                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-100 text-primary-600 font-semibold text-sm">
                                                    {{ $noPercobaan }}
                                                </span>
                                                <span class="font-medium text-slate-800">Ujian ke-{{ $noPercobaan }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3.5 px-4 text-slate-600">
                                            <span class="block text-slate-800 font-medium">{{ $attempt->jam_ujian ?? ($attempt->waktu_mulai?->format('d M Y H:i') ?? '-') }}</span>
                                            @if(!empty($attempt->durasi_pengerjaan) && $attempt->durasi_pengerjaan !== '-')
                                                <span class="block text-xs text-slate-500">Durasi: {{ $attempt->durasi_pengerjaan }}</span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-center">
                                            <span class="text-lg font-bold {{ $isLulusAttempt ? 'text-success-600' : 'text-danger-600' }}">
                                                {{ number_format((float) ($attempt->total_nilai ?? 0), 2) }}
                                            </span>
                                        </td>
                                        <td class="py-3.5 px-4 text-center">
                                            @if($isLulusAttempt === true)
                                                <x-badge type="success">✓ Lulus</x-badge>
                                            @elseif($isLulusAttempt === false)
                                                <x-badge type="danger">✕ Tidak Lulus</x-badge>
                                            @else
                                                <x-badge type="secondary">-</x-badge>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-center">
                                            @if($attempt->status === 'selesai')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-success-100 text-success-800">
                                                    Selesai
                                                </span>
                                            @elseif($attempt->status === 'sedang_ujian')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800">
                                                    Sedang Ujian
                                                </span>
                                            @else
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-800">
                                                    {{ ucfirst($attempt->status) }}
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3.5 px-4 text-center">
                                            @if($attempt->status === 'selesai')
                                                <div class="flex items-center justify-center gap-2 flex-wrap">
                                                    <a title="Detail Poin Ujian ke-{{ $noPercobaan }}" href="{{ route($routePrefix . '.hasil-ujian.peserta-hasil', ['ujian' => $ujian, 'peserta' => $attempt->id]) }}"
                                                       class="btn btn-primary btn-sm inline-flex items-center gap-1.5">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                        </svg>
                                                    </a>
                                                    <a title="Review Jawaban Ujian ke-{{ $noPercobaan }}" href="{{ route($routePrefix . '.hasil-ujian.review-peserta', ['ujian' => $ujian, 'peserta' => $attempt->id]) }}"
                                                       class="btn btn-secondary btn-sm inline-flex items-center gap-1.5">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                        </svg>
                                                    </a>
                                                    <a title="Cetak Laporan PDF Ujian ke-{{ $noPercobaan }}" href="{{ route($routePrefix . '.hasil-ujian.peserta-hasil-pdf', ['ujian' => $ujian, 'peserta' => $attempt->id]) }}"
                                                       target="_blank"
                                                       class="btn btn-secondary btn-sm inline-flex items-center gap-1.5">
                                                        <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                                        </svg>
                                                    </a>
                                                    <form action="{{ route($routePrefix . '.hasil-ujian.peserta-reset', ['ujian' => $ujian, 'peserta' => $attempt->id]) }}"
                                                          method="POST"
                                                          class="inline"
                                                          onsubmit="return confirm('Hapus / reset hasil Ujian ke-{{ $noPercobaan }} ini? Nilai dan jawaban pada percobaan ini akan dihapus.')">
                                                        @csrf
                                                        <input type="hidden" name="scope" value="attempt">
                                                        <input type="hidden" name="redirect_to" value="riwayat">
                                                        <button type="submit"
                                                                title="Reset / Hapus Ujian ke-{{ $noPercobaan }}"
                                                                class="btn btn-sm inline-flex items-center gap-1"
                                                                style="background-color: #fff1f2; color: #be123c; border: 1px solid #fecdd3;">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            @else
                                                <form action="{{ route($routePrefix . '.hasil-ujian.peserta-reset', ['ujian' => $ujian, 'peserta' => $attempt->id]) }}"
                                                      method="POST"
                                                      class="inline"
                                                      onsubmit="return confirm('Hapus / reset percobaan Ujian ke-{{ $noPercobaan }} ini?')">
                                                    @csrf
                                                    <input type="hidden" name="scope" value="attempt">
                                                    <input type="hidden" name="redirect_to" value="riwayat">
                                                    <button type="submit"
                                                            title="Reset / Hapus Ujian ke-{{ $noPercobaan }}"
                                                            class="btn btn-sm inline-flex items-center gap-1"
                                                            style="background-color: #fff1f2; color: #be123c; border: 1px solid #fecdd3;">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                        Reset
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            @if(count($attempts) > 1)
                <div class="card mt-6">
                    <div class="card-body">
                        <h2 class="text-lg font-bold text-slate-800 mb-4">Grafik Perkembangan Nilai</h2>
                        <div style="position: relative; height: 300px;">
                            <canvas id="progressChart"></canvas>
                        </div>
                    </div>
                </div>

                @php
                    $chartAttempts = $attempts->values()->map(fn ($a, $i) => [
                        'attempt' => 'Ujian ke-' . ($a->attempt_number ?? ($i + 1)),
                        'nilai' => (float) ($a->total_nilai ?? 0),
                    ])->all();
                @endphp
                @push('scripts')
                    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                    <script>
                        document.addEventListener('DOMContentLoaded', () => {
                            const canvas = document.getElementById('progressChart');
                            if (!canvas || typeof Chart === 'undefined') return;
                            const attempts = {{ Js::from($chartAttempts) }};
                            new Chart(canvas.getContext('2d'), {
                                type: 'line',
                                data: {
                                    labels: attempts.map(a => a.attempt),
                                    datasets: [{
                                        label: 'Nilai Ujian',
                                        data: attempts.map(a => a.nilai),
                                        borderColor: '#3b82f6',
                                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                                        borderWidth: 2,
                                        fill: true,
                                        tension: 0.4,
                                        pointRadius: 5,
                                        pointBackgroundColor: '#3b82f6',
                                        pointBorderColor: '#fff',
                                        pointBorderWidth: 2,
                                    }]
                                },
                                options: {
                                    responsive: true,
                                    maintainAspectRatio: false,
                                    scales: { y: { beginAtZero: true } }
                                }
                            });
                        });
                    </script>
                @endpush
            @endif
        @else
            <div class="card mt-6">
                <div class="card-body text-center py-12">
                    <p class="text-slate-600">Belum ada riwayat pengerjaan ujian.</p>
                </div>
            </div>
        @endif
    </div>
@endsection
