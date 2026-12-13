<?php

use App\Models\M_AuditLog;
use App\Models\M_GymPhoto;
use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_Notification;
use App\Models\M_ProfitTransaction;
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

if (!function_exists('isAdminRole')) {
	function isAdminRole($user = null)
	{
		$user = $user ?? Auth::user();
		if (!$user) {
			return false;
		}

		if ((int) ($user->id ?? 0) === 1 || in_array((int) ($user->role_id ?? 0), [1, 6], true)) {
			return true;
		}

		$roleLevel = DB::table('tbl_roles')->where('id', $user->role_id)->value('r_level');
		return $roleLevel !== null && (int) $roleLevel <= 2;
	}
}

if (!function_exists('canAccessWebPanel')) {
	/**
	 * Role yang diizinkan masuk Web Admin Panel: Applicator (1), Owner/Mitra (2), dan Staff (3).
	 * Customer (level >= 4) ditolak.
	 */
	function canAccessWebPanel($user = null): bool
	{
		$user = $user ?? Auth::user() ?? session('user');
		if (!$user) {
			return false;
		}

		if (isAdminRole($user)) {
			return true;
		}

		$roleLevel = DB::table('tbl_roles')->where('id', $user->role_id)->value('r_level');
		return $roleLevel !== null && (int) $roleLevel <= 3;
	}
}

if (!function_exists('getUserScopedGymIds')) {
	/**
	 * Mengembalikan daftar gym_id yang diizinkan untuk user berdasarkan tbl_gym_staffs.
	 * - `null`: akses global (Superadmin r_level=1, atau Owner pusat tanpa penugasan cabang spesifik).
	 * - `int[]`: terbatas pada gym yang di-assign aktif (`gs_is_active = 1`) di tbl_gym_staffs
	 *            (atau array kosong `[]` untuk Staff r_level>=3 yang belum ditugaskan ke gym manapun).
	 */
	function getUserScopedGymIds($user = null): ?array
	{
		$user = $user ?? Auth::user() ?? session('user');
		if (!$user) {
			return [];
		}

		if ((int) ($user->id ?? 0) === 1 || (int) ($user->role_id ?? 0) === 1) {
			return null;
		}

		$roleLevel = DB::table('tbl_roles')->where('id', $user->role_id)->value('r_level');
		if ($roleLevel !== null && (int) $roleLevel === 1) {
			return null;
		}

		$assignedGymIds = DB::table('tbl_gym_staffs')
			->where('user_id', $user->id)
			->where('gs_is_active', 1)
			->pluck('gym_id')
			->map(fn($id) => (int) $id)
			->unique()
			->values()
			->all();

		if (!empty($assignedGymIds)) {
			return $assignedGymIds;
		}

		if ($roleLevel !== null && (int) $roleLevel >= 3) {
			return [];
		}

		return null;
	}
}

if (!function_exists('isGymAllowedForUser')) {
	function isGymAllowedForUser(int $gymId, $user = null): bool
	{
		$scopedGymIds = getUserScopedGymIds($user);
		if ($scopedGymIds === null) {
			return true;
		}

		return in_array($gymId, $scopedGymIds, true);
	}
}

