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
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        // Slow password guessing against one account, and from one address.
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(Str::lower($request->string('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
        RateLimiter::for('register', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
    }
}
