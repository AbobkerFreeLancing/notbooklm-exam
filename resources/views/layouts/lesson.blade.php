<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'الدرس التفاعلي — notbooklm-exam' }}</title>

    @include('partials.head-assets')
</head>
<body class="min-h-screen bg-[#F8F9FB] text-slate-900 antialiased overflow-x-clip">
    {{ $slot }}

    @include('partials.app-scripts')
</body>
</html>
