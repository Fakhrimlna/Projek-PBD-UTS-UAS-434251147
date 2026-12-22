@extends('layouts.app')
@use('App\Support\Pilihan')

@section('judul', 'Penerimaan Barang')

@section('isi')
<div>
  <div class="card">
    <h2>Terima Barang Pengadaan</h2>
    <p style="margin:0 0 8px;font-size:13px;color:#5b6b68">Waktu penerimaan: <b class="jam-live"></b></p>

    <form method="post" action="{{ route('penerimaan.store') }}" class="isian" onsubmit="return confirm('Proses penerimaan barang ini? Stok kartu stok akan bertambah sesuai jumlah yang diterima.')">
      @csrf
      <label>Pengadaan (Belum Selesai)</label>
      <select name="idpengadaan" id="sel-pengadaan" required onchange="window.location='{{ route('penerimaan.index') }}?idpengadaan=' + this.value">
        @foreach ($pengadaanBuka as $p)
          <option value="{{ $p->idpengadaan }}" {{ (string) $idPilih === (string) $p->idpengadaan ? 'selected' : '' }}>
            #{{ $p->idpengadaan }} - {{ $p->nama_vendor }} (Sisa: {{ $p->sisa_total }}/{{ $p->total_pesan }})
          </option>
        @endforeach
      </select>

      <label>Diterima oleh (User)</label>
      <select name="iduser" required>
        @foreach ($users as $u)
          <option value="{{ $u->iduser }}" {{ (string) old('iduser') === (string) $u->iduser ? 'selected' : '' }}>{{ $u->username }}</option>
        @endforeach
      </select>

      @if ($pengadaanAktif)
        <div style="display:flex;justify-content:space-between;align-items:center;margin-top:14px">
          <span style="font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.04em;color:#52606d">Daftar Barang Pengadaan</span>
          <span style="font-size:12px">
            <button type="button" class="aksi-link" id="btn-isi-semua">Isi Sisa</button>
            <button type="button" class="aksi-link hapus" id="btn-nolkan">Nolkan</button>
          </span>
        </div>

        @forelse ($itemPengadaan as $it)
          <div style="margin-top:8px;padding:10px;border:1px solid #d5e5e1;border-radius:8px;background:#fafcfb">
            <div style="font-weight:600;color:#134e4a">{{ $it->nama }}</div>
            <div style="font-size:12px;color:#52606d;margin:2px 0 6px">
              Pesan: <b>{{ $it->jumlah_pesan }}</b> &middot;
              Diterima: <b>{{ $it->sudah_diterima }}</b> &middot;
              Sisa: <b style="color:#92400e">{{ $it->sisa }}</b> {{ $it->nama_satuan }}
              <br>Harga: Rp {{ number_format($it->harga_satuan, 0, ',', '.') }}
            </div>
            @if ((int) $it->sisa > 0)
              <label style="margin:4px 0 3px">Jumlah Terima Sekarang (maks {{ $it->sisa }})</label>
              <input type="number" class="inp-terima" name="terima[{{ $it->idbarang }}]"
                     value="{{ old('terima.' . $it->idbarang, $it->sisa) }}"
                     min="0" max="{{ $it->sisa }}"
                     data-sisa="{{ $it->sisa }}" data-harga="{{ $it->harga_satuan }}">
            @else
              <span class="badge on">Sudah diterima semua</span>
              <input type="hidden" name="terima[{{ $it->idbarang }}]" value="0">
            @endif
          </div>
        @empty
          <p class="kosong" style="margin-top:10px">Pengadaan ini belum memiliki barang.</p>
        @endforelse

        <div style="margin-top:14px;padding:12px 14px;border-radius:10px;background:#eef6f4;font-size:13px;line-height:1.7">
          <b>Preview Penerimaan Kali Ini</b>
          <div>Total diterima sekarang: <b id="pv-qty">0 unit</b> (<span id="pv-nilai">Rp 0</span>)</div>
          <div>Sisa setelah penerimaan ini: <b id="pv-sisa">0 unit</b></div>
          <div>Status pengadaan: <span id="pv-status" class="badge off">-</span></div>
        </div>
      @endif

      <p><button class="btn" type="submit" {{ count($pengadaanBuka) && count($itemPengadaan) ? '' : 'disabled' }}>Simpan Penerimaan</button></p>
      @if (!count($pengadaanBuka))
        <p class="kosong">Tidak ada pengadaan yang menunggu penerimaan.</p>
      @endif
    </form>
  </div>
</div>

