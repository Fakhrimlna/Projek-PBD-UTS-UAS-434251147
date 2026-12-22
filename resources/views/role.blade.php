@extends('layouts.app')

@section('judul', 'Data Role')

@section('isi')
<div class="card">
  <h2>{{ $edit ? 'Ubah Role' : 'Role Baru' }}</h2>
  <form method="post" action="{{ $edit ? route('role.update', $edit->idrole) : route('role.store') }}" class="isian">
    @csrf
    @if ($edit) @method('PUT') @endif
    <label>Nama Role</label>
    <input type="text" name="nama_role" maxlength="100" required value="{{ old('nama_role', $edit->nama_role ?? '') }}">
    <p><button class="btn" type="submit">{{ $edit ? 'Simpan Perubahan' : 'Simpan Data' }}</button>
    @if ($edit)<a class="btn abu" href="{{ route('role.index') }}">Batal</a>@endif</p>
  </form>
</div>

<table>
  <tr><th>#</th><th>Nama Role</th><th>Aksi</th></tr>
  @forelse ($data as $r)
  <tr>
    <td>{{ $r->idrole }}</td>
    <td>{{ $r->nama_role }}</td>
    <td class="aksi">
      <a class="aksi-link" href="{{ route('role.index', ['edit' => $r->idrole]) }}">Ubah</a>
      <form method="post" action="{{ route('role.destroy', $r->idrole) }}" onsubmit="return confirm('Hapus role ini?')">
        @csrf @method('DELETE')
        <button class="aksi-link hapus" type="submit">Hapus</button>
      </form>
    </td>
  </tr>
  @empty
  <tr><td colspan="3" class="kosong">Belum ada data.</td></tr>
  @endforelse
</table>
@endsection
