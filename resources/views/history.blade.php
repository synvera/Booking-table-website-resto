<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Reservation History</title>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation" aria-label="Page navigation">
        <a class="page-home-link" href="{{ route('home') }}">Back to home</a>
    </nav>
    <header class="page-heading">
        <p class="eyebrow">Your bookings</p>
        <h1>Reservation history</h1>
        <p>View your reservation details and deposit payment records.</p>
    </header>

    @if (!empty($errors))
        @foreach ($errors as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    @if ($reservations->isEmpty())
        <section class="area-section">
            <p>There are no reservations in this browser yet.</p>
            <a class="button button-primary" href="{{ route('reservation.stage1') }}">Make a reservation</a>
        </section>
    @else
        <div class="history-toolbar">
            <p>{{ $reservations->count() }} reservation(s) in this browser.</p>
            <button class="button button-secondary no-print" type="button" onclick="window.print()">Print receipts</button>
        </div>

        <div class="history-list">
            @foreach ($reservations as $reservation)
                @php
                    $reservationDate = \Carbon\Carbon::parse($reservation->reservation_date);
                    $reservationTime = \Carbon\Carbon::parse($reservation->reservation_time);
                    $paymentStatus = $reservation->deposit_status ?? 'not_required';
                @endphp
                <article class="history-card">
                    <header class="history-card-heading">
                        <div>
                            <p class="eyebrow">Reservation receipt #{{ $reservation->id }}</p>
                            <h2>Table {{ $reservation->table_number }}</h2>
                        </div>
                        <span class="history-status {{ $reservation->status === 'confirmed' ? 'history-status-success' : 'history-status-pending' }}">
                            {{ ucfirst($reservation->status) }}
                        </span>
                    </header>

                    <dl class="history-details">
                        <div><dt>Date</dt><dd>{{ $reservationDate->format('d M Y') }}</dd></div>
                        <div><dt>Time</dt><dd>{{ $reservationTime->format('H:i') }}</dd></div>
                        <div><dt>Area</dt><dd>{{ $reservation->area_preference ?: '-' }}</dd></div>
                        <div><dt>Guests</dt><dd>{{ $reservation->party_size }}</dd></div>
                        <div><dt>Name</dt><dd>{{ $reservation->customer_name ?: '-' }}</dd></div>
                        <div><dt>Phone</dt><dd>{{ $reservation->customer_phone ?: '-' }}</dd></div>
                        <div><dt>Email</dt><dd>{{ $reservation->customer_email ?: '-' }}</dd></div>
                        <div>
                            <dt>Deposit status</dt>
                            <dd>{{ ucfirst($paymentStatus) }}</dd>
                        </div>
                        <div>
                            <dt>Deposit amount</dt>
                            <dd>
                                {{ $reservation->deposit_amount !== null
                                    ? 'IDR ' . number_format((float) $reservation->deposit_amount, 0, '.', ',')
                                    : 'Not set' }}
                            </dd>
                        </div>
                        @if ($reservation->status === 'pending_payment')
                            <div class="history-payment-action">
                                <dt>Payment</dt>
                                <dd>
                                    <form method="POST" action="{{ route('reservation.stage5.store') }}">
                                        @csrf
                                        <input type="hidden" name="confirm_reservation" value="1">
                                        <button class="button button-primary" type="submit">Continue payment</button>
                                    </form>
                                </dd>
                            </div>
                        @endif
                        @if ($reservation->special_requests)
                            <div class="history-special-requests">
                                <dt>Special requests</dt>
                                <dd>{!! nl2br(e($reservation->special_requests)) !!}</dd>
                            </div>
                        @endif
                    </dl>

                    <p class="history-created">Created {{ \Carbon\Carbon::parse($reservation->created_at)->format('d M Y, H:i') }}</p>
                </article>
            @endforeach
        </div>
    @endif
</main>
</body>
</html>