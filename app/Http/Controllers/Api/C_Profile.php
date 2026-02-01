<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;

class C_Profile
{
	public function index(Request $request)
	{
		return response()->json($request->user());
	}
}
