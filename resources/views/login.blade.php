<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | E-Rapor SMK Multistudi High School Batam</title>
    @include('csss')
</head>
<body class="login-body">
    <div class="login-shell">
        <div class="login-hero text-center">
            <div class="login-hero__icon">
                <img src="{{ url('/images/mhs-logo.png') }}?v={{ file_exists(public_path('images/mhs-logo.png')) ? filemtime(public_path('images/mhs-logo.png')) : time() }}" alt="Multistudi High School Logo" class="login-logo">
            </div>
            <h1 class="login-hero__title">E-Rapor SMK Multistudi High School Batam</h1>
            <p class="login-hero__subtitle" id="loginDateTime">
                <span id="loginDate"></span> - <span id="loginTime"></span>
            </p>
        </div>

        <div class="login-card">
            <h2 class="login-card__title">Login Sistem</h2>
            <p class="login-card__description">Masuk ke akun Anda untuk mengakses sistem</p>

            @if(session('error'))
                <div class="alert alert-danger mt-3 mb-0" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            <form method="post" action="{{ url('/login') }}" class="login-form">
                @csrf

                <div class="mb-3">
                    <label class="form-label">Username / NIS / NISN</label>
                    <div class="login-input">
                        <i class="bi bi-person"></i>
                        <input type="text"
                               name="username"
                               class="form-control"
                               value="{{ old('username') }}"
                               placeholder="Masukkan username, NIS, atau NISN"
                               autocomplete="username"
                               required>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <div class="login-input">
                        <i class="bi bi-lock"></i>
                        <input type="password"
                               name="password"
                               class="form-control"
                               placeholder="Masukkan password"
                               autocomplete="current-password"
                               required>
                    </div>

                </div>

                <button type="submit" class="btn btn-dark w-100 login-submit">
                    <i class="bi bi-box-arrow-in-right"></i> Masuk
                </button>
            </form>
        </div>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                // Update tanggal dan waktu secara real-time dalam bahasa Indonesia
                function updateLoginDateTime() {
                    const dateElement = document.getElementById('loginDate');
                    const timeElement = document.getElementById('loginTime');
                    
                    if (!dateElement || !timeElement) return;
                    
                    const now = new Date();
                    
                    // Format tanggal dalam bahasa Indonesia
                    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                    const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                                   'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                    
                    const dayName = days[now.getDay()];
                    const day = now.getDate();
                    const month = months[now.getMonth()];
                    const year = now.getFullYear();
                    
                    // Format waktu
                    const hours = String(now.getHours()).padStart(2, '0');
                    const minutes = String(now.getMinutes()).padStart(2, '0');
                    const seconds = String(now.getSeconds()).padStart(2, '0');
                    
                    dateElement.textContent = `${dayName}, ${day} ${month} ${year}`;
                    timeElement.textContent = `${hours}:${minutes}:${seconds}`;
                }
                
                // Update tanggal dan waktu setiap detik
                updateLoginDateTime();
                setInterval(updateLoginDateTime, 1000);
            });
        </script>
    @endpush
    @include('js')
</body>
</html>