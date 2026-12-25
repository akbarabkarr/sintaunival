<?php

declare(strict_types=1);

/** @var string|null $judul */
$appName = (string) config('app.name', 'SINTA WEB');
$pageTitle = isset($judul) && $judul !== '' ? $judul . ' · ' . $appName : $appName;
?>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<meta name="app-url" content="<?= e(url('')) ?>">
<meta name="color-scheme" content="light dark">
<title><?= e($pageTitle) ?></title>
<link rel="icon" type="image/png" href="<?= e(asset('img/img-logo.png')) ?>">
<link rel="apple-touch-icon" href="<?= e(asset('img/img-logo.png')) ?>">

<script>
    (function () {
        try {
            var theme = localStorage.getItem('sinta-theme') || 'system';
            var dark = theme === 'dark' || (theme === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
            document.documentElement.classList.toggle('dark', dark);
            document.documentElement.dataset.theme = theme;
        } catch (error) {
            /* Mode sistem tetap berjalan tanpa localStorage. */
        }
    })();
</script>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        darkMode: 'class',
        theme: {
            extend: {
                colors: {
                    navy: {
                        50: '#f2f6fb',
                        100: '#e4ebf5',
                        200: '#c7d6e8',
                        300: '#9db4d0',
                        400: '#6e8cb0',
                        500: '#47698f',
                        600: '#2f5075',
                        700: '#1e3a5f',
                        800: '#142b4a',
                        900: '#0e2038',
                        950: '#081424'
                    },
                    accent: {
                        50: '#eff6ff',
                        100: '#dbeafe',
                        200: '#bfdbfe',
                        300: '#93c5fd',
                        400: '#60a5fa',
                        500: '#3b82f6',
                        600: '#2563eb',
                        700: '#1d4ed8'
                    },
                    canvas: '#f5f7fb',
                    surface: '#ffffff'
                },
                fontFamily: {
                    sans: ['"Plus Jakarta Sans"', 'Inter', 'ui-sans-serif', 'system-ui', 'sans-serif']
                },
                boxShadow: {
                    soft: '0 1px 2px rgba(20, 43, 74, 0.04), 0 18px 40px -32px rgba(20, 43, 74, 0.35)'
                },
                borderRadius: {
                    '4xl': '2rem'
                },
                spacing: {
                    '4.5': '1.125rem'
                }
            }
        }
    };
</script>

<link rel="stylesheet" href="<?= e(asset('css/app.css')) ?>">
