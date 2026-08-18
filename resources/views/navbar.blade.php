@php
    $user = auth()->user();
    $role = $user->role ?? 'guru';
    $idKelas = $user->id_kelas ?? null;
    $isWalikelas = ($role === 'guru' && $idKelas && $idKelas > 0);

    $menuSets = [
        'admin' => [
            ['label' => 'Beranda', 'icon' => 'bi-speedometer2', 'url' => url('/dashboard'), 'pattern' => 'dashboard'],
            ['label' => 'Manajemen Kelas', 'icon' => 'bi-diagram-3', 'url' => url('/kelas'), 'pattern' => 'kelas*'],
            ['label' => 'Data Guru', 'icon' => 'bi-person-lines-fill', 'url' => url('/walas'), 'pattern' => 'walas*'],
            ['label' => 'Data Siswa', 'icon' => 'bi-people', 'url' => url('/siswa'), 'pattern' => 'siswa*'],
            ['label' => 'Alumni', 'icon' => 'bi-mortarboard', 'url' => url('/alumni'), 'pattern' => 'alumni*'],
            ['label' => 'Mapel', 'icon' => 'bi-journal-text', 'url' => url('/mapel'), 'pattern' => 'mapel*'],
            ['label' => 'Input Nilai', 'icon' => 'bi-clipboard-check', 'url' => url('/nilai'), 'pattern' => 'nilai'],
            ['label' => 'Data Nilai', 'icon' => 'bi-list-check', 'url' => url('/datanilai'), 'pattern' => 'datanilai*'],
            ['label' => 'Absensi', 'icon' => 'bi-calendar-check', 'url' => url('/absen'), 'pattern' => 'absen'],
            ['label' => 'Ekstrakurikuler', 'icon' => 'bi-star', 'url' => url('/ekskul'), 'pattern' => 'ekskul'],
            ['label' => 'Ledger Nilai', 'icon' => 'bi-journal-check', 'url' => url('/ledger'), 'pattern' => 'ledger*'],
            ['label' => 'Raport', 'icon' => 'bi-file-earmark-text', 'url' => url('/raport'), 'pattern' => 'raport*'],
        ],
        'guru' => [
            // Menu untuk guru (walikelas dan non-walikelas)
            ['label' => 'Beranda', 'icon' => 'bi-speedometer2', 'url' => url('/dashboard'), 'pattern' => 'dashboard'],
            ['label' => 'Data Siswa', 'icon' => 'bi-people', 'url' => url('/siswa'), 'pattern' => 'siswa*'],
            ['label' => 'Input Nilai', 'icon' => 'bi-clipboard-check', 'url' => url('/nilai'), 'pattern' => 'nilai'],
            ['label' => 'Data Nilai', 'icon' => 'bi-list-check', 'url' => url('/datanilai'), 'pattern' => 'datanilai*'],
            ['label' => 'Absensi', 'icon' => 'bi-calendar-check', 'url' => url('/absen'), 'pattern' => 'absen'],
            ['label' => 'Ekstrakurikuler', 'icon' => 'bi-star', 'url' => url('/ekskul'), 'pattern' => 'ekskul'],
            ['label' => 'Raport', 'icon' => 'bi-file-earmark-text', 'url' => url('/raport'), 'pattern' => 'raport*'],
        ],
        'siswa' => [
            ['label' => 'Beranda', 'icon' => 'bi-speedometer2', 'url' => url('/dashboard'), 'pattern' => 'dashboard'],
            ['label' => 'Data Nilai', 'icon' => 'bi-journal-text', 'url' => url('/siswa/nilai'), 'pattern' => 'siswa/nilai*'],
            ['label' => 'Raport', 'icon' => 'bi-file-earmark-text', 'url' => url('/raport'), 'pattern' => 'raport*'],
        ],
    ];

    // Tentukan menu yang akan ditampilkan
    if ($role === 'guru') {
        if ($isWalikelas) {
            // Walikelas: tampilkan menu lengkap dengan menu "Input Nilai Mapel Yang Dajar" setelah "Input Nilai"
            $menus = $menuSets['guru'];
            // Cari index menu "Input Nilai" dan sisipkan menu "Input Nilai Mapel Yang Dajar" setelahnya
            $inputNilaiIndex = -1;
            foreach ($menus as $index => $menu) {
                if ($menu['label'] === 'Input Nilai') {
                    $inputNilaiIndex = $index;
                    break;
                }
            }
            if ($inputNilaiIndex >= 0) {
                // Sisipkan menu "Input Nilai Mapel Yang Dajar" setelah "Input Nilai"
                array_splice($menus, $inputNilaiIndex + 1, 0, [
                    ['label' => 'Input Nilai Mapel Yang Diajar', 'icon' => 'bi-book', 'url' => url('/nilai-mapel-diajar'), 'pattern' => 'nilai-mapel-diajar*']
                ]);
                // Sisipkan menu "Semua Data Siswa" setelah "Data Siswa"
                $dataSiswaIndex = -1;
                foreach ($menus as $index => $menu) {
                    if ($menu['label'] === 'Data Siswa') {
                        $dataSiswaIndex = $index;
                        break;
                    }
                }
                if ($dataSiswaIndex >= 0) {
                    array_splice($menus, $dataSiswaIndex + 1, 0, [
                        ['label' => 'Semua Data Siswa', 'icon' => 'bi-people-fill', 'url' => url('/siswa/semua'), 'pattern' => 'siswa/semua*']
                    ]);
                }
            }
        } else {
            // Guru non-walikelas: hanya Beranda, Input Nilai, dan Data Nilai
            $menus = [
                ['label' => 'Beranda', 'icon' => 'bi-speedometer2', 'url' => url('/dashboard'), 'pattern' => 'dashboard'],
                ['label' => 'Input Nilai', 'icon' => 'bi-clipboard-check', 'url' => url('/nilai'), 'pattern' => 'nilai'],
                ['label' => 'Data Nilai', 'icon' => 'bi-list-check', 'url' => url('/datanilai'), 'pattern' => 'datanilai*'],
            ];
        }
    } else {
        $menus = $menuSets[$role] ?? $menuSets['guru'];
    }
