@extends('layouts.app')
@use('App\Support\Pilihan')

@section('judul', 'Data Satuan')

@section('isi')
<div class="card">
  <h2>{{ $edit ? 'Ubah Satuan' : 'Satuan Baru' }}</h2>
  <form method="post" action="{{ $edit ? route('satuan.update', $edit->idsatuan) : route('satuan.store') }}" class="isian">
    @csrf
    @if ($edit) @method('PUT') @endif
    <label>Nama Satuan</label>
    <input type="text" name="nama_satuan" maxlength="45" required value="{{ old('nama_satuan', $edit->nama_satuan ?? '') }}">
    <label>Status</label>
    <select name="status">
      @foreach (Pilihan::STATUS_ANGKA as $k => $v)
        <option value="{{ $k }}" {{ $edit && (string) $edit->status === (string) $k ? 'selected' : '' }}>{{ $v }}</option>
      @endforeach
    </select>
    <p><button class="btn" type="submit">{{ $edit ? 'Simpan Perubahan' : 'Simpan Data' }}</button>
    @if ($edit)<a class="btn abu" href="{{ route('satuan.index') }}">Batal</a>@endif</p>
  </form>
</div>

<table>
  <tr><th>#</th><th>Nama Satuan</th><th>Status</th><th>Aksi</th></tr>
  @forelse ($data as $r)
  <tr>
    <td>{{ $r->idsatuan }}</td>
    <td>{{ $r->nama_satuan }}</td>
    <td><span class="badge {{ (int) $r->status === 1 ? 'on' : 'off' }}">{{ Pilihan::STATUS_ANGKA[$r->status] ?? $r->status }}</span></td>
    <td class="aksi">
      <a class="aksi-link" href="{{ route('satuan.index', ['edit' => $r->idsatuan]) }}">Ubah</a>
      <form method="post" action="{{ route('satuan.destroy', $r->idsatuan) }}" onsubmit="return confirm('Hapus satuan ini?')">
        @csrf @method('DELETE')
        <button class="aksi-link hapus" type="submit">Hapus</button>
      </form>
    </td>
  </tr>
  @empty
  <tr><td colspan="4" class="kosong">Belum ada data.</td></tr>
  @endforelse
</table>
@endsection
