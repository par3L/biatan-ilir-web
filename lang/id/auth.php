<?php

declare(strict_types=1);

/*
 * authentication messages. the app runs with APP_LOCALE=id, so these replace
 * laravel's english defaults.
 *
 * "failed" names the two identifiers the form actually accepts — a nik for
 * warga, a username for staff — rather than e-mail. it stays generic about
 * which half was wrong, so the page cannot be used to work out whether a given
 * nik or username is registered.
 */

return [
    'failed' => 'NIK/nama pengguna atau kata sandi salah.',
    'password' => 'Kata sandi yang Anda masukkan salah.',
    'throttle' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam :seconds detik.',
];
