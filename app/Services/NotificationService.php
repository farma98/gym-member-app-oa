<?php

namespace App\Services;

use App\Models\M_Notification;

class NotificationService
{
	private const ALLOWED_TYPES = ['system', 'payment', 'membership', 'attendance'];

	public function send(int $userId, string $title, string $message, string $type = 'system', ?int $actorUserId = null): M_Notification
	{
		if (!in_array($type, self::ALLOWED_TYPES, true)) {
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
