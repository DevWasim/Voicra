<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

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
        \Illuminate\Support\Facades\Blade::directive('voicraUrl', function ($expression) {
            return "<?php 
                \$url = \Illuminate\Support\Facades\Storage::disk('s3')->temporaryUrl($expression, now()->addHour());
                if (config('app.env') === 'local') {
                    echo str_replace('http://minio:9000', 'http://localhost:9002', \$url);
                } else {
                    echo \$url;
                }
            ?>";
        });
    }
}
