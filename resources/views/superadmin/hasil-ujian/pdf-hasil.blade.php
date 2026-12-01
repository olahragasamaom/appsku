<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Hasil Ujian - {{ $identity['nama'] }}</title>
    <style>
        @page { margin: 16mm 16mm 18mm 16mm; }
        * { font-family: DejaVu Sans, sans-serif; box-sizing: border-box; }
        body { font-size: 10.5px; color: #1e293b; line-height: 1.45; margin: 0; }

        .header-box {
            border-bottom: 2.5px solid #1e3a8a;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-title { font-size: 15px; font-weight: bold; color: #1e3a8a; margin: 0; letter-spacing: 0.3px; }
        .header-subtitle { font-size: 10px; color: #475569; margin: 2px 0 0; }
        .doc-badge {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
        }

        .greeting {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3.5px solid #2563eb;
            padding: 8px 10px;
            margin-bottom: 12px;
            font-size: 9.5px;
            color: #334155;
        }

        .section-title {
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            border-left: 3px solid #1e3a8a;
            padding-left: 7px;
            margin: 14px 0 7px;
        }

        table.info-table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.info-table td {
            padding: 4px 6px;
            vertical-align: top;
            border-bottom: 1px solid #f1f5f9;
            font-size: 10px;
        }
        table.info-table td.label { width: 18%; color: #64748b; font-weight: bold; }
        table.info-table td.sep { width: 2%; color: #94a3b8; }
        table.info-table td.val { width: 30%; color: #0f172a; }

        table.summary-strip { width: 100%; border-collapse: collapse; margin: 10px 0 12px; }
        table.summary-strip td {
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 8px 10px;
            text-align: center;
            width: 25%;
        }
        .sum-label { font-size: 8.5px; color: #64748b; text-transform: uppercase; display: block; margin-bottom: 3px; }
        .sum-val { font-size: 15px; font-weight: bold; color: #0f172a; }
        .sum-sub { font-size: 8.5px; color: #64748b; display: block; margin-top: 2px; }

        .status-lulus { color: #15803d; font-weight: bold; }
        .status-tidak { color: #b91c1c; font-weight: bold; }
        .badge-pass {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: bold;
        }
        .badge-fail {
            display: inline-block;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: bold;
        }
        .badge-warn {
            display: inline-block;
            background: #fef3c7;
            color: #92400e;
            border: 1px solid #fde68a;
            padding: 2px 7px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: bold;
        }

        table.data-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data-table th, table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 5.5px 7px;
            font-size: 9.5px;
        }
        table.data-table th {
            background: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            font-size: 9px;
        }
        table.data-table tr:nth-child(even) td { background: #f8fafc; }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }

        .priority-box {
            margin-top: 10px;
            border: 1px solid #fecdd3;
            background: #fff1f2;
            padding: 8px 10px;
            font-size: 9.5px;
        }
        .priority-title { font-weight: bold; color: #9f1239; margin-bottom: 4px; }

        table.sign-table { width: 100%; border-collapse: collapse; margin-top: 18px; page-break-inside: avoid; }
        table.sign-table td { width: 50%; vertical-align: top; font-size: 9.5px; color: #334155; }
        .sign-space { height: 48px; }
        .footer-note {
            margin-top: 12px;
            border-top: 1px solid #e2e8f0;
            padding-top: 6px;
            font-size: 8.5px;
            color: #64748b;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header-box">
        <table class="header-table">
            <tr>
                <td>
                    <p class="header-title">LAPORAN HASIL EVALUASI UJIAN PESERTA</p>
                    <p class="header-subtitle">LKP Panritta &middot; Laporan Resmi untuk Orang Tua / Wali Peserta</p>
                </td>
                <td style="text-align: right; vertical-align: top;">
                    <span class="doc-badge">LAPORAN UJIAN KE-{{ $attemptNumber }}</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="greeting">
        Kepada Yth. <strong>Bapak/Ibu Orang Tua / Wali dari {{ $identity['nama'] }}</strong>,<br>
        Berikut kami sampaikan laporan hasil evaluasi pengerjaan ujian peserta didik sebagai bahan pemantauan perkembangan belajar bersama.
    </div>

    <div class="section-title">Identitas &amp; Informasi Pelaksanaan Ujian</div>
    <table class="info-table">
        <tr>
            <td class="label">Nama Peserta</td>
            <td class="sep">:</td>
            <td class="val"><strong>{{ $identity['nama'] }}</strong></td>
            <td class="label">Nama Ujian</td>
            <td class="sep">:</td>
            <td class="val"><strong>{{ $ujian->nama_ujian }}</strong></td>
        </tr>
        <tr>
            <td class="label">Nomor / ID</td>
            <td class="sep">:</td>
            <td class="val">{{ $identity['nomor'] }} ({{ $identity['tipe'] === 'offline' ? 'Offline' : 'Online' }})</td>
            <td class="label">Percobaan</td>
            <td class="sep">:</td>
            <td class="val">Ujian ke-{{ $attemptNumber }}</td>
        </tr>
        <tr>
            <td class="label">Kelas / Gelombang</td>
            <td class="sep">:</td>
            <td class="val">{{ $identity['kelas'] }}</td>
            <td class="label">Jam Ujian</td>
            <td class="sep">:</td>
            <td class="val">{{ $jamUjian }}</td>
        </tr>
        <tr>
            <td class="label">Peringkat Tes 1</td>
            <td class="sep">:</td>
            <td class="val">
                @if(isset($firstAttemptRanking) && $firstAttemptRanking['rank'] !== null)
                    <strong>#{{ $firstAttemptRanking['rank'] }}</strong> dari {{ $firstAttemptRanking['total'] }} peserta
                @else
                    Belum tersedia
                @endif
            </td>
            <td class="label">Lama Mengerjakan</td>
            <td class="sep">:</td>
            <td class="val"><strong>{{ $lamaMengerjakan }}</strong> (batas {{ $ujian->durasi_ujian ?? '-' }} menit)</td>
        </tr>
    </table>

    <table class="summary-strip">
        <tr>
            <td>
                <span class="sum-label">Nilai Akhir</span>
                <span class="sum-val {{ $overallLulus ? 'status-lulus' : 'status-tidak' }}">
                    {{ number_format((float) ($peserta->total_nilai ?? 0), 2) }}
                </span>
            </td>
            <td>
                <span class="sum-label">Status Kelulusan</span>
                @if($overallLulus)
                    <span class="badge-pass">LULUS</span>
                @else
                    <span class="badge-fail">TIDAK LULUS</span>
                @endif
                <span class="sum-sub">{{ count($breakdownList) }} kategori dinilai</span>
            </td>
            <td>
                <span class="sum-label">Soal Terjawab</span>
                <span class="sum-val">{{ $ringkasanSoal['dijawab'] }} / {{ $ringkasanSoal['total_soal'] }}</span>
                <span class="sum-sub">Kosong: {{ $ringkasanSoal['kosong'] }} soal</span>
            </td>
            <td>
                <span class="sum-label">Jawaban Benar</span>
                <span class="sum-val">{{ $ringkasanSoal['benar'] }}</span>
                <span class="sum-sub">Salah / Kurang Maks: {{ $ringkasanSoal['salah'] }}</span>
            </td>
        </tr>
    </table>

    <div class="section-title">Daftar Nilai Per Kategori Ujian</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 24%;">Kategori Ujian</th>
                <th class="text-center" style="width: 15%;">Nilai Diperoleh</th>
                <th class="text-center" style="width: 15%;">Nilai Maksimal</th>
                <th class="text-center" style="width: 15%;">Passing Grade</th>
                <th class="text-center" style="width: 13%;">Capaian</th>
                <th class="text-center" style="width: 18%;">Keterangan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($breakdownList as $row)
                @php
                    $isPassed = $row['lulus'] === true;
                @endphp
                <tr>
                    <td><strong>{{ $row['nama'] }}</strong></td>
                    <td class="text-center"><strong>{{ $row['nilai'] }}</strong></td>
                    <td class="text-center">{{ $row['nilai_maksimal'] ?? '-' }}</td>
                    <td class="text-center">{{ $row['passing_grade'] ?? '-' }}</td>
                    <td class="text-center">{{ $row['pencapaian_persen'] ?? 0 }}%</td>
                    <td class="text-center">
                        @if($isPassed)
                            <span class="badge-pass">Lulus</span>
                        @else
                            <span class="badge-fail">Tidak Lulus</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Belum ada data nilai kategori ujian.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if(!empty($breakdownSubIndikator))
        <div class="section-title">Rincian Penguasaan Materi (Sub Indikator)</div>
        <table class="data-table">
            <thead>
                <tr>
                    <th class="text-center" style="width: 6%;">No</th>
                    <th style="width: 14%;">Kategori</th>
                    <th style="width: 34%;">Materi / Sub Indikator</th>
                    <th class="text-center" style="width: 12%;">Benar/Soal</th>
                    <th class="text-center" style="width: 14%;">Skor / Maks</th>
                    <th class="text-center" style="width: 20%;">Evaluasi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($breakdownSubIndikator as $idx => $item)
                    @php
                        $persen = $item['pencapaian_persen'] ?? 0;
                    @endphp
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>{{ $item['sub_jenis_nama'] }}</td>
                        <td>{{ $item['nama'] }}</td>
                        <td class="text-center">{{ $item['total_benar'] }} / {{ $item['total_soal'] }}</td>
                        <td class="text-center">{{ $item['nilai'] }} / {{ $item['nilai_maksimal'] }} ({{ $persen }}%)</td>
                        <td class="text-center">
                            @if($persen >= 80)
                                <span class="badge-pass">Dikuasai</span>
                            @elseif($persen >= 60)
                                <span class="badge-warn">Cukup</span>
                            @else
                                <span class="badge-fail">Perlu Evaluasi</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @php
            $topikKurang = collect($breakdownSubIndikator)->filter(fn ($i) => $i['is_kurang']);
        @endphp
        @if($topikKurang->isNotEmpty())
            <div class="priority-box">
                <div class="priority-title">Catatan Bimbingan &amp; Materi Prioritas (&lt; 60%):</div>
                Disarankan pendampingan dan latihan tambahan pada materi:
                <strong>{{ $topikKurang->pluck('nama')->implode(', ') }}</strong>.
            </div>
        @endif
    @endif

    <table class="sign-table">
        <tr>
            <td>
                Orang Tua / Wali Peserta,
                <div class="sign-space"></div>
                ( ................................................. )
            </td>
            <td style="text-align: right;">
                Dicetak pada: {{ $generatedAt }}<br>
                Koordinator / Pengawas Ujian,
                <div class="sign-space"></div>
                <strong>( ................................................. )</strong>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Dokumen ini dicetak secara otomatis dari Sistem Evaluasi Ujian Panritta.
    </div>
</body>
</html>
