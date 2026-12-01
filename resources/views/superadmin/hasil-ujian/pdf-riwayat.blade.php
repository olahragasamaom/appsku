<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rangkuman Hasil Ujian - {{ $identity['nama'] }}</title>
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
        .sum-val { font-size: 14px; font-weight: bold; color: #0f172a; }
        .sum-sub { font-size: 8.5px; color: #64748b; display: block; margin-top: 2px; }

        .badge-pass {
            display: inline-block;
            background: #dcfce7;
            color: #166534;
            border: 1px solid #86efac;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: bold;
        }
        .badge-fail {
            display: inline-block;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: bold;
        }
        .badge-neutral {
            display: inline-block;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #cbd5e1;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 8.5px;
            font-weight: bold;
        }

        table.data-table { width: 100%; border-collapse: collapse; margin-top: 4px; }
        table.data-table th, table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 5.5px 6px;
            font-size: 9px;
        }
        table.data-table th {
            background: #1e3a8a;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            font-size: 8.5px;
        }
        table.data-table tr:nth-child(even) td { background: #f8fafc; }
        .text-center { text-align: center !important; }
        .text-up { color: #15803d; font-weight: bold; }
        .text-down { color: #b91c1c; font-weight: bold; }

        .note-box {
            margin-top: 10px;
            border: 1px solid #cbd5e1;
            background: #f8fafc;
            padding: 8px 10px;
            font-size: 9.5px;
            color: #334155;
        }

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
                    <p class="header-title">RANGKUMAN PERKEMBANGAN HASIL UJIAN PESERTA</p>
                    <p class="header-subtitle">LKP Panritta &middot; Laporan Kumulatif untuk Orang Tua / Wali Peserta</p>
                </td>
                <td style="text-align: right; vertical-align: top;">
                    <span class="doc-badge">RANGKUMAN {{ $rekap['total_percobaan'] }} PERCOBAAN</span>
                </td>
            </tr>
        </table>
    </div>

    <div class="greeting">
        Kepada Yth. <strong>Bapak/Ibu Orang Tua / Wali dari {{ $identity['nama'] }}</strong>,<br>
        Berikut kami sampaikan rangkuman seluruh percobaan ujian peserta pada paket ujian di bawah ini untuk memantau kemajuan nilai dari waktu ke waktu.
    </div>

    <div class="section-title">Identitas Peserta &amp; Ujian</div>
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
            <td class="label">Alokasi Durasi</td>
            <td class="sep">:</td>
            <td class="val">{{ $ujian->durasi_ujian ?? '-' }} menit per percobaan</td>
        </tr>
        <tr>
            <td class="label">Kelas / Gelombang</td>
            <td class="sep">:</td>
            <td class="val">{{ $identity['kelas'] }}</td>
            <td class="label">Peringkat Tes 1</td>
            <td class="sep">:</td>
            <td class="val">
                @if(isset($firstAttemptRanking) && $firstAttemptRanking['rank'] !== null)
                    <strong>#{{ $firstAttemptRanking['rank'] }}</strong> dari {{ $firstAttemptRanking['total'] }} peserta
                @else
                    Belum tersedia
                @endif
            </td>
        </tr>
    </table>

    <table class="summary-strip">
        <tr>
            <td>
                <span class="sum-label">Total Percobaan</span>
                <span class="sum-val">{{ $rekap['total_percobaan'] }}x</span>
                <span class="sum-sub">{{ $rekap['total_selesai'] }} selesai &middot; {{ $rekap['lulus_count'] }}x lulus</span>
            </td>
            <td>
                <span class="sum-label">Nilai Tertinggi</span>
                <span class="sum-val">{{ $rekap['nilai_tertinggi'] !== null ? number_format($rekap['nilai_tertinggi'], 2) : '-' }}</span>
                <span class="sum-sub">Terendah: {{ $rekap['nilai_terendah'] !== null ? number_format($rekap['nilai_terendah'], 2) : '-' }}</span>
            </td>
            <td>
                <span class="sum-label">Rata-rata Nilai</span>
                <span class="sum-val">{{ $rekap['rata_rata'] !== null ? number_format($rekap['rata_rata'], 2) : '-' }}</span>
                <span class="sum-sub">Dari percobaan selesai</span>
            </td>
            <td>
                <span class="sum-label">Perkembangan (Ke-1 vs Akhir)</span>
                @if($rekap['selisih_nilai'] !== null)
                    <span class="sum-val {{ $rekap['selisih_nilai'] >= 0 ? 'text-up' : 'text-down' }}">
                        {{ $rekap['selisih_nilai'] >= 0 ? '+' : '' }}{{ number_format($rekap['selisih_nilai'], 2) }}
                    </span>
                    <span class="sum-sub">
                        {{ number_format($rekap['nilai_awal'], 2) }} &rarr; {{ number_format($rekap['nilai_terakhir'], 2) }}
                    </span>
                @else
                    <span class="sum-val">-</span>
                @endif
            </td>
        </tr>
    </table>

    <div class="section-title">Rekapitulasi Nilai Setiap Percobaan (Urut Percobaan Pertama)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 11%;">Percobaan</th>
                <th style="width: 24%;">Jam Ujian</th>
                <th style="width: 15%;">Lama Mengerjakan</th>
                @foreach($subJenisHeaders as $subNama)
                    <th class="text-center">{{ $subNama }}</th>
                @endforeach
                <th class="text-center" style="width: 11%;">Total Nilai</th>
                <th class="text-center" style="width: 13%;">Kelulusan</th>
            </tr>
        </thead>
        <tbody>
            @forelse($attemptSummaries as $row)
                <tr>
                    <td><strong>Ujian ke-{{ $row['attempt_number'] }}</strong></td>
                    <td>{{ $row['jam_ujian'] }}</td>
                    <td>{{ $row['lama_mengerjakan'] }}</td>
                    @foreach($subJenisHeaders as $subNama)
                        @php($sub = $row['sub_map'][$subNama] ?? null)
                        <td class="text-center">
                            @if($sub)
                                {{ $sub['nilai'] }}
                            @else
                                -
                            @endif
                        </td>
                    @endforeach
                    <td class="text-center">
                        <strong>{{ $row['status'] === 'selesai' ? number_format($row['total_nilai'], 2) : '-' }}</strong>
                    </td>
                    <td class="text-center">
                        @if($row['status'] !== 'selesai')
                            <span class="badge-neutral">{{ ucfirst($row['status']) }}</span>
                        @elseif($row['lulus'] === true)
                            <span class="badge-pass">Lulus</span>
                        @elseif($row['lulus'] === false)
                            <span class="badge-fail">Tidak Lulus</span>
                        @else
                            <span class="badge-neutral">-</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 5 + count($subJenisHeaders) }}" class="text-center">Belum ada riwayat percobaan ujian.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="note-box">
        <strong>Keterangan untuk Orang Tua / Wali:</strong><br>
        &bull; Peringkat resmi peserta didasarkan pada hasil percobaan <strong>Ujian ke-1</strong> agar adil antar seluruh peserta.<br>
        &bull; Percobaan berikutnya (Ujian ke-2, dst.) berfungsi sebagai evaluasi latihan dan peningkatan pemahaman materi.<br>
        &bull; Status <em>Lulus</em> hanya diberikan apabila seluruh kategori ujian memenuhi batas passing grade yang ditentukan.
    </div>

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
