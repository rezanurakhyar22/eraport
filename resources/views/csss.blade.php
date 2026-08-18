<link rel="icon" type="image/jpeg" href="{{ url('/images/mhs-logooo.jpeg') }}?v={{ file_exists(public_path('images/mhs-logooo.jpeg')) ? filemtime(public_path('images/mhs-logooo.jpeg')) : time() }}">
<link rel="apple-touch-icon" href="{{ url('/images/mhs-logooo.jpeg') }}">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="E-Rapor MHS">
<meta name="mobile-web-app-capable" content="yes">
<meta name="theme-color" content="#8B0000">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="{{ url('/css/app-ui.css') }}">
@stack('styles')

