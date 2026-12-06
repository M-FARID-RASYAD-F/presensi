<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\FaceProfileStatus;
use App\Models\TeacherFaceProfile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View as ViewInstance;
use Throwable;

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
        PasswordRule::defaults(function (): PasswordRule {
            return PasswordRule::min(8)->letters()->numbers();
        });

        View::composer('layouts.app', function (ViewInstance $view): void {
            $pendingFaceAlerts = 0;

            try {
                $user = auth()->user();
                if ($user && $user->hasRole(['admin', 'tu']) && Schema::hasTable('teacher_face_profiles')) {
                    $pendingFaceAlerts = TeacherFaceProfile::query()
                        ->where('status', FaceProfileStatus::Pending->value)
                        ->count();
                }
            } catch (Throwable) {
                $pendingFaceAlerts = 0;
            }

            $view->with('pendingFaceAlerts', $pendingFaceAlerts);
        });
    }
}
