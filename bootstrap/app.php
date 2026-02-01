<?php

use App\Http\Middleware\ForceJsonResponse;
use App\Http\Middleware\RememberMe;
use App\Http\Middleware\ShareUser;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
	->withRouting(
		web: __DIR__ . '/../routes/web.php',
		api: __DIR__ . '/../routes/api.php', // Add This Line
		commands: __DIR__ . '/../routes/console.php',
		health: '/up',
	)
	->withMiddleware(function (Middleware $middleware) {
		$middleware->append(ShareUser::class);
		$middleware->append(RememberMe::class);

		$middleware->alias([
			'force.json' => \App\Http\Middleware\ForceJsonResponse::class,
		]);

		// Pastikan middleware untuk API route
		$middleware->group('api', [
			\App\Http\Middleware\ForceJsonResponse::class,
		]);
	})
	->withExceptions(function (Exceptions $exceptions) {
		// 🔥 Override default behavior
		$exceptions->render(function (AuthenticationException $e, $request) {
			return response()->json([
				'message' => 'Unauthenticated.'
			], 401);
		});
	})->create();
