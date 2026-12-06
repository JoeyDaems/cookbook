<?php

namespace App\Providers;

use Anthropic\Client;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Claude reads recipes from photos and text; reads can take a while.
        $this->app->bind(Client::class, fn (): Client => new Client(
            apiKey: (string) config('services.anthropic.key'),
            requestOptions: ['timeout' => 120.0],
        ));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureRateLimiting();
    }

    /**
     * Reading a recipe with Claude costs money per call, so besides a per-user
     * pace there's a daily cap per IP that holds however many accounts share it.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('read-recipe', fn (Request $request): array => [
            Limit::perMinute(10)->by('user:'.$request->user()->id),
            Limit::perDay(50)->by('ip:'.$request->ip()),
        ]);
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
