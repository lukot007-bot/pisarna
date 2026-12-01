<!DOCTYPE html>
<html lang="sl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Pisarna</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 px-4 text-slate-900 antialiased">
<div class="w-full max-w-md">
    <h1 class="mb-6 text-center text-2xl font-semibold tracking-tight text-sky-800">Pisarna</h1>
    <div class="card">{{ $slot }}</div>
</div>
</body>
</html>
