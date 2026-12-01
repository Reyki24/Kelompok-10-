<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title','RecycleHub')</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<link href="{{ asset('css/recyclehub.css') }}" rel="stylesheet">
<link href="{{ asset('css/motion.css') }}" rel="stylesheet">
</head>
<body class="app-body">
<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
  <a class="brand" href="#"><span class="brand-mark"><i class="bi bi-recycle"></i></span><span><strong>Recycle</strong>Hub</span></a>
  @if(auth()->user()->role==='admin')
  <nav>
    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard')?'active':'' }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><i class="bi bi-grid"></i>Dashboard</a>
    <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users')?'active':'' }}" @if(request()->routeIs('admin.users')) aria-current="page" @endif><i class="bi bi-people"></i>Data Nasabah</a>
    <a href="{{ route('admin.wastes') }}" class="{{ request()->routeIs('admin.wastes')?'active':'' }}" @if(request()->routeIs('admin.wastes')) aria-current="page" @endif><i class="bi bi-trash3"></i>Jenis &amp; Harga</a>
    <a href="{{ route('admin.deposits') }}" class="{{ request()->routeIs('admin.deposits')?'active':'' }}" @if(request()->routeIs('admin.deposits')) aria-current="page" @endif><i class="bi bi-arrow-down-left-circle"></i>Transaksi Setoran</a>
    <a href="{{ route('admin.withdrawals') }}" class="{{ request()->routeIs('admin.withdrawals')?'active':'' }}" @if(request()->routeIs('admin.withdrawals')) aria-current="page" @endif><i class="bi bi-wallet2"></i>Penarikan Saldo</a>
    <a href="{{ route('admin.reports') }}" class="{{ request()->routeIs('admin.reports')?'active':'' }}" @if(request()->routeIs('admin.reports')) aria-current="page" @endif><i class="bi bi-bar-chart"></i>Laporan</a>
  </nav>
  @else
  <nav>
    <a href="{{ route('nasabah.dashboard') }}" class="{{ request()->routeIs('nasabah.dashboard')?'active':'' }}" @if(request()->routeIs('nasabah.dashboard')) aria-current="page" @endif><i class="bi bi-grid"></i>Dashboard</a>
    <a href="{{ route('nasabah.wastes') }}" class="{{ request()->routeIs('nasabah.wastes')?'active':'' }}" @if(request()->routeIs('nasabah.wastes')) aria-current="page" @endif><i class="bi bi-tags"></i>Harga Sampah</a>
    <a href="{{ route('nasabah.deposits') }}" class="{{ request()->routeIs('nasabah.deposits')?'active':'' }}" @if(request()->routeIs('nasabah.deposits')) aria-current="page" @endif><i class="bi bi-clock-history"></i>Riwayat Setoran</a>
    <a href="{{ route('nasabah.withdrawal') }}" class="{{ request()->routeIs('nasabah.withdrawal')?'active':'' }}" @if(request()->routeIs('nasabah.withdrawal')) aria-current="page" @endif><i class="bi bi-wallet2"></i>Penarikan Saldo</a>
    <a href="{{ route('nasabah.profile') }}" class="{{ request()->routeIs('nasabah.profile')?'active':'' }}" @if(request()->routeIs('nasabah.profile')) aria-current="page" @endif><i class="bi bi-person"></i>Profil</a>
  </nav>
  @endif
  <form action="{{ route('logout') }}" method="post" class="logout">@csrf<button><i class="bi bi-box-arrow-right"></i>Logout</button></form>
</aside>
<div class="main-shell">
  <header class="topbar">
    <button class="menu-toggle" id="menuToggle" aria-controls="sidebar" aria-expanded="false" aria-label="Buka navigasi"><i class="bi bi-list" aria-hidden="true"></i></button>
    <div><small>RecycleHub</small><h1>@yield('header')</h1></div>
    <div class="profile-chip"><span>{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span><div><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></div></div>
  </header>
  <main class="content">@yield('content')</main>
</div>
<button class="sidebar-backdrop" type="button" aria-label="Tutup navigasi" aria-hidden="true" tabindex="-1" inert></button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/recyclehub.js') }}"></script>
<script src="{{ asset('js/motion.js') }}" defer></script>
@if(session('success'))<script>Swal.fire({toast:true,position:'top-end',icon:'success',title:@json(session('success')),showConfirmButton:false,timer:3000,customClass:{popup:'rh-toast'},didOpen:toast=>{toast.setAttribute('role','status');toast.setAttribute('aria-live','polite')}})</script>@endif
@if($errors->any())<script>Swal.fire({toast:true,position:'top-end',icon:'error',title:@json($errors->first()),showConfirmButton:false,timer:4000,customClass:{popup:'rh-toast'},didOpen:toast=>{toast.setAttribute('role','alert');toast.setAttribute('aria-live','assertive')}})</script>@endif
@yield('scripts')
</body></html>
