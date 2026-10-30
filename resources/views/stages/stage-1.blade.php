<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">    
    <link rel="stylesheet" href="{{ asset('css/stage-1.css') }}">
    <title>Input information</title>
</head>
<body>
<main class="wrapped">
    <nav class="page-home-navigation" aria-label="Page navigation">
        <a class="page-home-link" href="{{ route('home') }}">Back to home</a>
        <a class="page-home-link" href="{{ route('reservation.history') }}">Reservation history</a>
    </nav>
    <h1>Please select your preferred date, time, and number of guests to check table availability</h1>
    <p>Ensure that the selected date and time are available before proceeding with the reservation..</p>

    {{-- Pesan Sukses --}}
    @if (session('success'))
        <p role="status" style="color: green;">{{ session('success') }}</p>
    @endif

    {{-- Pesan Error Validasi --}}
    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p role="alert" style="color: red;">{{ $error }}</p>
        @endforeach
    @endif

    <form action="{{ route('reservation.stage1.store') }}" method="POST">
        @csrf

        <div class="booking-field">
            <label for="party-size">Number of guests</label>
            <input
                type="number"
                id="party-size"
                name="party_size"
                min="1"
                step="1"
                value="{{ old('party_size', $reservation->party_size ?? '') }}"
                required
            >
        </div>

        <div class="booking-field">
            <label for="date">Date</label>
            <input
                type="date"
                id="date"
                name="date"
                min="{{ date('Y-m-d') }}"
                value="{{ old('date', $reservation->reservation_date ?? '') }}"
                required
            >
        </div>

        <div class="booking-field">
            <label for="time">Time</label>
            <input
                type="time"
                id="time"
                name="time"
                value="{{ old('time', $reservation->reservation_time ?? '') }}"
                required
            >
        </div>

        <button type="submit">Save and Continue</button>
    </form>
</main>
</body>
</html>