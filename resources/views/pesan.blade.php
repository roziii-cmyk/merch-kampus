@extends('layouts.app')

@section('title', 'Form Pesanan Souvenir')

@section('content')
<div class="container py-5">
    <div class="card card-soft mx-auto" style="max-width: 42rem">
        <div class="card-body p-4 p-lg-5">
            <h1 class="h3 fw-bold mb-2">Form Pesanan Souvenir</h1>
            <p class="text-body-secondary mb-4">Pilih provinsi dan kota tujuan pengiriman.</p>

            @if (empty($provinsi))
                <div class="alert alert-warning">
                    Daftar provinsi sedang tidak dapat dimuat dari API wilayah. Pastikan koneksi internet aktif lalu muat ulang halaman.
                </div>
            @endif

            <form>
                <div class="mb-3">
                    <label for="nama" class="form-label fw-semibold">Nama penerima</label>
                    <input type="text" id="nama" name="nama" class="form-control" placeholder="Masukkan nama lengkap">
                </div>

                <div class="mb-3">
                    <label for="provinsi" class="form-label fw-semibold">Provinsi</label>
                    <select id="provinsi" name="provinsi" class="form-select">
                        <option value="">Pilih provinsi</option>
                        @foreach ($provinsi as $p)
                            <option value="{{ $p['id'] }}">{{ $p['name'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="mb-3">
                    <label for="kota" class="form-label fw-semibold">Kota / Kabupaten</label>
                    <select id="kota" name="kota" class="form-select">
                        <option value="">Pilih kota</option>
                    </select>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('provinsi').addEventListener('change', async function () {
    const kota = document.getElementById('kota');
    const idProvinsi = this.value;

    const resetOptions = (label) => {
        kota.textContent = '';
        const option = document.createElement('option');
        option.value = '';
        option.textContent = label;
        kota.appendChild(option);
    };

    if (!idProvinsi) {
        resetOptions('Pilih kota');
        return;
    }

    resetOptions('Memuat...');

    try {
        const res = await fetch('/pesan/kota/' + encodeURIComponent(idProvinsi));
        if (!res.ok) {
            throw new Error('Gagal memuat kota');
        }
        const data = await res.json();
        resetOptions('Pilih kota');
        if (Array.isArray(data)) {
            data.forEach((k) => {
                const option = document.createElement('option');
                option.value = k.id;
                option.textContent = k.name;
                kota.appendChild(option);
            });
        }
    } catch (error) {
        resetOptions('Gagal memuat kota');
    }
});
</script>
@endpush
