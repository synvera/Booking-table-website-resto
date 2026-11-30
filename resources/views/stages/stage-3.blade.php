<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Detail Pemesan</title>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation" aria-label="Navigasi halaman">
        <a class="page-home-link" href="{{ route('home') }}">Kembali ke beranda</a>
        <a class="page-home-link" href="{{ route('reservation.history') }}">Riwayat reservasi</a>
    </nav>
    <header class="page-heading">
        <h1>Detail Anda</h1>
        <p>Masukkan informasi kontak agar restoran dapat mengonfirmasi reservasi Anda.</p>
    </header>

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    <form method="POST" action="{{ route('reservation.stage3.store') }}">
        @csrf
        <div class="form-field">
            <label for="customer-name">Nama lengkap</label>
            <input 
                type="text" 
                id="customer-name" 
                name="customer_name" 
                maxlength="150" 
                autocomplete="name" 
                value="{{ old('customer_name', $reservation->customer_name) }}" 
                required>
        </div>
        
        <div class="form-field">
            <label for="customer-phone">Nomor telepon atau WhatsApp</label>
            <input 
                type="tel" 
                id="customer-phone" 
                name="customer_phone" 
                maxlength="30" 
                autocomplete="tel" 
                value="{{ old('customer_phone', $reservation->customer_phone) }}" 
                required>
        </div>
        
        <div class="form-field">
            <label for="customer-email">Alamat surel <span class="field-hint">(opsional)</span></label>
            <input 
                type="email" 
                id="customer-email" 
                name="customer_email" 
                maxlength="254" 
                autocomplete="email" 
                value="{{ old('customer_email', $reservation->customer_email) }}">
        </div>
        
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('reservation.stage2') }}">Kembali</a>
            <button class="button button-primary" type="submit">Simpan dan Lanjutkan</button>
        </div>
    </form>
</main>
</body>
</html>