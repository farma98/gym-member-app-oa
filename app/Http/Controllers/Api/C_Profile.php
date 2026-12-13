<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;

class C_Profile
{
	public function index(Request $request)
	{
		$user = $request->user()?->load(['province', 'city', 'role']);
		return response()->json($user);
	}
}
