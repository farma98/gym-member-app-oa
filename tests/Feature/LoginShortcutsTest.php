<?php

namespace Tests\Feature;

use Database\Seeders\S_City;
use Database\Seeders\S_Province;
use Database\Seeders\S_Role;
use Database\Seeders\S_User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginShortcutsTest extends TestCase
{
	use RefreshDatabase;

	public function test_login_shortcuts_hidden_when_disabled(): void
	{
		config(['app.show_login_shortcuts' => false]);

		$response = $this->get('/login');

		$response->assertOk();
		$response->assertDontSee('Pintasan Akun Demo');
		$response->assertDontSee('applicator@example.com');
		$response->assertDontSee('password123');
	}

	public function test_login_shortcuts_shown_when_enabled(): void
	{
		$this->seed([
			S_Role::class,
			S_Province::class,
			S_City::class,
			S_User::class,
		]);

		config(['app.show_login_shortcuts' => true]);

		$response = $this->get('/login');

		$response->assertOk();
		$response->assertSee('Pintasan Akun Demo');
		$response->assertSee('Superadmin (Applicator)');
		$response->assertSee('applicator@example.com');
		$response->assertSee('fillShortcut(');
	}
}
