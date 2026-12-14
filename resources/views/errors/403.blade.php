<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 — Akses Ditolak | PerpusNusantara</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@600&family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="flex min-h-screen items-center justify-center bg-[#F8FAFC] px-4 font-['Plus_Jakarta_Sans'] text-slate-800">
    <div class="w-full max-w-md rounded-3xl border border-slate-200 bg-white p-8 text-center shadow-sm">
        <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#FEE2E2] font-['JetBrains_Mono'] text-lg font-bold text-[#991B1B]">
            403
        </div>
        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-slate-900">Akses Ditolak</h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-500">
            {{ $exception->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman ini. Area ini khusus untuk Admin Perpustakaan.' }}
        </p>
        <div class="mt-6 flex flex-col gap-2.5 sm:flex-row sm:justify-center">
            <a href="{{ route('home') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl bg-[#1E3A8A] px-5 py-2.5 text-xs font-bold text-white hover:bg-[#172554] transition">
                Kembali ke Home
            </a>
            <a href="{{ route('catalog.index') }}" class="inline-flex min-h-[44px] items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 transition">
                Buka Library
            </a>
        </div>
    </div>
</body>
</html>
