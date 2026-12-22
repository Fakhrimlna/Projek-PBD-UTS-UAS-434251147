@extends('layouts.app')

@section('judul', 'Dashboard')

@section('isi')
<p class="salam">Ringkasan data master. Klik kartu untuk mengelola datanya.</p>
<div class="ringkas">
  <a href="{{ route('satuan.index') }}"><b>{{ $jml['satuan'] }}</b><span>Satuan</span></a>
  <a href="{{ route('role.index') }}"><b>{{ $jml['role'] }}</b><span>Role</span></a>
  <a href="{{ route('vendor.index') }}"><b>{{ $jml['vendor'] }}</b><span>Vendor</span></a>
  <a href="{{ route('barang.index') }}"><b>{{ $jml['barang'] }}</b><span>Barang</span></a>
  <a href="{{ route('user.index') }}"><b>{{ $jml['user'] }}</b><span>Pengguna</span></a>
  <a href="{{ route('margin.index') }}"><b>{{ $jml['margin'] }}</b><span>Margin Penjualan</span></a>
</div>
@endsection
