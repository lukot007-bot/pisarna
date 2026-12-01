<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#3F5E45">
    <title>Pisarna</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col items-center justify-center px-4 antialiased">
<div class="w-full max-w-md">
    <div class="mb-6 text-center">
        <div class="text-2xl font-extrabold tracking-[.18em] text-accent">PISARNA</div>
        <div class="text-sm text-muted">Foto in video storitve, Luka Kotnik s.p.</div>
    </div>
    <div class="card">{{ $slot }}</div>
</div>
</body>
</html>
