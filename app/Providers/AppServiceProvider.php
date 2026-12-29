<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\Project;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Email ke klien lewat pintu persetujuan admin (config renewal.client_email_mode).
        $this->app->bind(
            \App\Services\Finance\ReminderDispatcher::class,
            \App\Services\Finance\ApprovalReminderDispatcher::class
        );

        $this->app->singleton(\App\Services\Finance\FinanceClock::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('components.app.sidebar', function ($view): void {
            $badges = Cache::remember('sidebar.navigation.badges.v3', now()->addMinutes(5), fn () => [
                'client_count' => Client::count(),
                'active_project_count' => Project::clientWork()->where('status', 'in_progress')->count(),
                'seo_project_id' => Project::clientWork()->where('wants_seo', true)->latest('updated_at')->value('id'),
                'competitor_research_count' => Project::competitorResearch()->count(),
            ]);

            $view->with('navigationBadges', $badges);
        });
    }
}
