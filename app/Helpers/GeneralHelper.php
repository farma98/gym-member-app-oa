<?php

use App\Models\M_AuditLog;
use App\Models\M_Membership;
use App\Models\M_MembershipPayment;
use App\Models\M_Notification;
use App\Services\AccessControlService;
use App\Services\ImageUploadService;
use App\Services\NotificationService;
use App\Services\ProfitSharingService;

if (!function_exists('safeExceptionMessage')) {
	function safeExceptionMessage(\Throwable $e): ?string
	{
		return app()->environment('local') ? $e->getMessage() : null;
	}
}

if (!function_exists('formatRupiah')) {
	function formatRupiah($angka, $prefix = true): string
	{
		if (!is_numeric($angka)) {
			return $prefix ? 'Rp 0' : '0';
		}

		$hasil = number_format((float) $angka, 0, ',', '.');
		return $prefix ? 'Rp ' . $hasil : $hasil;
	}
}

if (!function_exists('saveLogActivity')) {
	function saveLogActivity($userId, $alAction, $alDescription, $alData): void
	{
		$log = new M_AuditLog();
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

/*
|--------------------------------------------------------------------------
| Thin Backward-Compatible Facade Wrappers -> App\Services\*
|--------------------------------------------------------------------------
*/

if (!function_exists('checkAccess')) {
	function checkAccess($accessLink = null, $accessData = null): bool
	{
		return app(AccessControlService::class)->enforce($accessLink, $accessData);
	}
}

if (!function_exists('isAdminRole')) {
	function isAdminRole($user = null): bool
	{
		return app(AccessControlService::class)->isAdminRole($user);
	}
}

if (!function_exists('canAccessWebPanel')) {
	function canAccessWebPanel($user = null): bool
	{
		return app(AccessControlService::class)->canAccessWebPanel($user);
	}
}

if (!function_exists('getUserScopedGymIds')) {
	function getUserScopedGymIds($user = null): ?array
	{
		return app(AccessControlService::class)->getScopedGymIds($user);
	}
}

if (!function_exists('isGymAllowedForUser')) {
	function isGymAllowedForUser(int $gymId, $user = null): bool
	{
		return app(AccessControlService::class)->isGymAllowed($gymId, $user);
	}
}

if (!function_exists('isPlanAllowedForUser')) {
	function isPlanAllowedForUser(int $planId, $user = null): bool
	{
		return app(AccessControlService::class)->isPlanAllowed($planId, $user);
	}
}

if (!function_exists('isAllowedAccess')) {
	function isAllowedAccess($accessLink = null, $accessData = null): bool
	{
		return app(AccessControlService::class)->isAllowed($accessLink, $accessData);
	}
}

if (!function_exists('uploadSinglePhoto')) {
	function uploadSinglePhoto($file, $oldPhoto = null, $folder = null, $filename = null): string
	{
		return app(ImageUploadService::class)->uploadSingle($file, $oldPhoto, $folder, $filename);
	}
}

if (!function_exists('deleteSinglePhoto')) {
	function deleteSinglePhoto($path): void
	{
		app(ImageUploadService::class)->deleteSingle($path);
	}
}

if (!function_exists('uploadMultipleImages')) {
	function uploadMultipleImages($modelClass, $foreignKey, $foreignId, $files, $photoField, $folderPath, $userId): void
	{
		app(ImageUploadService::class)->uploadMultiple(
			$modelClass,
			$foreignKey,
			(int) $foreignId,
			$files,
			$photoField,
			$folderPath,
			(int) $userId
		);
	}
}

if (!function_exists('deleteMultiplePhotos')) {
	function deleteMultiplePhotos($photos, $column = null): void
	{
		app(ImageUploadService::class)->deleteMultiple($photos, (string) $column);
	}
}

if (!function_exists('recordProfitTransactionsForPayment')) {
	function recordProfitTransactionsForPayment(M_MembershipPayment $payment, M_Membership $membership, int $actorUserId): int
	{
		return app(ProfitSharingService::class)->recordForPayment($payment, $membership, $actorUserId);
	}
}

if (!function_exists('sendUserNotification')) {
	function sendUserNotification(int $userId, string $title, string $message, string $type = 'system', ?int $actorUserId = null): ?M_Notification
	{
		return app(NotificationService::class)->send($userId, $title, $message, $type, $actorUserId);
	}
}
