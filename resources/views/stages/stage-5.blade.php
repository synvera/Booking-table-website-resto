<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light only">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <style>
        html, body {
            color-scheme: light only;
            background-color: #ffffff !important;
        }
    </style>
    <title>{{ $isSubmitted ? 'Reservasi Terkirim' : 'Tinjau Reservasi Anda' }}</title>
</head>
<body>
<main class="booking-page">
    @php
        $areaLabels = [
            'Regular' => 'Reguler',
            'Booth' => 'Bilik',
        ];
    @endphp
    <nav class="page-home-navigation" aria-label="Navigasi halaman">
        <a class="page-home-link" href="{{ route('home') }}">Kembali ke beranda</a>
        <a class="page-home-link" href="{{ route('reservation.history') }}">Riwayat reservasi</a>
    </nav>
    <header class="page-heading">
        <h1>{{ $isSubmitted ? 'Reservasi terkirim' : 'Tinjau reservasi Anda' }}</h1>
        <p>{{ $isSubmitted ? 'Berikut detail reservasi Anda.' : 'Periksa kembali detail reservasi sebelum mengirimkannya.' }}</p>
    </header>

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    @if ($isSubmitted)
        <section class="confirmation" role="status">
            <h2>
                @switch($reservation->status)
                    @case('pending_payment')
                        Menunggu pembayaran uang muka
                        @break
                    @case('expired')
                        Reservasi kedaluwarsa
                        @break
                    @default
                        Reservasi Anda telah dikonfirmasi
                @endswitch
            </h2>
            <p>Nomor reservasi: <strong>#{{ $reservation->id }}</strong></p>

            @if ($reservation->status === 'pending_payment')
                <p>Uang muka sebesar <strong>Rp {{ number_format((float) $reservation->deposit_amount, 0, ',', '.') }}</strong> belum terverifikasi. Reservasi Anda akan dikonfirmasi otomatis setelah pembayaran berhasil.</p>

                <form method="POST" action="{{ route('reservation.stage5.store') }}">
                    @csrf
                    <!-- Input tersembunyi agar lolos validasi saat melanjutkan pembayaran -->
                    <input type="hidden" name="confirm_reservation" value="1">
                    <button class="button button-primary" type="submit">Bayar uang muka sekarang</button>
                </form>
                <p class="history-link"><a href="{{ route('reservation.history') }}">Lihat riwayat reservasi</a></p>
            @elseif ($reservation->status === 'expired')
                <p>Batas waktu pembayaran telah berakhir. Meja ini tidak lagi ditahan untuk reservasi Anda. Silakan buat reservasi baru jika masih ingin memesan.</p>
                <a class="button button-primary" href="{{ route('reservation.stage1') }}">Buat reservasi baru</a>
            @else
                <p>Uang muka Anda telah diterima. Kami menantikan kunjungan Anda.</p>
                <a class="button button-secondary" href="{{ route('reservation.history') }}">Lihat bukti reservasi</a>
            @endif
        </section>
    @else
        <ul class="review-list">
            <li><span class="review-label">Tanggal</span><span class="review-value">{{ \Carbon\Carbon::parse($reservation->reservation_date)->locale('id')->translatedFormat('j F Y') }}</span></li>
            
            <!-- Menampilkan rentang waktu 5 jam -->
            <li>
                <span class="review-label">Waktu</span>
                    <span class="review-value">
                        {{ \Carbon\Carbon::parse($reservation->reservation_time)->format('H:i') }} &ndash; {{ \Carbon\Carbon::parse($reservation->reservation_time)->addHours(5)->format('H:i') }}
                        <br><small style="color: #666;">(maksimal 5 jam)</small>
                    </span>
            </li>
            
            <li><span class="review-label">Jumlah tamu</span><span class="review-value">{{ $reservation->party_size }}</span></li>
            <li><span class="review-label">Area</span><span class="review-value">{{ $areaLabels[$reservation->area_preference] ?? $reservation->area_preference }}</span></li>
            <li><span class="review-label">Meja</span><span class="review-value">{{ $reservation->table_number }}</span></li>
            <li><span class="review-label">Nama</span><span class="review-value">{{ $reservation->customer_name }}</span></li>
            <li><span class="review-label">Telepon / WhatsApp</span><span class="review-value">{{ $reservation->customer_phone }}</span></li>
            <li><span class="review-label">Surel</span><span class="review-value">{{ $reservation->customer_email ?: 'Tidak diisi' }}</span></li>
            <li><span class="review-label">Permintaan khusus</span><span class="review-value">{!! nl2br(e($reservation->special_requests ?: '-')) !!}</span></li>
            <li>
                <span class="review-label">Uang muka</span>
                <span class="review-value">Rp {{ number_format($depositAmount, 0, ',', '.') }}</span>
            </li>
        </ul>

        <section class="area-section">
            <h2>Pembayaran Uang Muka &amp; Ketentuan</h2>
            <p>Uang muka per reservasi: <strong>Rp {{ number_format($depositAmount, 0, ',', '.') }}</strong></p>
            <p class="field-hint">Pembayaran diproses dengan aman melalui Midtrans. Pilihan metode pembayaran akan ditampilkan setelah Anda melanjutkan.</p>
            
            <!-- Kotak Peringatan Batas 5 Jam -->
            <p class="notice" style="margin-top: 15px; font-weight: bold; color: #975a16; background-color: #feebc8; border: 1px solid #fbd38d;">
                ⚠️ Penting: Agar semua tamu dapat terlayani, durasi penggunaan meja dibatasi maksimal 5 jam.
            </p>
        </section>

        <form method="POST" action="{{ route('reservation.stage5.store') }}">
            @csrf
            <label class="reservation-confirmation">
                <input type="checkbox" name="confirm_reservation" value="1" required>
                <span>Saya menyatakan detail reservasi sudah benar dan menyetujui batas waktu penggunaan meja selama 5 jam.</span>
            </label>
            <div class="form-actions">
                <a class="button button-secondary" href="{{ route('reservation.stage4') }}">Kembali</a>
                <button class="button button-primary" type="submit">Bayar uang muka Rp {{ number_format($depositAmount, 0, ',', '.') }}</button>
            </div>
        </form>
    @endif
</main>
</body>
</html>