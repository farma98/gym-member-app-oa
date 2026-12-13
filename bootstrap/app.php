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
		$middleware->web(append: [
			RememberMe::class,
			ShareUser::class,
		]);

		$middleware->alias([
			'force.json' => \App\Http\Middleware\ForceJsonResponse::class,
		]);

		// Pastikan middleware untuk API route
		$middleware->group('api', [
			\App\Http\Middleware\ForceJsonResponse::class,
		]);
	})
	->withExceptions(function (Exceptions $exceptions) {
		$exceptions->render(function (AuthenticationException $e, $request) {
			if ($request->is('api/*') || $request->expectsJson()) {
				return response()->json([
					'status'  => false,
					'message' => 'Unauthenticated.',
				], 401);
			}

			return redirect()->guest(url('/login'));
		});
	})->create();
