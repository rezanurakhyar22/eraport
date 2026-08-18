/**
 * Fungsi untuk memutar suara ayam berkokok dari file audio Pixabay
 * URL: https://pixabay.com/id/sound-effects/rooster-crowing-364473/
 */
function playRoosterSound() {
    try {
        // Coba gunakan file audio lokal terlebih dahulu (jika sudah diunduh)
        const localAudioUrl = '/audio/rooster-crowing-364473.mp3';
        
        // Alternatif: URL langsung dari Pixabay CDN
        const pixabayUrl = 'https://cdn.pixabay.com/download/audio/2022/03/15/audio_364473.mp3';
        
        const audio = new Audio();
        
        // Set volume (0.0 sampai 1.0)
        audio.volume = 0.8;
        
        // Coba load dari file lokal terlebih dahulu
        audio.src = localAudioUrl;
        
        // Event handler untuk error - jika gagal, coba dari Pixabay CDN
        audio.onerror = function(e) {
            console.log('Local file not found, trying Pixabay CDN...');
            audio.src = pixabayUrl;
            audio.load();
            audio.play().catch(function(error) {
                console.warn('Error playing audio from Pixabay, trying fallback:', error);
                playRoosterSoundFallback();
            });
        };
        
        // Event handler untuk sukses
        audio.oncanplaythrough = function() {
            audio.play().catch(function(error) {
                console.warn('Autoplay blocked, trying fallback:', error);
                // Jika autoplay diblokir, coba fallback
                playRoosterSoundFallback();
            });
        };
        
        // Coba play langsung
        audio.play().catch(function(error) {
            // Jika autoplay diblokir, coba load dulu lalu play
            audio.load();
            audio.play().catch(function(err) {
                console.warn('Error playing audio, trying fallback:', err);
                playRoosterSoundFallback();
            });
        });
        
        return true;
    } catch (error) {
        console.error('Error playing rooster sound:', error);
        // Fallback: coba gunakan oscillator sederhana
        return playRoosterSoundFallback();
    }
}

/**
 * Fallback: menggunakan oscillator dengan pattern yang lebih kompleks
 */
function playRoosterSoundFallback() {
    try {
        if (window.AudioContext || window.webkitAudioContext) {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            
            // Buat beberapa oscillator untuk suara yang lebih kaya
            const osc1 = ctx.createOscillator();
            const osc2 = ctx.createOscillator();
            const gainNode = ctx.createGain();
            const gainNode2 = ctx.createGain();
            
            // Oscillator utama - pattern naik turun
            osc1.type = 'sine';
            osc1.frequency.setValueAtTime(200, ctx.currentTime);
            osc1.frequency.exponentialRampToValueAtTime(280, ctx.currentTime + 0.2);
            osc1.frequency.exponentialRampToValueAtTime(350, ctx.currentTime + 0.4);
            osc1.frequency.exponentialRampToValueAtTime(450, ctx.currentTime + 0.6);
            osc1.frequency.exponentialRampToValueAtTime(380, ctx.currentTime + 0.8);
            
            // Oscillator kedua untuk harmonik
            osc2.type = 'sine';
            osc2.frequency.setValueAtTime(400, ctx.currentTime);
            osc2.frequency.exponentialRampToValueAtTime(560, ctx.currentTime + 0.2);
            osc2.frequency.exponentialRampToValueAtTime(700, ctx.currentTime + 0.4);
            osc2.frequency.exponentialRampToValueAtTime(900, ctx.currentTime + 0.6);
            osc2.frequency.exponentialRampToValueAtTime(760, ctx.currentTime + 0.8);
            
            // Envelope untuk oscillator utama
            gainNode.gain.setValueAtTime(0, ctx.currentTime);
            gainNode.gain.linearRampToValueAtTime(0.4, ctx.currentTime + 0.05);
            gainNode.gain.linearRampToValueAtTime(0.35, ctx.currentTime + 0.4);
            gainNode.gain.linearRampToValueAtTime(0.45, ctx.currentTime + 0.6);
            gainNode.gain.linearRampToValueAtTime(0, ctx.currentTime + 1.0);
            
            // Envelope untuk oscillator kedua (lebih lembut)
            gainNode2.gain.setValueAtTime(0, ctx.currentTime);
            gainNode2.gain.linearRampToValueAtTime(0.15, ctx.currentTime + 0.1);
            gainNode2.gain.linearRampToValueAtTime(0.2, ctx.currentTime + 0.5);
            gainNode2.gain.linearRampToValueAtTime(0, ctx.currentTime + 1.0);
            
            osc1.connect(gainNode);
            osc2.connect(gainNode2);
            gainNode.connect(ctx.destination);
            gainNode2.connect(ctx.destination);
            
            osc1.start(ctx.currentTime);
            osc2.start(ctx.currentTime);
            osc1.stop(ctx.currentTime + 1.0);
            osc2.stop(ctx.currentTime + 1.0);
            
            return true;
        }
        
        return false;
    } catch (error) {
        console.error('Error in fallback rooster sound:', error);
        return false;
    }
}

// Auto-play saat halaman dimuat jika ada flag
document.addEventListener('DOMContentLoaded', function() {
    // Cek jika ada session flash untuk login success
    const loginSuccess = document.querySelector('[data-login-success]');
    if (loginSuccess) {
        // Tunggu sedikit agar halaman selesai dimuat
        setTimeout(() => {
            playRoosterSound();
        }, 300);
    }
});