@endphp

<script>
    // Pastikan DOM sudah ready sebelum menjalankan script
    (function() {
        // Tambahkan class ke body segera
        if (document.body) {
            document.body.classList.add('app-shell-enabled');
        } else {
            document.addEventListener('DOMContentLoaded', function() {
                document.body.classList.add('app-shell-enabled');
            });
        }
        
        // Update tanggal di header secara real-time
        function updateHeaderDate() {
            const dateElement = document.getElementById('header-date');
            if (!dateElement) return;
            
            const now = new Date();
            const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
            const months = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 
                           'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            
            const dayName = days[now.getDay()];
            const day = now.getDate();
            const month = months[now.getMonth()];
            const year = now.getFullYear();
            
            dateElement.textContent = `${dayName}, ${day} ${month} ${year}`;
        }
        
        // Function untuk setup sidebar
        function setupSidebar() {
            const sidebarToggle = document.getElementById('sidebarToggle');
            const sidebar = document.querySelector('.app-sidebar');
            const sidebarOverlay = document.getElementById('sidebarOverlay');
            const sidebarLinks = document.querySelectorAll('.sidebar-link');
            
            // Helper function untuk toggle sidebar
            function toggleSidebar() {
                if (sidebar && sidebarOverlay) {
                    sidebar.classList.toggle('sidebar-open');
                    sidebarOverlay.classList.toggle('active');
                }
            }
            
            function closeSidebar() {
                if (sidebar && sidebarOverlay) {
                    sidebar.classList.remove('sidebar-open');
                    sidebarOverlay.classList.remove('active');
                }
            }
            
            // Event handler untuk sidebar toggle button
            if (sidebarToggle && sidebar && sidebarOverlay) {
                // Gunakan touchstart untuk mobile (lebih responsif)
                sidebarToggle.addEventListener('touchstart', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleSidebar();
                }, { passive: false });
                
                // Fallback untuk desktop
                sidebarToggle.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleSidebar();
                });
                
                console.log('Sidebar toggle button event listeners attached');
            } else {
                console.warn('Sidebar elements not found:', {
                    toggle: !!sidebarToggle,
                    sidebar: !!sidebar,
                    overlay: !!sidebarOverlay
                });
            }
            
            // Event handler untuk overlay (tutup sidebar saat klik overlay)
            if (sidebarOverlay) {
                sidebarOverlay.addEventListener('touchstart', function(e) {
                    e.preventDefault();
                    closeSidebar();
                }, { passive: false });
                
                sidebarOverlay.addEventListener('click', function(e) {
                    e.preventDefault();
                    closeSidebar();
                });
            }
            
            // Pastikan link sidebar bisa diklik di mobile
            if (sidebarLinks.length > 0) {
                sidebarLinks.forEach(link => {
                    // Tambahkan touchstart untuk responsivitas lebih baik
                    link.addEventListener('touchstart', function(e) {
                        // Biarkan event bubble untuk navigasi normal
                        // Hanya pastikan tidak ada delay
                        this.style.opacity = '0.7';
                    }, { passive: true });
                    
                    link.addEventListener('touchend', function(e) {
                        this.style.opacity = '';
                    }, { passive: true });
                    
                    // Tutup sidebar setelah klik link (untuk mobile)
                    link.addEventListener('click', function() {
                        if (window.innerWidth <= 768) {
                            closeSidebar();
                        }
                    });
                });
            }
        }
        
        // Jalankan setup saat DOM ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', function() {
                updateHeaderDate();
                setInterval(updateHeaderDate, 1000);
                setupSidebar();
            });
        } else {
            // DOM sudah ready
            updateHeaderDate();
            setInterval(updateHeaderDate, 1000);
            setupSidebar();
        }
    })();
