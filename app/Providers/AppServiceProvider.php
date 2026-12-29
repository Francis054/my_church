<?php

namespace App\Providers;

use App\Interfaces\AnnouncementInterface;
use App\Interfaces\ChurchInterface;
use App\Interfaces\DuesInterface;
use App\Interfaces\DuesPaymentInterface;
use App\Interfaces\EventInterface;
use App\Interfaces\MemberInterface;
use App\Interfaces\TitheInterface;
use App\Interfaces\UserInterface;
use App\Repositories\AnnouncementRepository;
use App\Repositories\ChurchRepository;
use App\Repositories\DuesPaymentRepository;
use App\Repositories\DuesRepository;
use App\Repositories\EventRepository;
use App\Repositories\MemberRepository;
use App\Repositories\TitheRepository;
use App\Repositories\UserRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(ChurchInterface::class, ChurchRepository::class);
        $this->app->bind(MemberInterface::class, MemberRepository::class);
        $this->app->bind(DuesInterface::class, DuesRepository::class);
        $this->app->bind(DuesPaymentInterface::class, DuesPaymentRepository::class);
        $this->app->bind(EventInterface::class, EventRepository::class);
        $this->app->bind(AnnouncementInterface::class, AnnouncementRepository::class);
        $this->app->bind(TitheInterface::class, TitheRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Ids are whole numbers. Anything else is a 404, not a server error.
        Route::patterns(array_fill_keys(
            ['announcement', 'due', 'dues_payment', 'event', 'member', 'tithe', 'user'], '[0-9]{1,18}',
        ));

        // bcrypt ignores everything after 72 characters. On a live site, passwords
        // known from other sites' leaks are refused as well (haveibeenpwned.com is
        // sent only the first 5 characters of the password's hash).
        Password::defaults(function () {
            $rule = Password::min(10)->max(72);

            return $this->app->isProduction() ? $rule->uncompromised() : $rule;
        });

        // Slow password guessing against one account, and from one address.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower(is_string($request->input('email')) ? $request->input('email') : '').'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
    }
}
