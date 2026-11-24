<?php

namespace App\Providers;

use App\Modules\Complaints\Application\ComplaintStore;
use App\Modules\Complaints\Infrastructure\Complaint;
use App\Modules\Complaints\Infrastructure\MysqlComplaintStore;
use App\Modules\Complaints\Presentation\ComplaintPolicy;
use App\Modules\Complaints\Presentation\CreateComplaintForm;
use App\Modules\Complaints\Presentation\HandlingResultForm;
use App\Modules\Identity\Presentation\EnsureActiveAccount;
use Illuminate\Auth\Events\Failed;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ComplaintStore::class, MysqlComplaintStore::class);
    }

    public function boot(): void
    {
        Gate::policy(Complaint::class, ComplaintPolicy::class);
        Event::listen(Failed::class, static function (): void {
            Log::notice('auth.login_failed');
        });
        Livewire::component('create-complaint-form', CreateComplaintForm::class);
        Livewire::component('handling-result-form', HandlingResultForm::class);
        Livewire::addPersistentMiddleware([EnsureActiveAccount::class]);

        RateLimiter::for('login', function (Request $request) {
            $username = $request->input('username');
            $key = is_string($username) ? strtolower(trim($username)) : '';

            return [
                Limit::perMinute(30)->by('login-ip:'.$request->ip()),
                Limit::perMinute(5)->by('login-user:'.hash('sha256', $key.'|'.$request->ip())),
            ];
        });
        RateLimiter::for('register', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));
    }
}
