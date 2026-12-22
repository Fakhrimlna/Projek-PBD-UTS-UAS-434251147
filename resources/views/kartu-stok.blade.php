@extends('layouts.app')
@use('App\Support\Pilihan')

@section('judul', 'Kartu Stok')

@section('isi')
<div>
  <div class="card">
    <h2>Filter Kartu Stok</h2>
    <form method="get" action="{{ route('kartu-stok.index') }}" class="isian">
      <label>Pilih Barang</label>
      <select name="idbarang" onchange="this.form.submit()">
        @foreach ($barang as $b)
          <option value="{{ $b->idbarang }}" {{ (string) $idCek === (string) $b->idbarang ? 'selected' : '' }}>
            #{{ $b->idbarang }} - {{ $b->nama }} (Stok: {{ $b->stok }})
          </option>
        @endforeach
      </select>
      <p><button class="btn" type="submit">Tampilkan</button></p>
    </form>

    @if ($barangAktif)
    <div style="margin-top:14px;padding:12px 14px;border-radius:10px;background:#eef6f4;font-size:14px;line-height:1.7">
      <b>Ringkasan Barang</b>
      <div>Nama: <b>{{ $barangAktif->nama }}</b></div>
      <div>Satuan: {{ $barangAktif->nama_satuan }}</div>
      <div>Harga: Rp {{ number_format($barangAktif->harga, 0, ',', '.') }}</div>
      <div>Total Masuk: <b style="color:#065f46">+{{ $totalMasuk }}</b></div>
      <div>Total Keluar: <b style="color:#b91c1c">-{{ $totalKeluar }}</b></div>
      <div>Stok Saat Ini (fn_stok_barang): <b>{{ $barangAktif->stok }}</b></div>
    </div>
    @endif
  </div>
</div>

<div>
  @if ($idCek)
  <table>
    <caption style="text-align:left;font-weight:600;padding:0 0 8px">Kartu Stok Barang #{{ $idCek }} (SP sp_kartu_stok_barang)</caption>
    <tr><th>#</th><th>Barang</th><th>Jenis</th><th>ID Transaksi</th><th>Masuk</th><th>Keluar</th><th>Stock</th><th>Waktu</th></tr>
    @forelse ($kartu as $k)
    <tr>
      <td>{{ $k->idkartu_stok }}</td>
      <td>{{ $k->nama }}</td>
      <td>
        <span class="badge {{ $k->jenis_transaksi === 'P' ? 'on' : 'off' }}">
          {{ Pilihan::JENIS_TRANSAKSI[$k->jenis_transaksi] ?? $k->jenis_transaksi }}
        </span>
      </td>
      <td>{{ $k->idtransaksi }}</td>
      <td>{{ $k->masuk }}</td>
      <td>{{ $k->keluar }}</td>
      <td><b>{{ $k->stock }}</b></td>
      <td>{{ $k->created_at }}</td>
    </tr>
    @empty
    <tr><td colspan="8" class="kosong">Belum ada catatan kartu stok untuk barang ini.</td></tr>
    @endforelse
  </table>
  @endif

  <table style="margin-top:22px">
    <caption style="text-align:left;font-weight:600;padding:0 0 8px">Stok Semua Barang (Function fn_stok_barang)</caption>
    <tr><th>#</th><th>Nama</th><th>Satuan</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr>
    @forelse ($barang as $b)
    <tr>
      <td>{{ $b->idbarang }}</td>
      <td>{{ $b->nama }}</td>
      <td>{{ $b->nama_satuan }}</td>
      <td>Rp {{ number_format($b->harga, 0, ',', '.') }}</td>
      <td><b>{{ $b->stok }}</b></td>
      <td class="aksi"><a class="aksi-link" href="{{ route('kartu-stok.index', ['idbarang' => $b->idbarang]) }}">Lihat Kartu Stok</a></td>
    </tr>
    @empty
    <tr><td colspan="6" class="kosong">Belum ada barang.</td></tr>
    @endforelse
  </table>
</div>
@endsection
