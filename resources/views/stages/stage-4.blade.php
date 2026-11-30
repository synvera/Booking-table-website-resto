<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Permintaan Khusus</title>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation" aria-label="Navigasi halaman">
        <a class="page-home-link" href="{{ route('home') }}">Kembali ke beranda</a>
        <a class="page-home-link" href="{{ route('reservation.history') }}">Riwayat reservasi</a>
    </nav>
    <header class="page-heading">
        <h1>Permintaan khusus</h1>
        <p>Beri tahu kami jika ada hal yang dapat membuat kunjungan Anda lebih nyaman. Bagian ini opsional.</p>
    </header>

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    <form method="POST" action="{{ route('reservation.stage4.store') }}">
        @csrf
        <div class="form-field">
            <label for="special-requests">Catatan untuk restoran</label>
            <textarea 
                id="special-requests" 
                name="special_requests" 
                maxlength="2000" 
                placeholder="Contoh: kursi bayi, perayaan ulang tahun, atau alergi makanan."
            >{{ old('special_requests', $reservation->special_requests) }}</textarea>
            <p class="field-hint">Permintaan bergantung pada ketersediaan. Hubungi restoran untuk hal mendesak terkait alergi.</p>
        </div>
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('reservation.stage3') }}">Kembali</a>
            <button class="button button-primary" type="submit">Simpan dan Lanjutkan</button>
        </div>
    </form>
</main>
</body>
</html>