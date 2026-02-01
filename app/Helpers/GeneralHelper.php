<?php

use App\Models\M_AuditLog;
use App\Models\M_GymPhoto;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

if (!function_exists('formatRupiah')) {
	function formatRupiah($angka, $prefix = true)
	{
		if (!is_numeric($angka)) {
			return $prefix ? 'Rp 0' : '0';
		}

		$hasil = number_format($angka, 0, ',', '.');
		return $prefix ? 'Rp ' . $hasil : $hasil;
	}
}

if (!function_exists('saveLogActivity')) {
	function saveLogActivity($userId, $alAction, $alDescription, $alData)
	{
		$log = new M_AuditLog;
		$log->user_id = $userId;
		$log->al_action = $alAction;
		$log->al_description = $alDescription;
		$log->al_data = $alData;
		$log->created_by = $userId;
		$log->created_at = date('Y-m-d H:i:s');
		$log->updated_at = null;
		$log->save();
	}
}

if (!function_exists('checkAccess')) {
	function checkAccess($accessLink = null, $accessData = null)
	{
		if (!isAllowedAccess($accessLink, $accessData)) {
			abort(403, 'Access denied, you do not have permission.');
		}

		return true;
	}
}

if (!function_exists('isAllowedAccess')) {
	function isAllowedAccess($accessLink = null, $accessData = null)
	{
		// Pastikan parameter tidak null
		if (is_null($accessLink) || is_null($accessData)) {
			return false;
		}

		$roleId = Auth::user()->role_id ?? null;

		// Superadmin (role_id = 1) langsung lolos
		if ($roleId == 1) {
			return true;
		}

		// Cek apakah akses tersedia
		$exists = DB::table('tbl_accesses')
			->leftJoin('tbl_menus', 'tbl_accesses.menu_id', '=', 'tbl_menus.id')
			->where('tbl_menus.a_link', $accessLink)
			->where('tbl_accesses.role_id', $roleId)
			->where('tbl_accesses.' . $accessData, '1')
			->exists(); // lebih efisien daripada count()

		if ($exists) {
			return true;
		} else {
			return false;
		}
	}
}

if (!function_exists('uploadSinglePhoto')) {
	function uploadSinglePhoto($file, $oldPhoto = null, $folder = null, $filename = null)
	{
		// Delete old photo if exists
		if ($oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
			Storage::disk('public')->delete($oldPhoto);
		}

		// Ensure folder exists in storage/app/public
		Storage::disk('public')->makeDirectory($folder);

		// Resize & optimize
		$manager = new ImageManager(driver: new Driver());
		$image = $manager->read($file->getRealPath())
			->resize(800, null, fn($c) => $c->aspectRatio())
			->toJpeg(75);

		// Save into storage (public disk)
		$path = $folder . '/' . $filename;
		Storage::disk('public')->put($path, $image);

		return $path; // e.g., "profile/user123.jpg"
	}
}

if (!function_exists('deleteSinglePhoto')) {
	function deleteSinglePhoto($path)
	{
		if ($path && Storage::disk('public')->exists($path)) {
			Storage::disk('public')->delete($path);
		}
	}
}

if (!function_exists('uploadMultipleImages')) {

	function uploadMultipleImages($modelClass, $foreignKey, $foreignId, $files, $photoField, $folderPath, $userId)
	{
		if (!$files) return;

		// Ambil data foto lama
		$oldPhotos = $modelClass::where($foreignKey, $foreignId)->get();

		foreach ($oldPhotos as $old) {
			if ($old->$photoField && Storage::disk('public')->exists($old->$photoField)) {
				Storage::disk('public')->delete($old->$photoField);
			}
		}

		// Hapus record lama
		$modelClass::where($foreignKey, $foreignId)->delete();

		// Upload foto baru
		foreach ($files as $index => $file) {

			if (!$file || !$file->isValid()) continue;

			$fileName = 'img_' . time() . "_{$index}.jpg";
			$storagePath = "{$folderPath}/" . $fileName;

			$manager = new ImageManager(driver: new Driver());
			$image = $manager->read($file->getRealPath())
				->resize(1000, null, fn($c) => $c->aspectRatio())
				->toJpeg(80);

			Storage::disk('public')->put($storagePath, $image);

			$modelClass::create([
				$foreignKey => $foreignId,
				$photoField => $storagePath,
				'created_by' => $userId,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);
		}
	}
}

if (!function_exists('deleteMultiplePhotos')) {
	function deleteMultiplePhotos($photos, $column = null)
	{
		foreach ($photos as $photo) {

			$path = $photo->{$column}; // akses kolom nama file

			if ($path && Storage::disk('public')->exists($path)) {
				Storage::disk('public')->delete($path);
			}
		}
	}
}
