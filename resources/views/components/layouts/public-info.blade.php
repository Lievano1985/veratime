@props(['title', 'description'])
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — Vera Time</title>
    <meta name="description" content="{{ $description }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-50 font-sans text-slate-800 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl flex-wrap items-center justify-between gap-4 px-6 py-5">
            <a href="{{ route('home') }}" aria-label="Vera Time, inicio"><x-app-logo /></a>
            <nav aria-label="Navegación pública" class="flex flex-wrap gap-5 text-sm font-medium">
                <a href="{{ route('privacy') }}" @if(request()->routeIs('privacy')) aria-current="page" @endif>Privacidad</a>
                <a href="{{ route('support') }}" @if(request()->routeIs('support')) aria-current="page" @endif>Soporte</a>
                <a href="{{ route('login') }}" class="text-blue-700">Iniciar sesión</a>
            </nav>
        </div>
    </header>
    <main class="mx-auto max-w-5xl px-6 py-12 sm:py-16">
        <h1 class="text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">{{ $title }}</h1>
        <p class="mt-4 max-w-2xl text-lg leading-relaxed text-slate-600">{{ $description }}</p>
        <div class="mt-10 space-y-8 leading-relaxed">{{ $slot }}</div>
    </main>
    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl flex-wrap justify-between gap-4 px-6 py-6 text-sm text-slate-600">
            <span>Vera Time · {{ date('Y') }}</span>
            <a href="{{ route('home') }}">Volver al inicio</a>
        </div>
    </footer>
</body>
</html>
