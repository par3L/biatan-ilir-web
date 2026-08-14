{{--
    maintenance mode.

    this one cannot be an Inertia page. `php artisan down` answers before the
    application boots far enough to render one, so everything here is inline:
    no Vite bundle, no fonts, no images beyond the favicon the browser already
    has. that is the point — it must render when nothing else in the app does.

    the office keeps serving people over the counter while the site is down, so
    the page says so rather than leaving a villager assuming the service itself
    has stopped.
--}}
<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="color-scheme" content="light">
        <title>Sedang dalam perbaikan — Kampung Biatan Ilir</title>
        <link rel="icon" href="/favicon-32.png" type="image/png" sizes="32x32">
        <style>
            :root { color-scheme: light; }
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 1.5rem;
                background: #ffffff;
                color: #12262e;
                font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
                line-height: 1.6;
            }
            main { max-width: 32rem; }
            .badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 3.25rem;
                height: 3.25rem;
                border-radius: 0.75rem;
                background: #eef7f9;
                color: #0a6577;
                font-size: 1.5rem;
            }
            .eyebrow {
                margin: 1.5rem 0 0;
                font-size: 0.8125rem;
                font-weight: 600;
                letter-spacing: 0.04em;
                text-transform: uppercase;
                color: #0b7d94;
            }
            h1 {
                margin: 0.5rem 0 0;
                font-size: 1.75rem;
                line-height: 1.25;
                font-weight: 700;
                letter-spacing: -0.01em;
            }
            p { margin: 1rem 0 0; color: #55676d; }
            .office {
                margin-top: 2rem;
                padding-top: 1.25rem;
                border-top: 1px solid #e3eaec;
                font-size: 0.875rem;
                color: #63737a;
            }
            /* the type steps down on a narrow phone, as it does site-wide. */
            @media (max-width: 26rem) {
                h1 { font-size: 1.375rem; }
            }
        </style>
    </head>
    <body>
        <main>
            <span class="badge" aria-hidden="true">&#9881;</span>

            <p class="eyebrow">Pemeliharaan</p>
            <h1>Layanan daring sedang dalam perbaikan</h1>

            <p>
                Kami sedang melakukan pemeliharaan singkat pada portal kampung.
                Silakan coba beberapa saat lagi.
            </p>

            <p class="office">
                Pelayanan langsung di Kantor Kampung Biatan Ilir tetap berjalan
                seperti biasa pada jam kerja.
            </p>
        </main>
    </body>
</html>
