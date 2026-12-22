@extends('layouts.app')
@use('App\Support\Pilihan')

@section('judul', 'Data Barang')

@section('isi')
<div class="card">
  <h2>{{ $edit ? 'Ubah Barang' : 'Barang Baru' }}</h2>
  <form method="post" action="{{ $edit ? route('barang.update', $edit->idbarang) : route('barang.store') }}" class="isian">
    @csrf
    @if ($edit) @method('PUT') @endif
    <label>Jenis</label>
    <select name="jenis">
      @foreach (Pilihan::JENIS_BARANG as $k => $v)
        <option value="{{ $k }}" {{ $edit && $edit->jenis === $k ? 'selected' : '' }}>{{ $v }}</option>
      @endforeach
    </select>
    <label>Nama Barang</label>
    <input type="text" name="nama" maxlength="45" required value="{{ old('nama', $edit->nama ?? '') }}">
    <label>Satuan</label>
    <select name="idsatuan" required>
      @foreach ($daftarSatuan as $s)
        <option value="{{ $s->idsatuan }}" {{ $edit && (int) $edit->idsatuan === (int) $s->idsatuan ? 'selected' : '' }}>{{ $s->nama_satuan }}</option>
      @endforeach
    </select>
    <label>Status</label>
    <select name="status">
      @foreach (Pilihan::STATUS_ANGKA as $k => $v)
        <option value="{{ $k }}" {{ $edit && (string) $edit->status === (string) $k ? 'selected' : '' }}>{{ $v }}</option>
      @endforeach
    </select>
    <label>Harga (Rp)</label>
    <input type="number" name="harga" min="0" required value="{{ old('harga', $edit->harga ?? '') }}">
    <p><button class="btn" type="submit">{{ $edit ? 'Simpan Perubahan' : 'Simpan Data' }}</button>
    @if ($edit)<a class="btn abu" href="{{ route('barang.index') }}">Batal</a>@endif</p>
  </form>
</div>

<table>
  <tr><th>#</th><th>Jenis</th><th>Nama</th><th>Satuan</th><th>Status</th><th>Harga</th><th>Aksi</th></tr>
  @forelse ($data as $r)
  <tr>
    <td>{{ $r->idbarang }}</td>
    <td>{{ Pilihan::JENIS_BARANG[$r->jenis] ?? $r->jenis }}</td>
    <td>{{ $r->nama }}</td>
    <td>{{ $r->nama_satuan }}</td>
    <td><span class="badge {{ (int) $r->status === 1 ? 'on' : 'off' }}">{{ Pilihan::STATUS_ANGKA[$r->status] ?? $r->status }}</span></td>
    <td>Rp {{ number_format($r->harga, 0, ',', '.') }}</td>
    <td class="aksi">
      <a class="aksi-link" href="{{ route('barang.index', ['edit' => $r->idbarang]) }}">Ubah</a>
      <form method="post" action="{{ route('barang.destroy', $r->idbarang) }}" onsubmit="return confirm('Hapus barang ini?')">
        @csrf @method('DELETE')
        <button class="aksi-link hapus" type="submit">Hapus</button>
      </form>
    </td>
  </tr>
  @empty
  <tr><td colspan="7" class="kosong">Belum ada data.</td></tr>
  @endforelse
</table>
@endsection
