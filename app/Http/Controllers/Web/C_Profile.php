<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Access;
use App\Models\M_User;
use Illuminate\Http\Request;

class C_Profile
{
	public function __construct(Request $request)
	{
		$this->user = $request->user();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index()
	{
		checkAccess('profile', 'a_read');

		$user = $this->user;

		$data['title'] = 'Profile Data';
		$data['data'] = M_User::with('role')->where('id', $user->id)->first();
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Profile', 'link' => ''],
			['name' => '', 'link' => '']
		];

		return view('pages.home.profile.index', compact('user', 'data'));
	}

	/**
	 * Show the form for creating a new resource.
	 */
	public function create()
	{
		//
	}

	/**
	 * Store a newly created resource in storage.
	 */
	public function store(Request $request)
	{
		//
	}

	/**
	 * Display the specified resource.
	 */
	public function show(M_Access $m_Access)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit(M_Access $m_Access)
	{
		//
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(Request $request, M_Access $m_Access)
	{
		//
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(M_Access $m_Access)
	{
		//
	}
}
