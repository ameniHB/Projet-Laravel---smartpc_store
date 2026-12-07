<?php

namespace App\Providers;

use App\Http\Controllers\ChatbotController;
use App\Models\Conversation;
use App\Models\User;
use App\Services\CartService;
use Illuminate\Auth\Events\Login;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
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
        Paginator::useBootstrapFive();

        Event::listen(function (Login $event): void {
            if (! $event->user instanceof User) {
                return;
            }

            app(CartService::class)->mergeGuestCartInto($event->user);

            $guestConversationKey = session(ChatbotController::SESSION_KEY);
            if ($guestConversationKey !== null) {
                Conversation::query()
                    ->where('session_id', $guestConversationKey)
                    ->whereNull('user_id')
                    ->update(['user_id' => $event->user->id]);
            }
        });

        View::composer('header', function ($view): void {
            $view->with('cartItemsCount', app(CartService::class)->count(auth()->user()));
        });
    }
}
