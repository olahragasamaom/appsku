@extends('peserta.layouts.app')

@section('title', 'Riwayat Ujian')

@section('content')
    <div class="max-w-4xl mx-auto">
        <a href="{{ session()->has('offline_peserta_id') ? route('peserta.offline.exams') : route('peserta.dashboard') }}" class="text-sm text-slate-500 hover:text-slate-700">&larr; Kembali ke Dashboard</a>

        <div class="card mt-4">
            <div class="card-body flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold text-slate-800 mb-1">{{ $ujian->nama_ujian }}</h1>
                    <p class="text-sm text-slate-500">Riwayat Semua Percobaan Ujian</p>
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
                @elseif(isset($firstAttemptRanking))
                    <div class="px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-right flex-shrink-0">
                        <p class="text-xs font-semibold text-slate-500">Peringkat Tes Pertama</p>
                        <p class="text-sm font-bold text-slate-700">Belum tersedia</p>
                    </div>
                @endif
            </div>
        </div>

        @if(count($attempts) > 0)
            @php
                $tableAttempts = $attempts;
            @endphp
            <div class="card mt-6">
                <div class="card-body">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-slate-200">
                                    <th class="text-left py-3 px-4 font-semibold text-slate-700">Percobaan</th>
                                    <th class="text-left py-3 px-4 font-semibold text-slate-700">Tanggal Mulai</th>
                                    <th class="text-center py-3 px-4 font-semibold text-slate-700">Nilai Akhir</th>
                                    <th class="text-center py-3 px-4 font-semibold text-slate-700">Status</th>
                                    <th class="text-center py-3 px-4 font-semibold text-slate-700">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tableAttempts as $index => $attempt)
                                    @php
                                        $noPercobaan = $attempt->attempt_number ?? ($index + 1);
                                    @endphp
                                    <tr class="border-b border-slate-100 hover:bg-slate-50">
                                        <td class="py-3 px-4">
                                            <div class="flex items-center gap-2.5">
                                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-primary-100 text-primary-600 font-semibold text-sm">
                                                    {{ $noPercobaan }}
                                                </span>
                                                <span class="font-medium text-slate-700">Ujian ke-{{ $noPercobaan }}</span>
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-slate-600">
                                            {{ $attempt->waktu_mulai?->format('d M Y H:i') ?? '-' }}
                                        </td>
                                        <td class="py-3 px-4 text-center">
                                            <span class="text-lg font-bold {{ $attempt->total_nilai >= 60 ? 'text-success-600' : 'text-danger-600' }}">
                                                {{ $attempt->total_nilai ?? 0 }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-4 text-center">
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
                                        <td class="py-3 px-4 text-center">
                                            @if($attempt->status === 'selesai')
                                                <div class="flex items-center justify-center gap-2 flex-wrap">
                                                    <a href="{{ route('peserta.ujian.hasil', [$ujian, 'attempt' => $attempt->id]) }}"
                                                       class="btn btn-primary btn-sm inline-flex items-center gap-1.5">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                        </svg>
                                                        Detail
                                                    </a>
                                                    @if($ujian->tampilkan_hasil)
                                                        <a href="{{ route('peserta.ujian.pembahasan', [$ujian, 'attempt' => $attempt->id]) }}"
                                                           class="btn btn-secondary btn-sm inline-flex items-center gap-1.5">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                                                            </svg>
                                                            Pembahasan
                                                        </a>
                                                    @endif
                                                </div>
                                            @elseif($attempt->status === 'sedang_ujian')
                                                <a href="{{ route('peserta.ujian.kerjakan', $ujian) }}"
                                                   class="btn btn-secondary btn-sm">
                                                    Lanjutkan
                                                </a>
                                            @else
                                                <span class="text-slate-400 text-sm">-</span>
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
                <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
                <script>
                    const attempts = {{ Js::from($chartAttempts) }};

                    const ctx = document.getElementById('progressChart').getContext('2d');
                    new Chart(ctx, {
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
                            plugins: {
                                legend: {
                                    display: true,
                                    labels: { font: { size: 12 } }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true
                                }
                            }
                        }
                    });
                </script>
            @endif
        @else
            <div class="card mt-6">
                <div class="card-body text-center py-12">
                    <p class="text-slate-600">Belum ada riwayat ujian.</p>
                </div>
            </div>
        @endif
    </div>
@endsection
