<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Pilih Meja</title>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation" aria-label="Navigasi halaman">
        <a class="page-home-link" href="{{ route('home') }}">Kembali ke beranda</a>
        <a class="page-home-link" href="{{ route('reservation.history') }}">Riwayat reservasi</a>
    </nav>
    <header class="page-heading">
        <h1>Pilih meja Anda</h1>
        <p>Pilih meja yang tersedia untuk {{ $reservation->party_size }} tamu pada
            {{ \Carbon\Carbon::parse($reservation->reservation_date)->locale('id')->translatedFormat('j F Y') }}
            pukul {{ substr($reservation->reservation_time, 0, 5) }}. Setiap reservasi menggunakan meja selama lima jam.</p>
    </header>

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    <form method="POST" action="{{ route('reservation.stage2.store') }}">
        @csrf
        <div class="table-selection-layout">
            <div class="floor-plan" role="group" aria-label="Denah interaktif restoran">
                <img
                    class="floor-plan-image"
                    src="{{ asset('assets/svg/Upholstered Restaurant Booth Layouts.svg') }}"
                    alt="Denah restoran dengan nomor meja"
                    draggable="false"
                >
                @foreach ($tablePositions as $tableNumber => [$positionX, $positionY])
                    @php
                        $tableNumberStr = (string) $tableNumber;
                        if (!isset($tablesByNumber[$tableNumberStr])) continue;

                        $table = $tablesByNumber[$tableNumberStr];
                        $isBusy = isset($busyTables[$tableNumberStr]);
                        $hasEnoughSeats = (int) $table->seats >= (int) $reservation->party_size;
                        $isActive = (bool) $table->is_active;
                        $isSelected = $tableNumberStr === (string) $reservation->table_number && !$isBusy && $hasEnoughSeats && $isActive;
                        $isUnavailable = !$isActive || !$hasEnoughSeats;

                        $statusClass = $isBusy ? 'table-booked' : ($isUnavailable ? 'table-unavailable' : ($isSelected ? 'table-selected' : 'table-available'));
                        $isDisabled = $isBusy || $isUnavailable;
                    @endphp

                    <label
                        class="floor-table {{ $statusClass }}"
                        style="--table-x: {{ $positionX }}%; --table-y: {{ $positionY }}%;"
                    >
                        <input
                            type="radio"
                            name="table_number"
                            value="{{ $tableNumberStr }}"
                            {{ $isSelected ? 'checked' : '' }}
                            {{ $isDisabled ? 'disabled' : 'required' }}
                        >
                        <span aria-hidden="true">{{ $tableNumberStr }}</span>
                    </label>
                @endforeach
            </div>

            <aside class="table-selection-sidebar">
                <h2>Ketersediaan meja</h2>
                <ul class="table-legend" aria-label="Ketersediaan meja">
                    <li><span class="legend-swatch swatch-available"></span>Tersedia</li>
                    <li><span class="legend-swatch swatch-unavailable"></span>Tidak tersedia / terlalu kecil</li>
                    <li><span class="legend-swatch swatch-booked"></span>Sudah dipesan pada waktu tersebut</li>
                    <li><span class="legend-swatch swatch-selected"></span>Meja pilihan Anda</li>
                </ul>
                <p>Pilih meja yang tersedia pada denah. Meja yang terlalu kecil untuk rombongan Anda tidak dapat dipilih.</p>
            </aside>
        </div>

        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('reservation.stage1') }}">Kembali</a>
            <button class="button button-primary" type="submit">Simpan dan Lanjutkan</button>
        </div>
    </form>
</main>
</body>
</html>