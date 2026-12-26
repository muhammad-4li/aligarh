<?php

namespace App\Providers;


use App\Model\StudentResult;
use App\Model\ExamRemark;
use App\Model\StudentAttendance;
use App\Model\InvoiceMaster;

use App\Observers\StudentResultObserver;
use App\Observers\ExamRemarkObserver;
use App\Observers\StudentAttendanceObserver;
use App\Observers\InvoiceMasterObserver;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\URL;
use Illuminate\Database\Eloquent\Relations\Relation;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Configure morphMap for polymorphic relationships
        Relation::morphMap([
            'student' => 'App\Model\Student',
            'employee' => 'App\Model\Employee',
            'teacher' => 'App\Model\Teacher',
            'guardian' => 'App\Model\Guardian',
        ]);
        StudentResult::observe(StudentResultObserver::class);
        ExamRemark::observe(ExamRemarkObserver::class);
        StudentAttendance::observe(StudentAttendanceObserver::class);
        InvoiceMaster::observe(InvoiceMasterObserver::class);

        // Scopes for the mobile app tokens (moved from AuthServiceProvider).
        // Keys live in the app's storage/ folder for all schools. Without this, Passport would
        // look in the school's own storage folder (tenancy suffixes storage_path()).
        Passport::loadKeysFrom(storage_path());

        // SPA login: 5 tries a minute per user name and IP.
        // 5 tries a minute for one account from one address, and 30 a minute from one
        // address in all (stops trying many user names from the same place).
        RateLimiter::for('spa-login', fn (Request $request) => [
            Limit::perMinute(5)->by('account:' . mb_strtolower((string) $request->input('login')) . '|' . $request->ip()),
            Limit::perMinute(30)->by('ip:' . $request->ip()),
        ]);

        // The classic sign-in page and the guardian and TMS apps get the same limits
        // (they sent no limit at all: anyone could try passwords as fast as they liked).
        RateLimiter::for('sign-in', function (Request $request) {
            $login = $request->input('login') ?? $request->input('userid') ?? $request->input('user_id') ?? $request->input('email') ?? '';

            return [
                Limit::perMinute(5)->by('account:' . mb_strtolower(is_string($login) ? $login : '') . '|' . $request->ip()),
                Limit::perMinute(30)->by('ip:' . $request->ip()),
            ];
        });

        Passport::tokensCan([
            'guardian' => 'Guardian Application',
            'tms' => 'TMS Attendance Portal',
        ]);

        if (config('app.ssl')) { 
            URL::forceScheme('https');
        }
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

}