</script>

<aside class="app-sidebar">
    <div class="sidebar-brand">
        <div class="logo-circle">
            <img src="{{ url('/images/mhs-logo.png') }}?v={{ file_exists(public_path('images/mhs-logo.png')) ? filemtime(public_path('images/mhs-logo.png')) : time() }}" alt="MHS Logo" class="sidebar-logo">
        </div>
        <div>
            <div>E-Rapor SMK Multistudi High School Batam</div>
            <small class="text-uppercase d-block mt-1">{{ $role }}</small>
        </div>
    </div>

    <ul class="sidebar-menu">
        @foreach($menus as $item)
            <li>
                <a href="{{ $item['url'] }}" class="sidebar-link {{ request()->is($item['pattern']) ? 'active' : '' }}">
                    <i class="bi {{ $item['icon'] }}"></i>
                    {{ $item['label'] }}
                </a>
            </li>
        @endforeach
        @if($role === 'guru' && $isWalikelas)
            <li>
                <a href="{{ url('/ledger/'.$user->id_kelas) }}" class="sidebar-link {{ request()->is('ledger*') ? 'active' : '' }}">
                    <i class="bi bi-journal-check"></i>
                    Ledger Nilai
                </a>
            </li>
        @endif
    </ul>
</aside>

<header class="app-header">
    <div class="header-left">
        <button class="sidebar-toggle d-md-none" id="sidebarToggle" aria-label="Toggle sidebar">
            <i class="bi bi-list"></i>
        </button>
        <div class="header-title">
            <strong class="d-none d-md-inline">E-Rapor SMK Multistudi High School Batam</strong>
            <strong class="d-md-none">E-Rapor SMK</strong>
            <div class="text-white-50 small" id="header-date">{{ now()->translatedFormat('l, d F Y') }}</div>
        </div>
    </div>
    <div class="user-menu">
        <div class="avatar">
            {{ strtoupper(substr($user->username ?? 'AD', 0, 2)) }}
        </div>
        <div class="user-info d-none d-md-block">
            <div style="font-weight: 600;">{{ $user->namawalas ?? $user->nama ?? $user->name ?? 'Pengguna' }}</div>
            <small>{{ strtoupper($role) }}</small>
        </div>
        <a href="{{ url('/logout') }}" class="logout-btn">
            <span class="d-none d-md-inline">Keluar</span>
            <i class="bi bi-box-arrow-right d-md-none"></i>
        </a>
    </div>
</header>

<div class="sidebar-overlay" id="sidebarOverlay"></div>
