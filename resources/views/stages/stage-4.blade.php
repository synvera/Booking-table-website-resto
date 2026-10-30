<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Special Requests</title>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation" aria-label="Page navigation">
        <a class="page-home-link" href="{{ route('home') }}">Back to home</a>
        <a class="page-home-link" href="{{ route('reservation.history') }}">Reservation history</a>
    </nav>
    <header class="page-heading">
        <h1>Special requests</h1>
        <p>Let us know about anything that could make your visit more comfortable. This step is optional.</p>
    </header>

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    <form method="POST" action="{{ route('reservation.stage4.store') }}">
        @csrf
        <div class="form-field">
            <label for="special-requests">Notes for the restaurant</label>
            <textarea 
                id="special-requests" 
                name="special_requests" 
                maxlength="2000" 
                placeholder="For example: a high chair, birthday celebration, or food allergies."
            >{{ old('special_requests', $reservation->special_requests) }}</textarea>
            <p class="field-hint">Requests are subject to availability. Please contact the restaurant about urgent allergy concerns.</p>
        </div>
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('reservation.stage3') }}">Back</a>
            <button class="button button-primary" type="submit">Save and Continue</button>
        </div>
    </form>
</main>
</body>
</html>