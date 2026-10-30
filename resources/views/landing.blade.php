@extends('layouts.app')

@section('content')
<div class="wrapped">
    <div class="top">
        <img src="{{ asset('assets/brand/white.png') }}" alt="SYUR Logo">
    </div>
    <div class="bottom">
        <h1>Would you like to make a reservation?</h1>
        <p>Enjoy a memorable dining experience with us. Choose your preferred date and time to secure your spot.</p>
        <div class="home-actions">
            <a class="home-button home-button-primary" href="{{ route('reservation.stage1') }}">Reserve Your Table</a>
        </div>
    </div>
</div>
@endsection