<div>
  <table>
    <caption style="text-align:left;font-weight:600;padding:0 0 8px">Pengadaan Belum Selesai ({{ count($pengadaanBuka) }})</caption>
    <tr><th>#</th><th>Waktu</th><th>Vendor</th><th>Dipesan</th><th>Diterima</th><th>Sisa</th><th>Status</th><th>Aksi</th></tr>
    @forelse ($pengadaanBuka as $p)
    <tr>
      <td>#{{ $p->idpengadaan }}</td>
      <td>{{ $p->waktu }}</td>
      <td>{{ $p->nama_vendor }}</td>
      <td>{{ $p->total_pesan }}</td>
      <td>{{ $p->total_terima }}</td>
      <td><b>{{ $p->sisa_total }}</b></td>
      <td>
        <span class="badge {{ $p->status === 'B' ? 'warn' : 'off' }}">
          {{ Pilihan::STATUS_PENGADAAN[$p->status] ?? $p->status }}
        </span>
      </td>
      <td class="aksi"><a class="aksi-link" href="{{ route('penerimaan.index', ['idpengadaan' => $p->idpengadaan]) }}">Pilih</a></td>
    </tr>
    @empty
    <tr><td colspan="8" class="kosong">Semua pengadaan sudah selesai diterima.</td></tr>
    @endforelse
  </table>

  <table style="margin-top:22px">
    <caption style="text-align:left;font-weight:600;padding:0 0 8px">Riwayat Penerimaan ({{ count($penerimaan) }} penerimaan)</caption>
    <tr><th>Penerimaan</th><th>Barang</th><th>Harga Satuan</th><th>Jumlah Terima</th><th>Subtotal</th></tr>
    @forelse ($penerimaan as $pr)
    <tr style="background:#eef6f4;font-weight:600">
      <td colspan="5">
        Penerimaan #{{ $pr->idpenerimaan }} &middot; {{ $pr->created_at }} &middot; Pengadaan #{{ $pr->idpengadaan }}
        &middot; Vendor: {{ $pr->nama_vendor }} &middot; Penerima: {{ $pr->username }}
        <br>
        <small style="font-weight:500">
          Batch ini: {{ $pr->jumlah_batch }} unit (Rp {{ number_format($pr->nilai_batch, 0, ',', '.') }})
          &middot; Progress Pengadaan: {{ $pr->total_terima }}/{{ $pr->total_pesan }} unit
          @if ((int) $pr->sisa_pengadaan > 0)
            (<b>Sisa belum diterima: {{ $pr->sisa_pengadaan }} unit</b>)
          @else
            (<b>Lengkap</b>)
          @endif
        </small>
        &middot;
        <span class="badge {{ $pr->status === 'S' ? 'on' : 'warn' }}">
          {{ Pilihan::STATUS_PENERIMAAN[$pr->status] ?? $pr->status }}
        </span>
      </td>
    </tr>
    @foreach ($detailPenerimaan[$pr->idpenerimaan] ?? [] as $d)
    <tr>
      <td></td>
      <td>{{ $d->nama }}</td>
      <td>Rp {{ number_format($d->harga_satuan_terima, 0, ',', '.') }}</td>
      <td>{{ $d->jumlah_terima }}</td>
      <td>Rp {{ number_format($d->sub_total_terima, 0, ',', '.') }}</td>
    </tr>
    @endforeach
    @empty
    <tr><td colspan="5" class="kosong">Belum ada penerimaan barang.</td></tr>
    @endforelse
  </table>
</div>

<script>
(function () {
  const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
  const inputs = Array.from(document.querySelectorAll('.inp-terima'));
  const totalSisaSebelum = inputs.reduce((acc, el) => acc + parseInt(el.dataset.sisa || 0, 10), 0);

  function hitung() {
    let qtySekarang = 0;
    let nilaiSekarang = 0;

    inputs.forEach(el => {
      const maks = parseInt(el.dataset.sisa || 0, 10);
      let v = parseInt(el.value || 0, 10);
      if (isNaN(v) || v < 0) v = 0;
      if (v > maks) v = maks;
      qtySekarang += v;
      nilaiSekarang += v * parseFloat(el.dataset.harga || 0);
    });

    const sisaSesudah = Math.max(0, totalSisaSebelum - qtySekarang);
    const pvQty = document.getElementById('pv-qty');
    const pvNilai = document.getElementById('pv-nilai');
    const pvSisa = document.getElementById('pv-sisa');
    const pvStatus = document.getElementById('pv-status');

    if (!pvQty) return;
    pvQty.textContent = qtySekarang + ' unit';
    pvNilai.textContent = rp(nilaiSekarang);
    pvSisa.textContent = sisaSesudah + ' unit';

    if (qtySekarang === 0) {
      pvStatus.className = 'badge off';
      pvStatus.textContent = 'Belum ada jumlah terima';
    } else if (sisaSesudah === 0) {
      pvStatus.className = 'badge on';
      pvStatus.textContent = 'Selesai (Semua diterima)';
    } else {
      pvStatus.className = 'badge warn';
      pvStatus.textContent = 'Sebagian (Masih ada sisa ' + sisaSesudah + ' unit)';
    }
  }

  inputs.forEach(el => {
    el.addEventListener('input', hitung);
    el.addEventListener('change', hitung);
  });

  document.getElementById('btn-isi-semua')?.addEventListener('click', () => {
    inputs.forEach(el => { el.value = el.dataset.sisa; });
    hitung();
  });
  document.getElementById('btn-nolkan')?.addEventListener('click', () => {
    inputs.forEach(el => { el.value = 0; });
    hitung();
  });

  hitung();
})();
</script>
@endsection
