<?php

use App\Http\Middleware\RememberMe;
use App\Http\Middleware\ShareUser;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
	->withRouting(
		web: __DIR__ . '/../routes/web.php',
		commands: __DIR__ . '/../routes/console.php',
		health: '/up',
	)
	->withMiddleware(function (Middleware $middleware) {
		$middleware->append(ShareUser::class);
		$middleware->append(RememberMe::class);
	})
	->withExceptions(function (Exceptions $exceptions) {
		//
	})->create();
