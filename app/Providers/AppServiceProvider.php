<?php

namespace App\Providers;

use App\Settings\Settings;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(Settings::class);
    }

    public function boot(): void
    {
        // Slovenski URL-ji tudi za Route::resource (/narocniki/nov, /cenik/1/uredi)
        Route::resourceVerbs(['create' => 'nov', 'edit' => 'uredi']);

        // Predpomnilnik pisav za PDF (dompdf). Posodobitev map v storage/ ne ustvari,
        // zato jo ustvarimo sami – brez nje vsak PDF vrne napako 500.
        $fonts = storage_path('fonts');
        if (! is_dir($fonts)) {
            @mkdir($fonts, 0775, true);
        }
    }
}
