<?php

use App\Models\M_AuditLog;
use Illuminate\Http\Request;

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
	function saveLogActivity($user_id, $al_action, $al_description, $al_data)
	{
		$log = new M_AuditLog;
		$log->user_id = $user_id;
		$log->al_action = $al_action;
		$log->al_description = $al_description;
		$log->al_data = $al_data;
		$log->created_by = $user_id;
		$log->created_at = date('Y-m-d H:i:s');
		$log->updated_at = null;
		$log->save();
	}
}
