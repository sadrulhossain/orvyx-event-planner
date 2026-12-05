<?php

use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\ContactMessageController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\EnquiryController;
use App\Http\Controllers\Api\V1\EventController;
use App\Http\Controllers\Api\V1\EventImageController;
use App\Http\Controllers\Api\V1\EventSessionController;
use App\Http\Controllers\Api\V1\EventTypeController;
use App\Http\Controllers\Api\V1\GalleryItemController;
use App\Http\Controllers\Api\V1\GalleryItemImageController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\LocalesController;
use App\Http\Controllers\Api\V1\LogoutController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MeMenusController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PublicEventController;
use App\Http\Controllers\Api\V1\RegistrationController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SectionController;
use App\Http\Controllers\Api\V1\SectionImageController;
use App\Http\Controllers\Api\V1\SectionPanelController;
use App\Http\Controllers\Api\V1\ServiceController;
use App\Http\Controllers\Api\V1\ServiceImageController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\SettingImageController;
use App\Http\Controllers\Api\V1\SpeakerController;
use App\Http\Controllers\Api\V1\SpeakerImageController;
use App\Http\Controllers\Api\V1\TeamMemberController;
use App\Http\Controllers\Api\V1\TeamMemberImageController;
use App\Http\Controllers\Api\V1\TestimonialController;
use App\Http\Controllers\Api\V1\TestimonialImageController;
use App\Http\Controllers\Api\V1\TicketTypeController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Middleware\LocalizePublicResponse;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('health', HealthController::class);
    Route::get('meta/locales', LocalesController::class);

    // Public content (visible rows only). `?lang=` collapses bilingual pairs into one language.
    Route::middleware(LocalizePublicResponse::class)->group(function (): void {
        Route::get('public/settings', [SettingController::class, 'publicShow']);
        Route::get('public/sections', [SectionController::class, 'publicIndex']);
        Route::get('public/services', [ServiceController::class, 'publicIndex']);
        Route::get('public/services/{service}', [ServiceController::class, 'publicShow']);
        Route::get('public/testimonials', [TestimonialController::class, 'publicIndex']);
        Route::get('public/team', [TeamMemberController::class, 'publicIndex']);
        Route::get('public/gallery', [GalleryItemController::class, 'publicIndex']);
        Route::get('public/event-types', [PublicEventController::class, 'types']);
        Route::get('public/events', [PublicEventController::class, 'index']);
        Route::get('public/events/{slug}', [PublicEventController::class, 'show']);
    });

    // Registration form: throttled per visitor; capacity is checked inside the service.
    Route::post('public/events/{slug}/registrations', [PublicEventController::class, 'register'])->middleware('throttle:registration');

    Route::get('public/registrations/{code}', [PublicEventController::class, 'registration'])->where('code', 'EV-[A-Z2-9]{8}')->middleware('throttle:lookup');
    Route::get('public/registrations/{code}/ticket.svg', [PublicEventController::class, 'ticket'])->where('code', 'EV-[A-Z2-9]{8}')->middleware('throttle:lookup');
    Route::get('public/registrations/{code}/event.ics', [PublicEventController::class, 'calendar'])->where('code', 'EV-[A-Z2-9]{8}')->middleware('throttle:lookup');
    Route::post('enquiries', [EnquiryController::class, 'store'])->middleware('throttle:enquiry');

    // Contact form: captcha first, then the throttled submit.
    Route::get('public/captcha', [ContactController::class, 'captcha'])->middleware('throttle:30,1');
    Route::post('contact', [ContactController::class, 'store'])->middleware('throttle:contact');

    // Authenticated routes. Module routes add ->middleware('can:<permission>').
    Route::middleware('auth:api')->group(function (): void {
        Route::get('me', MeController::class);
        Route::get('me/menus', MeMenusController::class);
        Route::patch('me', [ProfileController::class, 'update']);
        Route::post('logout', LogoutController::class);
        Route::get('dashboard', DashboardController::class)->middleware('can:dashboard.view');

        // Content (edit-only: seeded rows, no create/delete)
        // Single-section screens (hero, about): permissions <key>.view / <key>.update.
        foreach (['hero', 'about'] as $key) {
            Route::get($key, [SectionPanelController::class, 'show'])->defaults('key', $key)->middleware("can:{$key}.view");
            Route::patch($key, [SectionPanelController::class, 'update'])->defaults('key', $key)->middleware("can:{$key}.update");
            Route::post("{$key}/image", [SectionPanelController::class, 'storeImage'])->defaults('key', $key)->middleware("can:{$key}.update");
            Route::delete("{$key}/image", [SectionPanelController::class, 'destroyImage'])->defaults('key', $key)->middleware("can:{$key}.update");
        }
        Route::post('settings/logo', [SettingImageController::class, 'storeLogo']);
        Route::delete('settings/logo', [SettingImageController::class, 'destroyLogo']);
        Route::post('settings/favicon', [SettingImageController::class, 'storeFavicon']);
        Route::delete('settings/favicon', [SettingImageController::class, 'destroyFavicon']);
        Route::apiSingleton('settings', SettingController::class);
        Route::put('sections/reorder', [SectionController::class, 'reorder']);
        Route::apiResource('sections', SectionController::class)->only(['index', 'show', 'update']);
        Route::post('sections/{section}/image', [SectionImageController::class, 'store']);
        Route::delete('sections/{section}/image', [SectionImageController::class, 'destroy']);

        // Access: users, roles (+ the permission list for the matrix), menu tree
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class);
        Route::get('permissions', PermissionController::class)->middleware('can:roles.view');
        Route::put('menus/reorder', [MenuController::class, 'reorder']);
        Route::get('menus', [MenuController::class, 'index']);
        Route::patch('menus/{menu}', [MenuController::class, 'update']);

        // Content lists (full CRUD)

        Route::apiResource('services', ServiceController::class);
        Route::post('services/{service}/image', [ServiceImageController::class, 'store']);
        Route::delete('services/{service}/image', [ServiceImageController::class, 'destroy']);

        Route::apiResource('testimonials', TestimonialController::class);
        Route::post('testimonials/{testimonial}/image', [TestimonialImageController::class, 'store']);
        Route::delete('testimonials/{testimonial}/image', [TestimonialImageController::class, 'destroy']);

        Route::apiResource('team', TeamMemberController::class)->parameters(['team' => 'team_member']);
        Route::post('team/{team_member}/image', [TeamMemberImageController::class, 'store']);
        Route::delete('team/{team_member}/image', [TeamMemberImageController::class, 'destroy']);

        Route::apiResource('gallery', GalleryItemController::class)->parameters(['gallery' => 'gallery_item']);
        Route::post('gallery/{gallery_item}/image', [GalleryItemImageController::class, 'store']);
        Route::delete('gallery/{gallery_item}/image', [GalleryItemImageController::class, 'destroy']);

        // Events: types, events (+ cover), speakers (+ photo), sessions, ticket types, registrations (no create/delete)
        Route::apiResource('event-types', EventTypeController::class)->parameters(['event-types' => 'event_type']);
        Route::apiResource('events', EventController::class);
        Route::post('events/{event}/image', [EventImageController::class, 'store']);
        Route::delete('events/{event}/image', [EventImageController::class, 'destroy']);
        Route::apiResource('speakers', SpeakerController::class);
        Route::post('speakers/{speaker}/image', [SpeakerImageController::class, 'store']);
        Route::delete('speakers/{speaker}/image', [SpeakerImageController::class, 'destroy']);
        Route::apiResource('sessions', EventSessionController::class)->parameters(['sessions' => 'event_session']);
        Route::apiResource('ticket-types', TicketTypeController::class)->parameters(['ticket-types' => 'ticket_type']);
        Route::get('registrations/export', [RegistrationController::class, 'export'])->middleware('can:registrations.export');
        Route::apiResource('registrations', RegistrationController::class)->only(['index', 'show', 'update']);
        Route::apiResource('enquiries', EnquiryController::class)->only(['index', 'show', 'update', 'destroy']);

        // Contact inbox (no create/delete)
        Route::apiResource('contact-messages', ContactMessageController::class)
            ->only(['index', 'show'])->parameters(['contact-messages' => 'contact_message']);
        Route::post('contact-messages/{contact_message}/read', [ContactMessageController::class, 'markRead']);
    });
});
