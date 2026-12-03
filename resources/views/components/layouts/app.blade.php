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
<body class="bg-liquid min-h-screen overflow-x-hidden font-sans text-white antialiased">
    <div class="relative mx-auto min-h-screen w-full max-w-[430px]">
        {{-- Orb dan cincin cahaya dari Figma (blur Figma = 2× blur CSS) --}}
        <div class="pointer-events-none absolute inset-0 overflow-hidden" aria-hidden="true">
            <div class="absolute left-[190px] top-[-60px] size-[280px] rounded-full bg-[#4a5cff]/85 blur-[45px]"></div>
            <div class="absolute left-[-120px] top-[540px] size-[340px] rounded-full bg-[#6ed4f0]/50 blur-[50px]"></div>
            <div class="absolute left-[70px] top-[610px] size-[260px] rounded-full bg-[#404df2]/80 blur-[40px]"></div>
            <div class="absolute left-[90px] top-[230px] h-[370px] w-[210px] rounded-[50%] border-[18px] border-[#b8e5ff]/45 blur-[5px]"></div>
        </div>

        <main class="relative px-5 pb-10">
            {{ $slot }}
        </main>
    </div>
</body>
</html>