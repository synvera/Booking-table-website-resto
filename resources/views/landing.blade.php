@extends('layouts.app')

@section('content')
<div class="wrapped">
    <div class="top">
        <img src="{{ asset('assets/brand/white.png') }}" alt="Logo SYUR">
    </div>
    <div class="bottom">
        <h1>Ingin membuat reservasi?</h1>
        <p>Nikmati pengalaman bersantap yang berkesan bersama kami. Pilih tanggal dan waktu yang Anda inginkan untuk memesan tempat.</p>
        <div class="home-actions">
            <a class="home-button home-button-primary" href="{{ route('reservation.stage1') }}">Pesan Meja</a>
        </div>
    </div>
</div>
@endsection