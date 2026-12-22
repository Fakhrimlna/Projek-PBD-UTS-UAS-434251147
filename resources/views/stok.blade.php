@extends('layouts.app')

@section('judul', 'Penjualan')

@section('isi')
<div>
  <div class="card">
    <h2>1. Penjualan Baru</h2>
  <p style="margin:0 0 8px;font-size:13px;color:#5b6b68">Waktu transaksi: <b class="jam-live"></b></p>
    <form method="post" action="{{ route('stok.penjualan') }}" class="isian">
      @csrf
      <label>Kasir (User)</label>
      <select name="iduser" required>
        @foreach ($users as $u)
          <option value="{{ $u->iduser }}">{{ $u->username }}</option>
        @endforeach
      </select>
      <label>Margin Penjualan</label>
      <select name="idmargin" required>
        @foreach ($margins as $m)
          <option value="{{ $m->idmargin_penjualan }}">{{ $m->persen }}%</option>
        @endforeach
      </select>
      <p><button class="btn" type="submit">Buat Penjualan</button></p>
    </form>
  </div>

  <div class="card" style="margin-top:22px">
    <h2>2. Tambah Detail (SP + Trigger)</h2>
    <form method="post" action="{{ route('stok.detail') }}" class="isian">
      @csrf
      <label>Penjualan</label>
      <select name="idpenjualan" id="sel-nota" required>
        @foreach ($penjualan as $p)
          <option value="{{ $p->idpenjualan }}" data-persen="{{ $p->persen }}">#{{ $p->idpenjualan }} - {{ $p->created_at }} (margin {{ $p->persen }}%)</option>
        @endforeach
      </select>
      <label>Barang</label>
      <select name="idbarang" id="sel-barang" required>
        @foreach ($barang as $b)
          <option value="{{ $b->idbarang }}" data-harga="{{ $b->harga }}">{{ $b->nama }}</option>
        @endforeach
      </select>
      <label>Jumlah</label>
      <input type="number" name="jumlah" id="inp-jumlah" min="1" required>

      <div style="margin-top:14px;padding:12px 14px;border-radius:10px;background:#eef6f4;font-size:14px;line-height:1.7">
        <b>Preview sebelum disimpan</b>
        <div>Harga satuan: <span id="pv-harga">-</span></div>
        <div>Jumlah: <span id="pv-jumlah">-</span></div>
        <div>Total harga: <b id="pv-total">-</b></div>
        <div>Margin (<span id="pv-persen">0</span>%): <span id="pv-margin">-</span></div>
        <div>Total + margin: <b id="pv-total-margin">-</b></div>
      </div>
      <p><button class="btn" type="submit" {{ count($penjualan) ? '' : 'disabled' }}>Simpan Detail</button></p>
      @if (!count($penjualan))
        <p class="kosong">Buat penjualan dulu di form atas.</p>
      @endif
    </form>
  </div>
</div>

<div>
  <table>
    <caption style="text-align:left;font-weight:600;padding:0 0 8px">Stok Barang (Function fn_stok_barang)</caption>
    <tr><th>#</th><th>Nama</th><th>Satuan</th><th>Harga</th><th>Stok</th><th>Aksi</th></tr>
    @forelse ($barang as $b)
    <tr>
      <td>{{ $b->idbarang }}</td>
      <td>{{ $b->nama }}</td>
      <td>{{ $b->nama_satuan }}</td>
      <td>Rp {{ number_format($b->harga, 0, ',', '.') }}</td>
      <td>{{ $b->stok }}</td>
      <td class="aksi"><a class="aksi-link" href="{{ route('kartu-stok.index', ['idbarang' => $b->idbarang]) }}">Kartu Stok</a></td>
    </tr>
    @empty
    <tr><td colspan="6" class="kosong">Belum ada barang.</td></tr>
    @endforelse
  </table>

  <table style="margin-top:22px">
    <caption style="text-align:left;font-weight:600;padding:0 0 8px">Riwayat Transaksi Penjualan ({{ count($transaksi) }} transaksi)</caption>
    <tr><th>Nota</th><th>Barang</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr>
    @forelse ($transaksi as $t)
    <tr style="background:#eef6f4;font-weight:600">
      <td colspan="5">
        Nota #{{ $t->idpenjualan }} &middot; {{ $t->created_at }} &middot; Kasir: {{ $t->username }}
        &middot; Total: Rp {{ number_format($t->total_nilai, 0, ',', '.') }}
      </td>
    </tr>
    @foreach ($detail[$t->idpenjualan] ?? [] as $d)
    <tr>
      <td></td>
      <td>{{ $d->nama }}</td>
      <td>Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
      <td>{{ $d->jumlah }}</td>
      <td>Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
    </tr>
    @endforeach
    @empty
    <tr><td colspan="5" class="kosong">Belum ada transaksi.</td></tr>
    @endforelse
  </table>
</div>

<script>
(function () {
  const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  const selNota   = document.getElementById('sel-nota');
  const selBarang = document.getElementById('sel-barang');
  const inpJumlah = document.getElementById('inp-jumlah');

  function hitung() {
    const harga  = parseFloat(selBarang.selectedOptions[0]?.dataset.harga || 0);
    const persen = parseFloat(selNota.selectedOptions[0]?.dataset.persen || 0);
    const jumlah = parseInt(inpJumlah.value || 0, 10);
    const total  = harga * jumlah;
    const margin = total * persen / 100;

    document.getElementById('pv-harga').textContent = rp(harga);
    document.getElementById('pv-jumlah').textContent = jumlah > 0 ? jumlah : '-';
    document.getElementById('pv-total').textContent = rp(total);
    document.getElementById('pv-persen').textContent = persen;
    document.getElementById('pv-margin').textContent = rp(margin);
    document.getElementById('pv-total-margin').textContent = rp(total + margin);
  }

  [selNota, selBarang, inpJumlah].forEach(el => {
    el.addEventListener('input', hitung);
    el.addEventListener('change', hitung);
  });
  hitung();
})();
</script>
@endsection
