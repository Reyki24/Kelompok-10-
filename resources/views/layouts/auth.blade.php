<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/recyclehub.css') }}" rel="stylesheet">
    <link href="{{ asset('css/motion.css') }}" rel="stylesheet">
</head>
<body class="auth-body">
    @yield('content')
    <script src="{{ asset('js/recyclehub.js') }}"></script>
    <script src="{{ asset('js/motion.js') }}" defer></script>
</body>
</html>
