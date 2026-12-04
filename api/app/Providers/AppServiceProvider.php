<?php

namespace App\Providers;

use App\Models\Event;
use App\Models\EventSession;
use App\Models\EventType;
use App\Models\GalleryItem;
use App\Models\OAuthClient;
use App\Models\Section;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Speaker;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\TicketType;
use App\Models\User;
use App\Observers\ContentObserver;
use App\Policies\RolePolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Role;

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
        Passport::useClientModel(OAuthClient::class);
        // Only the first-party admin client exists and it skips consent, so there is no consent screen to show.
        Passport::authorizationView(fn () => abort(403, 'Only first-party clients are supported.'));
        Passport::tokensExpireIn(now()->addHour());
        Passport::refreshTokensExpireIn(now()->addDays(30));

        // Public content changes -> queued signed webhook so the portal revalidates its cache.
        foreach ([
            Event::class, EventSession::class, EventType::class, GalleryItem::class, Section::class, Speaker::class, TicketType::class,
            Service::class, Setting::class, TeamMember::class, Testimonial::class,
        ] as $model) {
            $model::observe(ContentObserver::class);
        }

        RateLimiter::for('login', fn (Request $request) => Limit::perMinute(10)->by($request->ip().'|'.strtolower((string) $request->input('email'))));
        RateLimiter::for('contact', fn (Request $request) => Limit::perMinute(config('contact.per_minute'))->by($request->ip()));
        RateLimiter::for('enquiry', fn (Request $request) => Limit::perMinute(config('events.enquiries_per_minute'))->by($request->ip()));
        RateLimiter::for('lookup', fn (Request $request) => Limit::perMinute(config('events.lookups_per_minute'))->by($request->ip()));
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(config('events.per_minute'))->by($request->ip()));

        Gate::policy(Role::class, RolePolicy::class);

        // Superadmin passes every gate check (permissions, policies, can: middleware).
        Gate::before(fn (User $user) => $user->isSuperadmin() ? true : null);
    }
}
