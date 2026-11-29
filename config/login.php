<?php

return [
    /*
     * Batas percobaan gagal per kombinasi email + alamat IP.
     * Setelah tercapai, akun dikenakan cooldown sebelum dapat mencoba lagi.
     */
    'max_attempts' => max(1, (int) env('LOGIN_MAX_ATTEMPTS', 5)),
    'cooldown_minutes' => max(1, (int) env('LOGIN_COOLDOWN_MINUTES', 15)),

    /*
     * Perlindungan tambahan per alamat IP agar satu IP tidak bisa mencoba
     * banyak email berbeda secara bergantian.
     */
    'ip_max_attempts' => max(1, (int) env('LOGIN_IP_MAX_ATTEMPTS', 20)),
    'ip_cooldown_minutes' => max(1, (int) env('LOGIN_IP_COOLDOWN_MINUTES', 15)),
];
