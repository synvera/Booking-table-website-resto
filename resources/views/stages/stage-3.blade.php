<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <link rel="stylesheet" href="{{ asset('css/stage-flow.css') }}">
    <title>Your Details</title>
</head>
<body>
<main class="booking-page">
    <nav class="page-home-navigation" aria-label="Page navigation">
        <a class="page-home-link" href="{{ route('home') }}">Back to home</a>
        <a class="page-home-link" href="{{ route('reservation.history') }}">Reservation history</a>
    </nav>
    <header class="page-heading">
        <h1>Your details</h1>
        <p>Enter your contact details so the restaurant can confirm your reservation.</p>
    </header>

    @if ($errors->any())
        @foreach ($errors->all() as $error)
            <p class="notice notice-error" role="alert">{{ $error }}</p>
        @endforeach
    @endif

    <form method="POST" action="{{ route('reservation.stage3.store') }}">
        @csrf
        <div class="form-field">
            <label for="customer-name">Full name</label>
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
            <label for="customer-phone">Phone or WhatsApp number</label>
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
            <label for="customer-email">Email address <span class="field-hint">(optional)</span></label>
            <input 
                type="email" 
                id="customer-email" 
                name="customer_email" 
                maxlength="254" 
                autocomplete="email" 
                value="{{ old('customer_email', $reservation->customer_email) }}">
        </div>
        
        <div class="form-actions">
            <a class="button button-secondary" href="{{ route('reservation.stage2') }}">Back</a>
            <button class="button button-primary" type="submit">Save and Continue</button>
        </div>
    </form>
</main>
</body>
</html>