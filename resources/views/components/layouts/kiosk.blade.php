@props(['title', 'mode' => 'kiosk'])
<!DOCTYPE html>
<html lang="en" class="{{ $mode }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">
        <title>{{ $title }}</title>
        @fonts
        {{ $head ?? '' }}
    </head>
    <body class="min-h-dvh font-sans antialiased">
        {{ $slot }}
    </body>
</html>
