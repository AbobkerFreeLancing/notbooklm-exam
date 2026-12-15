<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'الدرس التفاعلي — DataLingo' }}</title>

    @include('partials.head-assets')
</head>
<body class="min-h-screen bg-white text-slate-800 antialiased">
    {{ $slot }}

    @include('partials.app-scripts')
</body>
</html>
