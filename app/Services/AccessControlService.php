<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AccessControlService
{
	public function isAdminRole($user = null): bool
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

	/**
	 * Role yang diizinkan masuk Web Admin Panel: Applicator (1), Owner/Mitra (2), dan Staff (3).
	 * Customer (level >= 4) ditolak.
	 */
	public function canAccessWebPanel($user = null): bool
	{
		$user = $user ?? Auth::user() ?? session('user');
		if (!$user) {
			return false;
		}

		if ($this->isAdminRole($user)) {
			return true;
		}

		$roleLevel = DB::table('tbl_roles')->where('id', $user->role_id)->value('r_level');
		return $roleLevel !== null && (int) $roleLevel <= 3;
	}

	/**
	 * Mengembalikan daftar gym_id yang diizinkan untuk user berdasarkan tbl_gym_staffs.
	 * - null: akses global (Superadmin r_level=1, atau Owner pusat tanpa penugasan cabang spesifik).
	 * - int[]: terbatas pada gym yang di-assign aktif (gs_is_active = 1).
	 */
	public function getScopedGymIds($user = null): ?array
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

		$cacheKey = '_scoped_gyms_user_' . (int) ($user->id ?? 0);
		$req = app()->bound('request') ? request() : null;
		if ($req && $req->attributes->has($cacheKey)) {
			return $req->attributes->get($cacheKey);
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
			$result = $assignedGymIds;
		} elseif ($roleLevel !== null && (int) $roleLevel >= 3) {
			$result = [];
		} else {
			$result = null;
		}

		if ($req) {
			$req->attributes->set($cacheKey, $result);
		}

		return $result;
	}

	public function isGymAllowed(int $gymId, $user = null): bool
	{
		$scopedGymIds = $this->getScopedGymIds($user);
		if ($scopedGymIds === null) {
			return true;
		}

		return in_array($gymId, $scopedGymIds, true);
	}

	public function isPlanAllowed(int $planId, $user = null): bool
	{
		$scopedGymIds = $this->getScopedGymIds($user);
		if ($scopedGymIds === null) {
			return true;
		}

		if (empty($scopedGymIds)) {
			return false;
		}

		return DB::table('tbl_plan_gyms')
			->where('plan_id', $planId)
			->whereIn('gym_id', $scopedGymIds)
			->exists();
	}

	public function isAllowed(?string $accessLink = null, ?string $accessData = null): bool
	{
		if (is_null($accessLink) || is_null($accessData)) {
			return false;
		}

		$roleId = Auth::user()->role_id ?? session('user')->role_id ?? null;
		if (is_null($roleId)) {
			return false;
		}

		if ((int) $roleId === 1) {
			return true;
		}

		$allowedColumns = ['a_menu', 'a_read', 'a_create', 'a_update', 'a_delete', 'a_approve'];
		if (!in_array($accessData, $allowedColumns, true)) {
			return false;
		}

		$cacheKey = '_rbac_access_map_role_' . (int) $roleId;
		$req = app()->bound('request') ? request() : null;

		if ($req && $req->attributes->has($cacheKey)) {
			$accessMap = $req->attributes->get($cacheKey);
		} else {
			$rows = DB::table('tbl_accesses')
				->leftJoin('tbl_menus', 'tbl_accesses.menu_id', '=', 'tbl_menus.id')
				->where('tbl_accesses.role_id', $roleId)
				->select(
					'tbl_menus.a_link',
					'tbl_accesses.a_menu',
					'tbl_accesses.a_read',
					'tbl_accesses.a_create',
					'tbl_accesses.a_update',
					'tbl_accesses.a_delete',
					'tbl_accesses.a_approve'
				)
				->get();

			$accessMap = [];
			foreach ($rows as $row) {
				if (!empty($row->a_link)) {
					$accessMap[$row->a_link] = $row;
				}
			}

			if ($req) {
				$req->attributes->set($cacheKey, $accessMap);
			}
		}

		return isset($accessMap[$accessLink]) && (int) ($accessMap[$accessLink]->{$accessData} ?? 0) === 1;
	}

	public function enforce(?string $accessLink = null, ?string $accessData = null): bool
	{
		if (!$this->isAllowed($accessLink, $accessData)) {
			abort(403, 'Access denied, you do not have permission.');
		}

		return true;
	}
}
