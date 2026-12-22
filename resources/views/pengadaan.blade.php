@extends('layouts.app')
@use('App\Support\Pilihan')

@section('judul', 'Pengadaan Barang')

@section('isi')
<div>
  <div class="card">
    <h2>1. Pengadaan Baru</h2>
    <form method="post" action="{{ route('pengadaan.store') }}" class="isian">
      @csrf
      <label>Vendor</label>
      <select name="vendor_idvendor" required>
        @foreach ($vendors as $v)
          <option value="{{ $v->idvendor }}">{{ $v->nama_vendor }}</option>
        @endforeach
      </select>
      <label>Dibuat oleh (User)</label>
      <select name="user_iduser" required>
        @foreach ($users as $u)
          <option value="{{ $u->iduser }}">{{ $u->username }}</option>
        @endforeach
      </select>
      <p><button class="btn" type="submit">Buat Pengadaan</button></p>
    </form>
  </div>

  <div class="card" style="margin-top:22px">
    <h2>2. Tambah Barang (SP)</h2>
    <form method="post" action="{{ route('pengadaan.detail') }}" class="isian">
      @csrf
      <label>Pengadaan (yang masih dipesan)</label>
      <select name="idpengadaan" id="sel-pengadaan" required>
        @foreach ($pengadaanBuka as $p)
          <option value="{{ $p->idpengadaan }}">#{{ $p->idpengadaan }} - {{ $p->nama_vendor }}</option>
        @endforeach
      </select>
      <label>Barang</label>
      <select name="idbarang" id="sel-barang" required>
        @foreach ($barang as $b)
          <option value="{{ $b->idbarang }}" data-harga="{{ $b->harga }}">{{ $b->nama }}</option>
        @endforeach
      </select>
      <label>Harga Satuan (Auto)</label>
      <input type="text" id="inp-harga-auto" readonly style="background:#eef6f4;font-weight:600">
      <label>Jumlah</label>
      <input type="number" name="jumlah" id="inp-jumlah" min="1" required>

      <div style="margin-top:14px;padding:12px 14px;border-radius:10px;background:#eef6f4;font-size:14px;line-height:1.7">
        <b>Preview sebelum disimpan</b>
        <div>Harga satuan: <span id="pv-harga">-</span></div>
        <div>Jumlah: <span id="pv-jumlah">-</span></div>
        <div>Subtotal: <b id="pv-subtotal">-</b></div>
        <div>PPN ({{ $ppnPersen }}%): <span id="pv-ppn">-</span></div>
        <div>Total + PPN: <b id="pv-total">-</b></div>
      </div>

      <p><button class="btn" type="submit" {{ count($pengadaanBuka) ? '' : 'disabled' }}>Tambah Barang</button></p>
      @if (!count($pengadaanBuka))
        <p class="kosong">Buat pengadaan dulu di form atas.</p>
      @endif
    </form>
  </div>
</div>

<div>
  <table>
    <caption style="text-align:left;font-weight:600;padding:0 0 8px">Stok Barang (Function fn_stok_barang)</caption>
    <tr><th>#</th><th>Nama</th><th>Harga Satuan</th><th>Stok</th></tr>
    @forelse ($barang as $b)
    <tr>
      <td>{{ $b->idbarang }}</td>
      <td>{{ $b->nama }}</td>
      <td>Rp {{ number_format($b->harga, 0, ',', '.') }}</td>
      <td>{{ $b->stok }}</td>
    </tr>
    @empty
    <tr><td colspan="4" class="kosong">Belum ada barang.</td></tr>
    @endforelse
  </table>

  <table style="margin-top:22px">
    <caption style="text-align:left;font-weight:600;padding:0 0 8px">Riwayat Pengadaan ({{ count($pengadaan) }} pengadaan)</caption>
    <tr><th>Pengadaan</th><th>Barang</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr>
    @forelse ($pengadaan as $p)
    <tr style="background:#eef6f4;font-weight:600">
      <td colspan="4">
        Pengadaan #{{ $p->idpengadaan }} &middot; {{ $p->waktu }} &middot; Vendor: {{ $p->nama_vendor }}
        &middot; {{ $p->username }}
        <br>
        <small style="font-weight:500">
          Subtotal: Rp {{ number_format($p->subtotal_nilai, 0, ',', '.') }}
          &middot; PPN ({{ $ppnPersen }}%): Rp {{ number_format($p->ppn, 0, ',', '.') }}
          &middot; <b>Total: Rp {{ number_format($p->total_nilai, 0, ',', '.') }}</b>
          @if ($p->total_pesan > 0)
            &middot; Diterima: {{ $p->total_terima }}/{{ $p->total_pesan }} (Sisa: {{ $p->sisa_total }})
          @endif
        </small>
        &middot; <span class="badge {{ $p->status === 'S' ? 'on' : ($p->status === 'B' ? 'warn' : 'off') }}">{{ Pilihan::STATUS_PENGADAAN[$p->status] ?? $p->status }}</span>
      </td>
      <td>
        @if ($p->status !== 'S')
          <a class="btn" href="{{ route('penerimaan.index', ['idpengadaan' => $p->idpengadaan]) }}">
            {{ $p->status === 'B' ? 'Terima Sisa' : 'Penerimaan' }}
          </a>
        @endif
      </td>
    </tr>
    @foreach ($detail[$p->idpengadaan] ?? [] as $d)
    <tr>
      <td></td>
      <td>{{ $d->nama }}</td>
      <td>Rp {{ number_format($d->harga_satuan, 0, ',', '.') }}</td>
      <td>{{ $d->jumlah }} <small style="color:#52606d">(diterima: {{ $d->sudah_diterima }})</small></td>
      <td>Rp {{ number_format($d->sub_total, 0, ',', '.') }}</td>
    </tr>
    @endforeach
    @empty
    <tr><td colspan="5" class="kosong">Belum ada pengadaan.</td></tr>
    @endforelse
  </table>
</div>

<script>
(function () {
  const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  const ppnPersen = {{ $ppnPersen }};
  const selBarang = document.getElementById('sel-barang');
  const inpHargaAuto = document.getElementById('inp-harga-auto');
  const inpJumlah = document.getElementById('inp-jumlah');

  function hitung() {
    const harga    = parseFloat(selBarang.selectedOptions[0]?.dataset.harga || 0);
    const jumlah   = parseInt(inpJumlah.value || 0, 10);
    const subtotal = harga * jumlah;
    const ppn      = Math.round(subtotal * ppnPersen / 100);
    const total    = subtotal + ppn;

    inpHargaAuto.value = rp(harga);
    document.getElementById('pv-harga').textContent    = rp(harga);
    document.getElementById('pv-jumlah').textContent   = jumlah > 0 ? jumlah : '-';
    document.getElementById('pv-subtotal').textContent = rp(subtotal);
    document.getElementById('pv-ppn').textContent      = rp(ppn);
    document.getElementById('pv-total').textContent    = rp(total);
  }

  [selBarang, inpJumlah].forEach(el => {
    el.addEventListener('input', hitung);
    el.addEventListener('change', hitung);
  });
  hitung();
})();
</script>
@endsection
