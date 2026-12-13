<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Inactivity Timeout
    |--------------------------------------------------------------------------
    |
    | Durasi (dalam menit) toleransi inaktif peserta yang sedang ujian.
    | Jika peserta tidak melakukan aktivitas (heartbeat/save answer) selama
    | durasi ini, maka attempt akan otomatis difinalisasi (status: selesai).
    |
    | Default: 240 menit (4 jam) - mengakomodasi kasus laptop sleep,
    | internet terputus, atau lupa logout.
    |
    */

    'inactivity_timeout_minutes' => env('UJIAN_INACTIVITY_TIMEOUT_MINUTES', 120),

    /*
    |--------------------------------------------------------------------------
    | Batas Toleransi Maksimal Setelah Mulai Ujian
    |--------------------------------------------------------------------------
    |
    | Toleransi maksimal (dalam menit) sejak peserta menekan "Mulai Ujian"
    | (`waktu_mulai`). Jika melewati durasi ini (atau batas waktu ujian)
    | dan peserta belum menekan tombol selesai — termasuk saat aplikasi
    | sempat dimatikan — attempt otomatis difinalisasi menjadi `selesai`.
    |
    */

    'max_tolerance_after_start_minutes' => env('UJIAN_MAX_TOLERANCE_AFTER_START_MINUTES', 120),

];
