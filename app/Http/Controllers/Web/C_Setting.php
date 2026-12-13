<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateSettingRequest;
use App\Models\M_Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class C_Setting extends Controller
{
	protected $user;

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

		$setting = M_Setting::where('id', 1)->first();
		if (!$setting) {
			$setting = M_Setting::create([
				'st_name'        => 'Gym Member App (GMA)',
				'st_phone'       => '081234567890',
				'st_email'       => 'support@gymmemberoa.local',
				'st_address'     => 'Jakarta, Indonesia',
				'st_website'     => url('/'),
				'st_description' => 'Platform Aggregator Keanggotaan Multi-Gym',
				'created_by'     => $user->id,
			]);
		}

		$data['title'] = 'Menu Data System';
		$data['data'] = $setting;
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Setting', 'link' => ''],
			['name' => 'System', 'link' => '']
		];

		return view('pages.home.setting.index', compact('user', 'data'));
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(UpdateSettingRequest $request, $id)
	{
		checkAccess('setting_system', 'a_update');

		$data = M_Setting::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			], 404);
		}

		try {
			DB::beginTransaction();

			$before = $this->redactSecrets($data->toArray());

			$logoPath = $data->st_logo;
			if ($request->hasFile('st_logo')) {
				if ($logoPath && Storage::disk('public')->exists($logoPath)) {
					Storage::disk('public')->delete($logoPath);
				}
				$file = $request->file('st_logo');
				$ext = strtolower($file->getClientOriginalExtension() ?: 'png');
				$logoPath = Storage::disk('public')->putFileAs('setting', $file, 'logo_' . time() . '.' . $ext);
			}

			$faviconPath = $data->st_favicon;
			if ($request->hasFile('st_favicon')) {
				if ($faviconPath && Storage::disk('public')->exists($faviconPath)) {
					Storage::disk('public')->delete($faviconPath);
				}
				$file = $request->file('st_favicon');
				$ext = strtolower($file->getClientOriginalExtension() ?: 'ico');
				$faviconPath = Storage::disk('public')->putFileAs('setting', $file, 'favicon_' . time() . '.' . $ext);
			}

			$firebaseKey = trim((string) $request->input('st_firebase_key', ''));
			$playstoreUrl = trim((string) $request->input('st_playstore_url', ''));
			$appstoreUrl = trim((string) $request->input('st_appstore_url', ''));

			$data->update([
				'st_name'          => trim($request->st_name),
				'st_phone'         => trim($request->st_phone),
				'st_email'         => trim($request->st_email),
				'st_website'       => trim($request->st_website),
				'st_address'       => trim($request->st_address),
				'st_description'   => trim($request->st_description),
				'st_logo'          => $logoPath,
				'st_favicon'       => $faviconPath,
				'st_firebase_key'  => $firebaseKey !== '' ? $firebaseKey : null,
				'st_playstore_url' => $playstoreUrl !== '' ? $playstoreUrl : null,
				'st_appstore_url'  => $appstoreUrl !== '' ? $appstoreUrl : null,
				'updated_by'       => $request->user()->id,
				'updated_at'       => Carbon::now(),
			]);

			$fresh = $data->fresh();
			$after = $this->redactSecrets($fresh->toArray());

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
				'status'  => true,
				'message' => 'Pengaturan sistem berhasil diperbarui.',
				'data'    => [
					'logo_url'         => $fresh->st_logo ? asset('storage/' . $fresh->st_logo) : null,
					'favicon_url'      => $fresh->st_favicon ? asset('storage/' . $fresh->st_favicon) : null,
					'st_playstore_url' => $fresh->st_playstore_url,
					'st_appstore_url'  => $fresh->st_appstore_url,
				],
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status'  => false,
				'message' => 'Failed to update data',
				'error'   => safeExceptionMessage($e),
			], 500);
		}
	}

	private function redactSecrets(array $record): array
	{
		if (!empty($record['st_firebase_key'])) {
			$record['st_firebase_key'] = '[REDACTED]';
		}

		return $record;
	}
}
