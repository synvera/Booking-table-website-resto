<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Riwayat Reservasi</title>
    <!-- Library JsBarcode untuk membuat barcode asli yang bisa discan -->
    <script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
    <style>
        .receipt-barcode-box {
            text-align: center;
            margin-top: 20px;
            padding-top: 15px;
            border-top: 1px dashed #ddd;
        }

        /* Styling untuk menyembunyikan item history selain yang terbaru saat mode default */
        .history-card.is-hidden {
            display: none !important;
        }

        /* Styling khusus untuk cetak struk pas seukuran kertas A4 */
        @media print {
            body {
                background: #fff !important;
                margin: 0 !important;
                padding: 10mm !important;
                font-family: 'Courier New', Courier, monospace !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }

            .page-home-navigation,
            .page-heading,
            .history-toolbar,
            .history-created,
            .no-print {
                display: none !important;
            }

            .booking-page {
                display: block !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
            }

            .history-list {
                display: block !important;
                width: 100% !important;
            }

            .history-card {
                display: block !important; /* Pastikan yang dicetak tampil */
                width: 100% !important;
                max-width: 100% !important;
                margin: 0 0 20px 0 !important;
                padding: 25px !important;
                box-shadow: none !important;
                border: 1px solid #000 !important;
                background: #fff !important;
                page-break-inside: avoid;
            }

            .history-card-heading h2 {
                font-size: 24px !important;
            }
            
            .history-details {
                font-size: 14px !important;
            }

            .receipt-barcode-box {
                margin-top: 20px !important;
                padding-top: 15px !important;
            }
        }
    </style>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation no-print" aria-label="Navigasi halaman">
        <a class="page-home-link" href="{{ route('home') }}">Kembali ke beranda</a>
    </nav>
    <header class="page-heading no-print">
        <p class="eyebrow">Reservasi Anda</p>
        <h1>Riwayat reservasi</h1>
        <p>Lihat detail reservasi dan catatan pembayaran uang muka.</p>
    </header>

    @if (!empty($errors))
        @foreach ($errors as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    @if ($reservations->isEmpty())
        <section class="area-section">
            <p>Belum ada reservasi di peramban ini.</p>
            <a class="button button-primary" href="{{ route('reservation.stage1') }}">Buat reservasi</a>
        </section>
    @else
        <div class="history-toolbar no-print" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px;">
            <p>Jumlah reservasi di peramban ini: {{ $reservations->count() }}</p>
            <div style="display: flex; gap: 8px;">
                @if ($reservations->count() > 1)
                    <button id="toggle-history-btn" class="button button-secondary" type="button" onclick="toggleHistory()">Tampilkan semua riwayat</button>
                @endif
                <button class="button button-secondary" type="button" onclick="window.print()">Cetak bukti reservasi</button>
            </div>
        </div>

        <div class="history-list">
            @foreach ($reservations as $index => $reservation)
                @php
                    $reservationDate = \Carbon\Carbon::parse($reservation->reservation_date)->locale('id');
                    $reservationTime = \Carbon\Carbon::parse($reservation->reservation_time);
                    $paymentStatus = $reservation->deposit_status ?? 'not_required';
                    $statusLabels = [
                        'draft' => 'Draf',
                        'pending_payment' => 'Menunggu pembayaran',
                        'confirmed' => 'Dikonfirmasi',
                        'expired' => 'Kedaluwarsa',
                    ];
                    $paymentStatusLabels = [
                        'pending' => 'Menunggu pembayaran',
                        'paid' => 'Lunas',
                        'failed' => 'Gagal',
                        'expired' => 'Kedaluwarsa',
                        'not_required' => 'Tidak diperlukan',
                    ];
                    $areaLabels = [
                        'Regular' => 'Reguler',
                        'Booth' => 'Bilik',
                    ];
                @endphp

                <!-- Kartu ke-2 dan seterusnya diberi class is-hidden secara bawaan -->
                <article class="history-card {{ $index > 0 ? 'is-hidden' : '' }}" data-reservation-item>
                    <header class="history-card-heading">
                        <div>
                            <p class="eyebrow">Bukti reservasi #{{ $reservation->id }}</p>
                            <h2>Meja {{ $reservation->table_number }}</h2>
                        </div>
                        <span class="history-status {{ $reservation->status === 'confirmed' ? 'history-status-success' : 'history-status-pending' }}">
                            {{ $statusLabels[$reservation->status] ?? $reservation->status }}
                        </span>
                    </header>

                    <dl class="history-details">
                        <div><dt>Tanggal</dt><dd>{{ $reservationDate->translatedFormat('d M Y') }}</dd></div>
                        <div><dt>Waktu</dt><dd>{{ $reservationTime->format('H:i') }}</dd></div>
                        <div><dt>Area</dt><dd>{{ $areaLabels[$reservation->area_preference] ?? ($reservation->area_preference ?: '-') }}</dd></div>
                        <div><dt>Jumlah tamu</dt><dd>{{ $reservation->party_size }}</dd></div>
                        <div><dt>Nama</dt><dd>{{ $reservation->customer_name ?: '-' }}</dd></div>
                        <div><dt>Telepon</dt><dd>{{ $reservation->customer_phone ?: '-' }}</dd></div>
                        <div><dt>Surel</dt><dd>{{ $reservation->customer_email ?: '-' }}</dd></div>
                        <div>
                            <dt>Status uang muka</dt>
                            <dd>{{ $paymentStatusLabels[$paymentStatus] ?? $paymentStatus }}</dd>
                        </div>
                        <div>
                            <dt>Jumlah uang muka</dt>
                            <dd>
                                {{ $reservation->deposit_amount !== null
                                    ? 'Rp ' . number_format((float) $reservation->deposit_amount, 0, ',', '.')
                                    : 'Belum ditetapkan' }}
                            </dd>
                        </div>
                        @if ($reservation->status === 'pending_payment')
                            <div class="history-payment-action no-print">
                                <dt>Pembayaran</dt>
                                <dd>
                                    <form method="POST" action="{{ route('reservation.stage5.store') }}">
                                        @csrf
                                        <input type="hidden" name="confirm_reservation" value="1">
                                        <button class="button button-primary" type="submit">Lanjutkan pembayaran</button>
                                    </form>
                                </dd>
                            </div>
                        @endif
                        @if ($reservation->special_requests)
                            <div class="history-special-requests">
                                <dt>Permintaan khusus</dt>
                                <dd>{!! nl2br(e($reservation->special_requests)) !!}</dd>
                            </div>
                        @endif
                    </dl>

                    <!-- Barcode untuk masing-masing kartu -->
                    <div class="receipt-barcode-box">
                        <canvas class="barcode-canvas" data-barcode="BK-{{ $reservation->id }}-{{ $reservation->customer_phone ?? '000' }}"></canvas>
                        <p style="font-size: 9px; color: #666; margin-top: 4px; font-family: monospace;">testingapp.great-site.net</p>
                    </div>

                    <p class="history-created" style="margin-top: 15px;">Dibuat {{ \Carbon\Carbon::parse($reservation->created_at)->locale('id')->translatedFormat('d M Y, H:i') }}</p>
                </article>
            @endforeach
        </div>
    @endif
</main>

<script>
    let showAll = false;

    // Fungsi Toggle untuk menampilkan / menyembunyikan riwayat lama
    function toggleHistory() {
        const items = document.querySelectorAll('[data-reservation-item]');
        const btn = document.getElementById('toggle-history-btn');
        showAll = !showAll;

        items.forEach((item, index) => {
            if (index > 0) {
                if (showAll) {
                    item.classList.remove('is-hidden');
                } else {
                    item.classList.add('is-hidden');
                }
            }
        });

        btn.textContent = showAll ? 'Tampilkan yang terbaru saja' : 'Tampilkan semua riwayat';
    }

    // Generate Barcode untuk semua kartu secara dinamis
    document.addEventListener("DOMContentLoaded", function() {
        const barcodeElements = document.querySelectorAll('.barcode-canvas');
        barcodeElements.forEach(function(canvas) {
            const code = canvas.getAttribute('data-barcode');
            if (code) {
                JsBarcode(canvas, code, {
                    format: "CODE128",
                    lineColor: "#000",
                    width: 1.4,
                    height: 40,
                    displayValue: true,
                    fontSize: 10,
                    font: "monospace"
                });
            }
        });
    });
</script>
</body>
</html>