if (!function_exists('isAllowedAccess')) {
	function isAllowedAccess($accessLink = null, $accessData = null)
	{
		// Pastikan parameter tidak null
		if (is_null($accessLink) || is_null($accessData)) {
			return false;
		}

		$roleId = Auth::user()->role_id ?? session('user')->role_id ?? null;

		if (is_null($roleId)) {
			return false;
		}

		// Superadmin (role_id = 1) langsung lolos
		if ((int) $roleId === 1) {
			return true;
		}

		// Whitelist nama kolom permission untuk mencegah SQL injection
		$allowedColumns = ['a_menu', 'a_read', 'a_create', 'a_update', 'a_delete', 'a_approve'];
		if (!in_array($accessData, $allowedColumns, true)) {
			return false;
		}

		// Cek apakah akses tersedia
		return DB::table('tbl_accesses')
			->leftJoin('tbl_menus', 'tbl_accesses.menu_id', '=', 'tbl_menus.id')
			->where('tbl_menus.a_link', $accessLink)
			->where('tbl_accesses.role_id', $roleId)
			->where('tbl_accesses.' . $accessData, '1')
			->exists();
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

if (!function_exists('recordProfitTransactionsForPayment')) {
	function recordProfitTransactionsForPayment(M_MembershipPayment $payment, M_Membership $membership, int $actorUserId): int
	{
		// Idempotent: jangan gandakan transaksi jika sudah pernah dibuat untuk payment ini
		if (M_ProfitTransaction::where('membership_payment_id', $payment->id)->exists()) {
			return 0;
		}

		$rules = DB::table('tbl_plan_gyms as pg')
			->join('tbl_profit_gyms as ps', 'pg.id', '=', 'ps.plan_gym_id')
			->where('pg.plan_id', $membership->plan_id)
			->where('pg.pg_is_active', 1)
			->where('ps.ps_is_active', 1)
			->select(
				'pg.gym_id',
				'ps.id as profit_gym_id',
				'ps.ps_app_percentage',
				'ps.ps_app_flat_fee',
				'ps.ps_gym_percentage',
				'ps.ps_gym_flat_fee'
			)
			->get();

		if ($rules->isEmpty()) {
			return 0;
		}

		$count = $rules->count();
		$paymentTotal = (int) $payment->mp_amount;
		$baseShare = (int) floor($paymentTotal / $count);
		$remainder = $paymentTotal - ($baseShare * $count);
		$created = 0;

		foreach ($rules as $index => $rule) {
			$allocated = $baseShare + ($index === 0 ? $remainder : 0);
			$appPct = (int) ($rule->ps_app_percentage ?? 0);
			$appFlat = (int) ($rule->ps_app_flat_fee ?? 0);
			$gymPct = (int) ($rule->ps_gym_percentage ?? 0);
			$gymFlat = (int) ($rule->ps_gym_flat_fee ?? 0);

			if ($appPct === 0 && $appFlat === 0 && $gymPct === 0 && $gymFlat === 0) {
				$appAmount = 0;
				$gymAmount = $allocated;
				$totalAmount = $allocated;
			} else {
				$appAmount = (int) round(($allocated * $appPct) / 100) + $appFlat;
				$gymAmount = (int) round(($allocated * $gymPct) / 100) + $gymFlat;
				$totalAmount = $appAmount + $gymAmount;
			}

			M_ProfitTransaction::create([
				'gym_id'                => $rule->gym_id,
				'membership_payment_id' => $payment->id,
				'profit_gym_id'         => $rule->profit_gym_id,
				'pt_app_amount'         => $appAmount,
				'pt_gym_amount'         => $gymAmount,
				'pt_total_amount'       => $totalAmount,
				'pt_status'             => 'pending',
				'pt_transaction_date'   => Carbon::now(),
				'pt_remarks'            => "Auto-generated from payment #{$payment->id} ({$membership->m_name})",
				'created_by'            => $actorUserId,
				'updated_by'            => null,
			]);

			$created++;
		}

		return $created;
	}
}

if (!function_exists('sendUserNotification')) {
	function sendUserNotification(int $userId, string $title, string $message, string $type = 'system', ?int $actorUserId = null): ?M_Notification
	{
		$allowedTypes = ['system', 'payment', 'membership', 'attendance'];
		if (!in_array($type, $allowedTypes, true)) {
			$type = 'system';
		}

		return M_Notification::create([
			'user_id'    => $userId,
			'nt_title'   => $title,
			'nt_message' => $message,
			'nt_is_read' => false,
			'nt_type'    => $type,
			'created_by' => $actorUserId ?? $userId,
			'updated_by' => null,
		]);
	}
}
