@extends('layouts.app')
@use('App\Support\Pilihan')

@section('judul', 'Margin Penjualan')

@section('isi')
<div class="card">
  <h2>Margin Baru</h2>
  <form method="post" action="{{ route('margin.store') }}" class="isian">
    @csrf
    <label>Persen (%)</label>
    <input type="number" name="persen" step="0.01" min="0" required value="{{ old('persen') }}">
    <label>Status</label>
    <select name="status">
      @foreach (Pilihan::STATUS_ANGKA as $k => $v)
        <option value="{{ $k }}">{{ $v }}</option>
      @endforeach
    </select>
    <label>Dibuat oleh (User)</label>
    <select name="iduser" required>
      @foreach ($daftarUser as $u)
        <option value="{{ $u->iduser }}">{{ $u->username }}</option>
      @endforeach
    </select>
    <p><button class="btn" type="submit">Simpan Data</button></p>
  </form>
</div>

<table>
  <tr><th>#</th><th>Created At</th><th>Persen</th><th>Status</th><th>User</th><th>Updated At</th><th>Aksi</th></tr>
  @forelse ($data as $r)
  <tr>
    <td>{{ $r->idmargin_penjualan }}</td>
    <td>{{ $r->created_at }}</td>
    <td>{{ $r->persen }}%</td>
    <td><span class="badge {{ (int) $r->status === 1 ? 'on' : 'off' }}">{{ Pilihan::STATUS_ANGKA[$r->status] ?? $r->status }}</span></td>
    <td>{{ $r->username }}</td>
    <td>{{ $r->updated_at }}</td>
    <td class="aksi">
      {{-- tombol Aktif: menonaktifkan margin lain secara otomatis --}}
      <form method="post" action="{{ route('margin.status', $r->idmargin_penjualan) }}">
        @csrf
        <input type="hidden" name="status" value="1">
        <button class="aksi-link" type="submit" {{ (int) $r->status === 1 ? 'disabled style=opacity:.4;cursor:default' : '' }}>Aktif</button>
      </form>
      <form method="post" action="{{ route('margin.status', $r->idmargin_penjualan) }}">
        @csrf
        <input type="hidden" name="status" value="0">
        <button class="aksi-link" type="submit" {{ (int) $r->status === 0 ? 'disabled style=opacity:.4;cursor:default' : '' }}>Nonaktif</button>
      </form>
      <form method="post" action="{{ route('margin.destroy', $r->idmargin_penjualan) }}" onsubmit="return confirm('Hapus margin ini?')">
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
