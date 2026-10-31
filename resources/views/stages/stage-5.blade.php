<!DOCTYPE html>
<html lang="en">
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
    <title>{{ $isSubmitted ? 'Reservation Submitted' : 'Review Your Reservation' }}</title>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation" aria-label="Page navigation">
        <a class="page-home-link" href="{{ route('home') }}">Back to home</a>
        <a class="page-home-link" href="{{ route('reservation.history') }}">Reservation history</a>
    </nav>
    <header class="page-heading">
        <h1>{{ $isSubmitted ? 'Reservation submitted' : 'Review your reservation' }}</h1>
        <p>{{ $isSubmitted ? 'Your reservation details are below.' : 'Please check your details before submitting your reservation.' }}</p>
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
                        Deposit payment is pending
                        @break
                    @case('expired')
                        Reservation expired
                        @break
                    @default
                        Your reservation is confirmed
                @endswitch
            </h2>
            <p>Reservation reference: <strong>#{{ $reservation->id }}</strong></p>

            @if ($reservation->status === 'pending_payment')
                <p>The <strong>IDR {{ number_format((float) $reservation->deposit_amount, 0, '.', ',') }}</strong> deposit has not been verified. Your reservation will be confirmed automatically after successful payment.</p>

                <form method="POST" action="{{ route('reservation.stage5.store') }}">
                    @csrf
                    <!-- Input tersembunyi agar lolos validasi saat melanjutkan pembayaran -->
                    <input type="hidden" name="confirm_reservation" value="1">
                    <button class="button button-primary" type="submit">Pay deposit now</button>
                </form>
                <p class="history-link"><a href="{{ route('reservation.history') }}">View reservation history</a></p>
            @elseif ($reservation->status === 'expired')
                <p>The payment time limit has passed. This table is no longer held for your reservation. Please start a new reservation if you would still like to book.</p>
                <a class="button button-primary" href="{{ route('reservation.stage1') }}">Start a new reservation</a>
            @else
                <p>Your deposit has been received. We look forward to welcoming you.</p>
                <a class="button button-secondary" href="{{ route('reservation.history') }}">View reservation receipt</a>
            @endif
        </section>
    @else
        <ul class="review-list">
            <li><span class="review-label">Date</span><span class="review-value">{{ \Carbon\Carbon::parse($reservation->reservation_date)->format('F j, Y') }}</span></li>
            
            <!-- Menampilkan rentang waktu 5 jam -->
            <li>
                <span class="review-label">Time</span>
                    <span class="review-value">
                        {{ \Carbon\Carbon::parse($reservation->reservation_time)->format('g:i A') }} &ndash; {{ \Carbon\Carbon::parse($reservation->reservation_time)->addHours(5)->format('g:i A') }}
                        <br><small style="color: #666;">(5 hours max)</small>
                    </span>
            </li>
            
            <li><span class="review-label">Guests</span><span class="review-value">{{ $reservation->party_size }}</span></li>
            <li><span class="review-label">Area</span><span class="review-value">{{ $reservation->area_preference }}</span></li>
            <li><span class="review-label">Table</span><span class="review-value">{{ $reservation->table_number }}</span></li>
            <li><span class="review-label">Name</span><span class="review-value">{{ $reservation->customer_name }}</span></li>
            <li><span class="review-label">Phone / WhatsApp</span><span class="review-value">{{ $reservation->customer_phone }}</span></li>
            <li><span class="review-label">Email</span><span class="review-value">{{ $reservation->customer_email ?: 'Not provided' }}</span></li>
            <li><span class="review-label">Special requests</span><span class="review-value">{!! nl2br(e($reservation->special_requests ?: '-')) !!}</span></li>
            <li>
                <span class="review-label">Deposit</span>
                <span class="review-value">Rp{{ number_format($depositAmount, 0, ',', '.') }}</span>
            </li>
        </ul>

        <section class="area-section">
            <h2>Deposit Payment & Policies</h2>
            <p>Deposit per booking: <strong>Rp{{ number_format($depositAmount, 0, ',', '.') }}</strong></p>
            <p class="field-hint">Payments are securely processed through Midtrans. Payment method options will be displayed after you proceed.</p>
            
            <!-- Kotak Peringatan Batas 5 Jam -->
            <p class="notice" style="margin-top: 15px; font-weight: bold; color: #975a16; background-color: #feebc8; border: 1px solid #fbd38d;">
                ⚠️ Important: To accommodate all our guests, table reservations are strictly limited to a maximum of 5 hours.
            </p>
        </section>

        <form method="POST" action="{{ route('reservation.stage5.store') }}">
            @csrf
            <label class="reservation-confirmation">
                <input type="checkbox" name="confirm_reservation" value="1" required>
                <span>I confirm that the reservation details are correct and I agree to the 5-hour dining limit.</span>
            </label>
            <div class="form-actions">
                <a class="button button-secondary" href="{{ route('reservation.stage4') }}">Back</a>
                <button class="button button-primary" type="submit">Pay Rp{{ number_format($depositAmount, 0, ',', '.') }} Deposit</button>
            </div>
        </form>
    @endif
</main>
</body>
</html>