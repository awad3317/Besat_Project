<?php

use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\superAdmin;
use App\Http\Middleware\FirebaseCors;
use Illuminate\Foundation\Application;
use App\Http\Middleware\UserMiddleware;
use App\Http\Middleware\DriverMiddleware;
use App\Http\Middleware\OtpRateLimitMiddleware;
use App\Http\Middleware\SanctumApiAuthMiddleware;
use App\Http\Middleware\VerifyAppAccessMiddleware;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            "user"=>  UserMiddleware::class,
            "driver" => DriverMiddleware::class,
            "auth.sanctum.api" => SanctumApiAuthMiddleware::class,
            "verify.app.access" => VerifyAppAccessMiddleware::class,
            "otp.rate.limit" => OtpRateLimitMiddleware::class,
            "admin" => AdminMiddleware::class,
            "superAdmin"=> superAdmin::class,
            // "awad" => FirebaseCors::class,
        ]);
        $middleware->appendToGroup('api', [
            'verify.app.access',
            
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
