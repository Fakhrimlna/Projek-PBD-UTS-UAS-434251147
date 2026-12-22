<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('judul') | Inventori PBD</title>
<link rel="stylesheet" href="{{ asset('style.css') }}">
</head>
<body>
<aside class="sisi">
  <div class="merek">
    <span class="logo">IV</span>
    <div><strong>Inventori PBD</strong><small>Data Master</small></div>
  </div>
  <ul class="menu">
    <li><a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'aktif' : '' }}">Dashboard</a></li>
    <li><a href="{{ route('satuan.index') }}" class="{{ request()->routeIs('satuan.*') ? 'aktif' : '' }}">Satuan</a></li>
    <li><a href="{{ route('role.index') }}" class="{{ request()->routeIs('role.*') ? 'aktif' : '' }}">Role</a></li>
    <li><a href="{{ route('vendor.index') }}" class="{{ request()->routeIs('vendor.*') ? 'aktif' : '' }}">Vendor</a></li>
    <li><a href="{{ route('barang.index') }}" class="{{ request()->routeIs('barang.*') ? 'aktif' : '' }}">Barang</a></li>
    <li><a href="{{ route('user.index') }}" class="{{ request()->routeIs('user.*') ? 'aktif' : '' }}">Pengguna</a></li>
    <li><a href="{{ route('margin.index') }}" class="{{ request()->routeIs('margin.*') ? 'aktif' : '' }}">Margin Penjualan</a></li>
    <li><a href="{{ route('pengadaan.index') }}" class="{{ request()->routeIs('pengadaan.*') ? 'aktif' : '' }}">Pengadaan Barang</a></li>
    <li><a href="{{ route('penerimaan.index') }}" class="{{ request()->routeIs('penerimaan.*') ? 'aktif' : '' }}">Penerimaan Barang</a></li>
    <li><a href="{{ route('stok.index') }}" class="{{ request()->routeIs('stok.*') ? 'aktif' : '' }}">Penjualan</a></li>
    <li><a href="{{ route('kartu-stok.index') }}" class="{{ request()->routeIs('kartu-stok.*') ? 'aktif' : '' }}">Kartu Stok</a></li>
  </ul>
</aside>
<main class="utama">
  <header class="atas">
    <h1>@yield('judul')</h1>
    <span class="jejak">Inventori / @yield('judul') &middot; <b class="jam-live"></b></span>
  </header>
  <div class="konten">
    @if (session('pesan'))
      <div class="alert {{ session('tipe') === 'err' ? 'err' : 'ok' }}">{{ session('pesan') }}</div>
    @endif
    @if ($errors->any())
      <div class="alert err">{{ $errors->first() }}</div>
    @endif
    @yield('isi')
  </div>
</main>
<script>
(function () {
  const els = document.querySelectorAll('.jam-live');
  function tick() {
    const t = new Date().toLocaleString('id-ID', {
      day: '2-digit', month: 'short', year: 'numeric',
      hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false
    });
    els.forEach(el => el.textContent = t);
  }
  tick();
  setInterval(tick, 1000);
})();
</script>
</body>
</html>
