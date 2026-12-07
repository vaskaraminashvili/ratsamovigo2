<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark" @if (($serverTheme = auth()->user()?->theme) && $serverTheme !== 'system') data-palette="{{ $serverTheme }}" @endif>
<head>
    @include('layouts.partials.head', ['title' => $title ?? null, 'robots' => $robots ?? null])
</head>
<body class="min-h-dvh">
    <x-night-blobs />
    {{ $slot }}
    @livewireScripts
</body>
</html>
