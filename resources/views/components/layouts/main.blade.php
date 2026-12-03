<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ?? 'Parkir UBSI' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-app min-h-screen overflow-x-hidden font-sans text-white antialiased">
    <div class="relative mx-auto w-full max-w-[430px]">
        {{-- Orb dan cincin cahaya dari Figma (blur Figma = 2× blur CSS) --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute left-[200px] top-[-30px] size-[300px] rounded-full bg-[#4a5cff]/80 blur-[50px]"></div>
            <div class="absolute left-[200px] top-[70px] h-[300px] w-[200px] rounded-[50%] border-[16px] border-[#b8e5ff]/45 blur-[5px]"></div>
            <div class="absolute left-[-140px] top-[330px] size-[320px] rounded-full bg-[#6ed4f0]/[0.42] blur-[55px]"></div>
            <div class="absolute left-[190px] top-[780px] size-[320px] rounded-full bg-[#4a5cff]/55 blur-[55px]"></div>
            <div class="absolute left-[-130px] top-[1250px] size-[340px] rounded-full bg-[#6ed4f0]/[0.38] blur-[60px]"></div>
            <div class="absolute left-[170px] top-[1700px] size-[320px] rounded-full bg-[#4a5cff]/55 blur-[55px]"></div>
            <div class="absolute left-[-110px] top-[1921px] size-[340px] rounded-full bg-[#4a5cff]/60 blur-[55px]"></div>
        </div>

        <main class="relative flex flex-col gap-[18px] px-5 pt-[60px] {{ ($nav ?? true) ? 'pb-[130px]' : 'pb-10' }}">
            @if (session('status'))
                <p class="rounded-[16px] border border-ok/40 bg-ok/10 px-4 py-3 text-[13px] text-ok">{{ session('status') }}</p>
            @endif

            {{ $slot }}
        </main>
    </div>

    @if ($nav ?? true)
        <x-nav.bottom :active="$active ?? null" />
    @endif
</body>
</html>