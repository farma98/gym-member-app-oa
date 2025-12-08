<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class C_Setting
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
		checkAccess('setting_system', 'a_read');

		$user = $this->user;

		$data['title'] = 'Menu Data System';
		$data['data'] = M_Setting::where('id', 1)->first();
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Setting', 'link' => ''],
			['name' => 'System', 'link' => '']
		];

		return view('pages.home.setting.index', compact('user', 'data'));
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
	public function show(M_Setting $m_Setting)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit(M_Setting $m_Setting)
	{
		//
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(Request $request, $id)
	{
		checkAccess('setting_system', 'a_update');

		$data = M_Setting::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			// 🔥 take data before updating
			$before = $data->toArray();

			$data->update([
				'st_name' => $request->st_name,
				'st_phone' => $request->st_phone,
				'st_email' => $request->st_email,
				'st_website' => $request->st_website,
				'st_address' => $request->st_address,
				'st_description' => $request->st_description,
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			// 🔥 retrieve data after update
			$after = $data->fresh()->toArray();

			saveLogActivity(
				$request->user()->id,
				'Update',
				'Setting Data',
				"Update Setting ID: {$id}\n" .
					"Before:\n" . json_encode($before, JSON_PRETTY_PRINT) . "\n\n" .
					"After:\n" . json_encode($after, JSON_PRETTY_PRINT)
			);

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => "Data has been updated successfully."
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => "Failed to update data",
				'error' => $e->getMessage()
			]);
		}
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(M_Setting $m_Setting)
	{
		//
	}

	private function validationData(Request $request)
	{
		return  Validator::make($request->all(), [
			'st_name' => 'required',
			'st_phone' => 'required',
			'st_email' => 'required|email',
			'st_website' => 'required',
			'st_address' => 'required',
			'st_description' => 'required',
		], [
			'st_name.required' => 'Must Be Filled.',
			'st_phone.required' => 'Must Be Filled.',
			'st_email.required' => 'Must Be Filled.',
			'st_website.required' => 'Must Be Filled.',
			'st_address.required' => 'Must Be Filled.',
			'st_description.required' => 'Must Be Filled.',
		]);
	}
}
