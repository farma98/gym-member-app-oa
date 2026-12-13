<?php

namespace App\Http\Controllers\Api;

use App\Models\M_Plan;
use Illuminate\Http\Request;

class C_Plan
{
	protected $M_Plan;

	public function __construct(Request $request)
	{
		$this->M_Plan = new M_Plan();
	}

	public function getCheapPlan()
	{
		$data = $this->M_Plan->getCheapPlan();

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Trending Gym not found.'
			], 404);
		}

		$formattedData = [
			'id'          => $data->id,
			'name'        => $data->pl_name,
			'price'       => $data->pl_price,
		];

		return response()->json([
			'status'  => true,
			'message' => 'Cheap Plan retrieved successfully.',
			'data'    => $formattedData
		], 200);
	}

	public function getPlan()
	{
		$data = $this->M_Plan->getPlan();

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Plan not found.'
			], 404);
		}

		// Format data sesuai kebutuhan Flutter
		$formattedData = $data->map(function ($plan) {
			return [
				'id' => $plan->id,
				'name' => $plan->pl_name,
				'price' => $plan->pl_price,
				'type' => $plan->pl_type,
				'description' => $plan->pl_description,
				'visit' => $plan->pl_visit,
				'credit_amount' => $plan->pl_credit_amount,
				'duration_month' => $plan->pl_duration_month,
				'valid_day' => $plan->pl_valid_day,
			];
		});

		return response()->json([
			'status'  => true,
			'message' => 'General Gym retrieved successfully.',
			'data'    => $formattedData
		], 200);
	}

	public function getVisitPlan($id)
	{
		$data = $this->M_Plan->getVisitPlan($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Detail Plan not found.'
			], 404);
		}

		// Format data sesuai kebutuhan Flutter
		$formattedData = $data->map(function ($gym) {
			return [
				'id' => $gym->id,
				'name' => $gym->g_name,
				'visits' => $gym->ps_weekly_limit,
				'image_url' => $gym->g_photo,
			];
		});

		return response()->json([
			'status'  => true,
			'message' => 'Detail Visit Plan retrieved successfully.',
			'data'    => $formattedData
		], 200);
	}
}
