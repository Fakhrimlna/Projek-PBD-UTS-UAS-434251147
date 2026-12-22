@extends('layouts.app')

@section('judul', 'Pengguna')

@section('isi')
<div class="card">
  <h2>{{ $edit ? 'Ubah Pengguna' : 'Pengguna Baru' }}</h2>
  <form method="post" action="{{ $edit ? route('user.update', $edit->iduser) : route('user.store') }}" class="isian">
    @csrf
    @if ($edit) @method('PUT') @endif
    <label>Username</label>
    <input type="text" name="username" maxlength="45" required value="{{ old('username', $edit->username ?? '') }}">
    <label>Password {{ $edit ? '(kosongkan jika tidak diubah)' : '' }}</label>
    <input type="password" name="password" maxlength="60" {{ $edit ? '' : 'required' }}>
    <label>Role</label>
    <select name="idrole" required>
      @foreach ($daftarRole as $r)
        <option value="{{ $r->idrole }}" {{ $edit && (int) $edit->idrole === (int) $r->idrole ? 'selected' : '' }}>{{ $r->nama_role }}</option>
      @endforeach
    </select>
    <p><button class="btn" type="submit">{{ $edit ? 'Simpan Perubahan' : 'Simpan Data' }}</button>
    @if ($edit)<a class="btn abu" href="{{ route('user.index') }}">Batal</a>@endif</p>
  </form>
</div>

<table>
  <tr><th>#</th><th>Username</th><th>Role</th><th>Aksi</th></tr>
  @forelse ($data as $r)
  <tr>
    <td>{{ $r->iduser }}</td>
    <td>{{ $r->username }}</td>
    <td>{{ $r->nama_role }}</td>
    <td class="aksi">
      <a class="aksi-link" href="{{ route('user.index', ['edit' => $r->iduser]) }}">Ubah</a>
      <form method="post" action="{{ route('user.destroy', $r->iduser) }}" onsubmit="return confirm('Hapus user ini?')">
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
