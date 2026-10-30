<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Choose Your Table</title>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation" aria-label="Page navigation">
        <a class="page-home-link" href="{{ route('home') }}">Back to home</a>
        <a class="page-home-link" href="{{ route('reservation.history') }}">Reservation history</a>
    </nav>
    <header class="page-heading">
        <h1>Choose your table</h1>
        <p>Select an available table for {{ $reservation->party_size }} guest(s) on
            {{ \Carbon\Carbon::parse($reservation->reservation_date)->format('F j, Y') }}
            at {{ substr($reservation->reservation_time, 0, 5) }}. Each booking reserves its table for two hours.</p>
    </header>

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    <form method="POST" action="{{ route('reservation.stage2.store') }}">
        @csrf
        <div class="table-selection-layout">
            <div class="floor-plan" role="group" aria-label="Interactive restaurant floor plan">
                <img
                    class="floor-plan-image"
                    src="{{ asset('assets/svg/Upholstered Restaurant Booth Layouts.svg') }}"
                    alt="Restaurant floor plan with numbered tables"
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
                <h2>Table availability</h2>
                <ul class="table-legend" aria-label="Table availability">
                    <li><span class="legend-swatch swatch-available"></span>Available</li>
                    <li><span class="legend-swatch swatch-unavailable"></span>Unavailable / too small</li>
                    <li><span class="legend-swatch swatch-booked"></span>Booked during this two-hour period</li>
                    <li><span class="legend-swatch swatch-selected"></span>Your selection</li>
                </ul>
                <p>Select an available table on the floor plan. Tables that are too small for your group cannot be selected.</p>
            </aside>
        </div>

        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('reservation.stage1') }}">Back</a>
            <button class="button button-primary" type="submit">Save and Continue</button>
        </div>
    </form>
</main>
</body>
</html>