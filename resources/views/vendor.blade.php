@extends('layouts.app')
@use('App\Support\Pilihan')

@section('judul', 'Data Vendor')

@section('isi')
<div class="card">
  <h2>{{ $edit ? 'Ubah Vendor' : 'Vendor Baru' }}</h2>
  <form method="post" action="{{ $edit ? route('vendor.update', $edit->idvendor) : route('vendor.store') }}" class="isian">
    @csrf
    @if ($edit) @method('PUT') @endif
    <label>Nama Vendor</label>
    <input type="text" name="nama_vendor" maxlength="100" required value="{{ old('nama_vendor', $edit->nama_vendor ?? '') }}">
    <label>Badan Hukum</label>
    <select name="badan_hukum">
      @foreach (Pilihan::BADAN_HUKUM as $k => $v)
        <option value="{{ $k }}" {{ $edit && $edit->badan_hukum === $k ? 'selected' : '' }}>{{ $v }}</option>
      @endforeach
    </select>
    <label>Status</label>
    <select name="status">
      @foreach (Pilihan::STATUS_HURUF as $k => $v)
        <option value="{{ $k }}" {{ $edit && $edit->status === $k ? 'selected' : '' }}>{{ $v }}</option>
      @endforeach
    </select>
    <p><button class="btn" type="submit">{{ $edit ? 'Simpan Perubahan' : 'Simpan Data' }}</button>
    @if ($edit)<a class="btn abu" href="{{ route('vendor.index') }}">Batal</a>@endif</p>
  </form>
</div>

<table>
  <tr><th>#</th><th>Nama Vendor</th><th>Badan Hukum</th><th>Status</th><th>Aksi</th></tr>
  @forelse ($data as $r)
  <tr>
    <td>{{ $r->idvendor }}</td>
    <td>{{ $r->nama_vendor }}</td>
    <td>{{ Pilihan::BADAN_HUKUM[$r->badan_hukum] ?? $r->badan_hukum }}</td>
    <td><span class="badge {{ $r->status === 'A' ? 'on' : 'off' }}">{{ Pilihan::STATUS_HURUF[$r->status] ?? $r->status }}</span></td>
    <td class="aksi">
      <a class="aksi-link" href="{{ route('vendor.index', ['edit' => $r->idvendor]) }}">Ubah</a>
      <form method="post" action="{{ route('vendor.destroy', $r->idvendor) }}" onsubmit="return confirm('Hapus vendor ini?')">
        @csrf @method('DELETE')
        <button class="aksi-link hapus" type="submit">Hapus</button>
      </form>
    </td>
  </tr>
  @empty
  <tr><td colspan="5" class="kosong">Belum ada data.</td></tr>
  @endforelse
</table>
@endsection
