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
  <a class="brand" href="{{ auth()->user()->role === 'admin' ? route('admin.dashboard') : (auth()->user()->role === 'petugas' ? route('petugas.dashboard') : route('nasabah.dashboard')) }}" aria-label="RecycleHub">
    <span class="brand-mark"><i class="bi bi-recycle" aria-hidden="true"></i></span>
    <span class="brand-label"><strong>Recycle</strong>Hub</span>
  </a>
  @if(auth()->user()->role==='admin')
  <nav>
    <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard')?'active':'' }}" aria-label="Dashboard" title="Dashboard" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif><i class="bi bi-grid" aria-hidden="true"></i><span class="nav-label">Dashboard</span></a>
    <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users')?'active':'' }}" aria-label="Data Nasabah" title="Data Nasabah" @if(request()->routeIs('admin.users')) aria-current="page" @endif><i class="bi bi-people" aria-hidden="true"></i><span class="nav-label">Data Nasabah</span></a>
    <a href="{{ route('admin.petugas') }}" class="{{ request()->routeIs('admin.petugas*')?'active':'' }}" aria-label="Kelola Petugas" title="Kelola Petugas" @if(request()->routeIs('admin.petugas*')) aria-current="page" @endif><i class="bi bi-person-badge" aria-hidden="true"></i><span class="nav-label">Kelola Petugas</span></a>
    <a href="{{ route('admin.wastes') }}" class="{{ request()->routeIs('admin.wastes')?'active':'' }}" aria-label="Jenis dan Harga" title="Jenis dan Harga" @if(request()->routeIs('admin.wastes')) aria-current="page" @endif><i class="bi bi-trash3" aria-hidden="true"></i><span class="nav-label">Jenis &amp; Harga</span></a>
    <a href="{{ route('admin.deposits') }}" class="{{ request()->routeIs('admin.deposits')?'active':'' }}" aria-label="Transaksi Setoran" title="Transaksi Setoran" @if(request()->routeIs('admin.deposits')) aria-current="page" @endif><i class="bi bi-arrow-down-left-circle" aria-hidden="true"></i><span class="nav-label">Transaksi Setoran</span></a>
    <a href="{{ route('admin.deposit-requests.index') }}" class="{{ request()->routeIs('admin.deposit-requests.*')?'active':'' }}" aria-label="Verifikasi Setoran" title="Verifikasi Setoran" @if(request()->routeIs('admin.deposit-requests.*')) aria-current="page" @endif><i class="bi bi-clipboard2-check" aria-hidden="true"></i><span class="nav-label">Verifikasi Setoran</span></a>
    <a href="{{ route('admin.withdrawals') }}" class="{{ request()->routeIs('admin.withdrawals')?'active':'' }}" aria-label="Penarikan Saldo" title="Penarikan Saldo" @if(request()->routeIs('admin.withdrawals')) aria-current="page" @endif><i class="bi bi-wallet2" aria-hidden="true"></i><span class="nav-label">Penarikan Saldo</span></a>
    <a href="{{ route('admin.reports') }}" class="{{ request()->routeIs('admin.reports')?'active':'' }}" aria-label="Laporan" title="Laporan" @if(request()->routeIs('admin.reports')) aria-current="page" @endif><i class="bi bi-bar-chart" aria-hidden="true"></i><span class="nav-label">Laporan</span></a>
    <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*')?'active':'' }}" aria-label="Notifikasi" title="Notifikasi" @if(request()->routeIs('notifications.*')) aria-current="page" @endif><i class="bi bi-bell" aria-hidden="true"></i><span class="nav-label">Notifikasi</span></a>
    <a href="{{ route('admin.profile') }}" class="{{ request()->routeIs('admin.profile*')?'active':'' }}" aria-label="Profil Saya" title="Profil Saya" @if(request()->routeIs('admin.profile*')) aria-current="page" @endif><i class="bi bi-person" aria-hidden="true"></i><span class="nav-label">Profil Saya</span></a>
  </nav>
  @elseif(auth()->user()->role==='petugas')
  <nav>
    <a href="{{ route('petugas.dashboard') }}" class="{{ request()->routeIs('petugas.dashboard')?'active':'' }}" aria-label="Dashboard" title="Dashboard" @if(request()->routeIs('petugas.dashboard')) aria-current="page" @endif><i class="bi bi-grid" aria-hidden="true"></i><span class="nav-label">Dashboard</span></a>
    <a href="{{ route('petugas.requests.index') }}" class="{{ request()->routeIs('petugas.requests.*')?'active':'' }}" aria-label="Pengajuan Setoran" title="Pengajuan Setoran" @if(request()->routeIs('petugas.requests.*')) aria-current="page" @endif><i class="bi bi-inbox" aria-hidden="true"></i><span class="nav-label">Pengajuan Setoran</span></a>
    <a href="{{ route('petugas.inspections.index') }}" class="{{ request()->routeIs('petugas.inspections.*')?'active':'' }}" aria-label="Pemeriksaan Setoran" title="Pemeriksaan Setoran" @if(request()->routeIs('petugas.inspections.*')) aria-current="page" @endif><i class="bi bi-clipboard2-check" aria-hidden="true"></i><span class="nav-label">Pemeriksaan Setoran</span></a>
    <a href="{{ route('petugas.history.index') }}" class="{{ request()->routeIs('petugas.history.*')?'active':'' }}" aria-label="Riwayat Pemeriksaan" title="Riwayat Pemeriksaan" @if(request()->routeIs('petugas.history.*')) aria-current="page" @endif><i class="bi bi-clock-history" aria-hidden="true"></i><span class="nav-label">Riwayat Pemeriksaan</span></a>
    <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*')?'active':'' }}" aria-label="Notifikasi" title="Notifikasi" @if(request()->routeIs('notifications.*')) aria-current="page" @endif><i class="bi bi-bell" aria-hidden="true"></i><span class="nav-label">Notifikasi</span></a>
    <a href="{{ route('petugas.profile') }}" class="{{ request()->routeIs('petugas.profile*')?'active':'' }}" aria-label="Profil Saya" title="Profil Saya" @if(request()->routeIs('petugas.profile*')) aria-current="page" @endif><i class="bi bi-person" aria-hidden="true"></i><span class="nav-label">Profil Saya</span></a>
  </nav>
  @else
  <nav>
    <a href="{{ route('nasabah.dashboard') }}" class="{{ request()->routeIs('nasabah.dashboard')?'active':'' }}" aria-label="Dashboard" title="Dashboard" @if(request()->routeIs('nasabah.dashboard')) aria-current="page" @endif><i class="bi bi-grid" aria-hidden="true"></i><span class="nav-label">Dashboard</span></a>
    <a href="{{ route('nasabah.wastes') }}" class="{{ request()->routeIs('nasabah.wastes')?'active':'' }}" aria-label="Harga Sampah" title="Harga Sampah" @if(request()->routeIs('nasabah.wastes')) aria-current="page" @endif><i class="bi bi-tags" aria-hidden="true"></i><span class="nav-label">Harga Sampah</span></a>
    <a href="{{ route('nasabah.deposit-requests.index') }}" class="{{ request()->routeIs('nasabah.deposit-requests.*')?'active':'' }}" aria-label="Pengajuan Setoran" title="Pengajuan Setoran" @if(request()->routeIs('nasabah.deposit-requests.*')) aria-current="page" @endif><i class="bi bi-send-check" aria-hidden="true"></i><span class="nav-label">Pengajuan Setoran</span></a>
    <a href="{{ route('nasabah.deposits') }}" class="{{ request()->routeIs('nasabah.deposits')?'active':'' }}" aria-label="Riwayat Setoran" title="Riwayat Setoran" @if(request()->routeIs('nasabah.deposits')) aria-current="page" @endif><i class="bi bi-clock-history" aria-hidden="true"></i><span class="nav-label">Riwayat Setoran</span></a>
    <a href="{{ route('nasabah.balance') }}" class="{{ request()->routeIs('nasabah.balance')?'active':'' }}" aria-label="Saldo Saya" title="Saldo Saya" @if(request()->routeIs('nasabah.balance')) aria-current="page" @endif><i class="bi bi-cash-stack" aria-hidden="true"></i><span class="nav-label">Saldo Saya</span></a>
    <a href="{{ route('nasabah.withdrawal') }}" class="{{ request()->routeIs('nasabah.withdrawal')?'active':'' }}" aria-label="Penarikan Saldo" title="Penarikan Saldo" @if(request()->routeIs('nasabah.withdrawal')) aria-current="page" @endif><i class="bi bi-wallet2" aria-hidden="true"></i><span class="nav-label">Penarikan Saldo</span></a>
    <a href="{{ route('nasabah.transactions') }}" class="{{ request()->routeIs('nasabah.transactions')?'active':'' }}" aria-label="Riwayat Transaksi" title="Riwayat Transaksi" @if(request()->routeIs('nasabah.transactions')) aria-current="page" @endif><i class="bi bi-receipt" aria-hidden="true"></i><span class="nav-label">Riwayat Transaksi</span></a>
    <a href="{{ route('notifications.index') }}" class="{{ request()->routeIs('notifications.*')?'active':'' }}" aria-label="Notifikasi" title="Notifikasi" @if(request()->routeIs('notifications.*')) aria-current="page" @endif><i class="bi bi-bell" aria-hidden="true"></i><span class="nav-label">Notifikasi</span></a>
    <a href="{{ route('nasabah.profile') }}" class="{{ request()->routeIs('nasabah.profile')?'active':'' }}" aria-label="Profil" title="Profil" @if(request()->routeIs('nasabah.profile')) aria-current="page" @endif><i class="bi bi-person" aria-hidden="true"></i><span class="nav-label">Profil</span></a>
  </nav>
  @endif
  <form action="{{ route('logout') }}" method="post" class="logout">
    @csrf
    <button type="submit" aria-label="Logout"><i class="bi bi-box-arrow-right" aria-hidden="true"></i><span class="logout-label">Logout</span></button>
  </form>
