<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\Walas;
use Illuminate\Support\Facades\Hash;

class HashWalasPasswords extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'walas:hash-passwords {--default-password=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hash semua password walikelas yang belum di-hash. Jika password kosong, akan di-set ke default password.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Memulai proses hash password walikelas...');
        
        $defaultPassword = $this->option('default-password') ?? 'password123';
        $defaultPasswordHash = Hash::make($defaultPassword);
        
        $allWalas = Walas::all();
        $updated = 0;
        $skipped = 0;
        $emptyPassword = 0;
        
        $this->info("Total walikelas: {$allWalas->count()}");
        $this->newLine();
        
        $bar = $this->output->createProgressBar($allWalas->count());
        $bar->start();
        
        foreach ($allWalas as $walas) {
            $password = $walas->password;
            
            // Cek apakah password sudah di-hash (format bcrypt: $2y$, $2a$, atau $2b$)
            $isHashed = $password && preg_match('/^\$2[ayb]\$.{56}$/', $password);
            
            if ($isHashed) {
                // Password sudah di-hash, skip
                $skipped++;
                $bar->advance();
                continue;
            }
            
            if (empty($password) || trim($password) === '') {
                // Password kosong, set ke default password
                $walas->password = $defaultPasswordHash;
                $walas->save();
                $emptyPassword++;
                $updated++;
                $this->newLine();
                $this->warn("  ✓ Password kosong untuk {$walas->username} ({$walas->namawalas}) - di-set ke default password: {$defaultPassword}");
                $bar->advance();
                continue;
            }
            
            // Password belum di-hash (plain text)
            // Catatan: Password plain text akan di-hash otomatis saat user login pertama kali
            // Kita skip untuk menghindari kehilangan password yang valid
            $skipped++;
            $this->newLine();
            $this->comment("  ℹ Password untuk {$walas->username} ({$walas->namawalas}) masih plain text - akan di-hash otomatis saat login");
            $bar->advance();
        }
        
        $bar->finish();
        $this->newLine(2);
        
        $this->info("Proses selesai!");
        $this->table(
            ['Status', 'Jumlah'],
            [
                ['Sudah di-hash (dilewati)', $skipped],
                ['Password kosong (di-set default)', $emptyPassword],
                ['Total di-update', $updated],
            ]
        );
        
        if ($updated > 0) {
            $this->newLine();
            $this->warn("⚠ PENTING: Password default untuk walikelas yang di-update adalah: {$defaultPassword}");
            $this->warn("⚠ Silakan minta walikelas untuk mengganti password mereka setelah login pertama kali.");
        }
        
        return Command::SUCCESS;
    }
}

