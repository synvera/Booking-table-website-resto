<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" href="{{ asset('assets/brand/white.png') }}">
    <meta name="color-scheme" content="light only">
    <title>Reservasi Restoran</title>
    
    <!-- Memanggil CSS dari public/css/style.css -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}">
</head>
<body>
    <!-- Konten dari file landing.blade.php akan dimasukkan ke sini -->
    @yield('content')
</body>
</html>