</aside>
<div class="main-shell">
  <header class="topbar">
    <button class="menu-toggle" id="menuToggle" aria-controls="sidebar" aria-expanded="false" aria-label="Buka navigasi"><i class="bi bi-list" aria-hidden="true"></i></button>
    <div class="topbar-heading">
      <nav class="breadcrumb-nav" aria-label="Breadcrumb">
        <span>RecycleHub</span>
        <i class="bi bi-chevron-right" aria-hidden="true"></i>
        <span>{{ ucfirst(auth()->user()->role) }}</span>
      </nav>
      <h1>@yield('header')</h1>
    </div>
    <div class="profile-chip">
      @if (auth()->user()->profile_photo)
        <img
          src="{{ asset('storage/'.auth()->user()->profile_photo) }}"
          data-original-src="{{ asset('storage/'.auth()->user()->profile_photo) }}"
          data-profile-photo-preview
          alt="Foto profil {{ auth()->user()->name }}"
        >
        <span data-profile-photo-fallback hidden>{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>
      @else
        <img data-original-src="" data-profile-photo-preview alt="Foto profil {{ auth()->user()->name }}" hidden>
        <span data-profile-photo-fallback>{{ strtoupper(substr(auth()->user()->name,0,1)) }}</span>
      @endif
      <div><strong>{{ auth()->user()->name }}</strong><small>{{ ucfirst(auth()->user()->role) }}</small></div>
    </div>
  </header>
  <main class="content">@yield('content')</main>
  <div id="async-skeleton-templates" hidden aria-hidden="true">
    <template data-skeleton-template="dashboard"><x-skeleton-screen variant="dashboard" /></template>
    <template data-skeleton-template="customer-dashboard"><x-skeleton-screen variant="customer-dashboard" /></template>
    <template data-skeleton-template="transactions"><x-skeleton-screen variant="transactions" /></template>
    <template data-skeleton-template="history"><x-skeleton-screen variant="history" /></template>
    <template data-skeleton-template="report"><x-skeleton-screen variant="report" /></template>
    <template data-skeleton-template="withdrawal"><x-skeleton-screen variant="withdrawal" /></template>
    <template data-skeleton-template="table"><x-skeleton-screen variant="table" /></template>
    <template data-skeleton-template="cards"><x-skeleton-screen variant="cards" /></template>
    <template data-skeleton-template="form"><x-skeleton-screen variant="form" /></template>
    <template data-skeleton-template="profile"><x-skeleton-screen variant="profile" /></template>
    <template data-skeleton-template="detail"><x-skeleton-screen variant="detail" /></template>
  </div>
</div>
<button class="sidebar-backdrop" type="button" aria-label="Tutup navigasi" aria-hidden="true" tabindex="-1" inert></button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="{{ asset('js/recyclehub.js') }}"></script>
<script src="{{ asset('js/motion.js') }}" defer></script>
@if(session('success'))<script>Swal.fire({toast:true,position:'top-end',icon:'success',title:@json(session('success')),showConfirmButton:false,timer:3000,customClass:{popup:'rh-toast'},didOpen:toast=>{toast.setAttribute('role','status');toast.setAttribute('aria-live','polite')}})</script>@endif
@if($errors->any())<script>Swal.fire({toast:true,position:'top-end',icon:'error',title:@json($errors->first()),showConfirmButton:false,timer:4000,customClass:{popup:'rh-toast'},didOpen:toast=>{toast.setAttribute('role','alert');toast.setAttribute('aria-live','assertive')}})</script>@endif
<div id="async-page-scripts" hidden>@yield('scripts')</div>
</body></html>
