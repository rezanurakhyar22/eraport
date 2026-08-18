<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Set APP_URL dinamis berdasarkan request saat ini
        // Ini memungkinkan asset (CSS/JS) dimuat dengan benar
        // saat diakses via IP lokal atau IP publik
        if ($this->app->runningInConsole() === false) {
            try {
                $request = $this->app->make(Request::class);
                $scheme = $request->getScheme();
                $host = $request->getHost();
                $port = $request->getPort();
                
                // Build URL dengan port jika bukan port standar (80 untuk http, 443 untuk https)
                $url = $scheme . '://' . $host;
                if (($scheme === 'http' && $port !== 80) || ($scheme === 'https' && $port !== 443)) {
                    $url .= ':' . $port;
                }
                
                // Force URL helper untuk menggunakan URL saat ini
                URL::forceRootUrl($url);
                
                // Set APP_URL ke URL saat ini
                config(['app.url' => $url]);
                config(['app.asset_url' => $url]);
            } catch (\Exception $e) {
                // Jika request tidak tersedia, gunakan default
            }
        }
    }
}
