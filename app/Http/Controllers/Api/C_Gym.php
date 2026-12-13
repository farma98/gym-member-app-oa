<?php

namespace App\Http\Controllers\Api;

use App\Models\M_Gym;
use Illuminate\Http\Request;

class C_Gym
{
	protected $M_Gym;

	public function __construct(Request $request)
	{
		$this->M_Gym = new M_Gym();
	}

	public function getTrendingGym()
	{
		$data = $this->M_Gym->getTrendingGym();

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Trending Gym not found.'
			], 404);
		}

		// Format data sesuai kebutuhan Flutter
		$formattedData = $data->map(function ($gym) {
			return [
				'id' => $gym->id,
				'name' => $gym->g_name,
				'opening_time' => $gym->g_opening_time,
				'closing_time' => $gym->g_closing_time,
				'image_url' => $gym->g_photo,
				'province' => $gym->province,
				'city' => $gym->city,
				'avg_rating' => round($gym->avg_rating, 1), // 1 desimal: 4.5
				'total_reviews' => (int) $gym->total_reviews,
				'rating_display' => number_format($gym->avg_rating, 1), // "4.5"
				'reviews_display' => $gym->total_reviews . ' ' . ($gym->total_reviews == 1 ? 'review' : 'reviews'),
			];
		});

		return response()->json([
			'status'  => true,
			'message' => 'Trending Gym retrieved successfully.',
			'data'    => $formattedData
		], 200);
	}

	public function getGeneralGym()
	{
		$data = $this->M_Gym->getGeneralGym();

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'General Gym not found.'
			], 404);
		}

		// Format data sesuai kebutuhan Flutter
		$formattedData = $data->map(function ($gym) {
			return [
				'id' => $gym->id,
				'name' => $gym->g_name,
				'opening_time' => $gym->g_opening_time,
				'closing_time' => $gym->g_closing_time,
				'image_url' => $gym->g_photo,
				'province' => $gym->province,
				'city' => $gym->city,
				'avg_rating' => round($gym->avg_rating, 1), // 1 desimal: 4.5
				'total_reviews' => (int) $gym->total_reviews,
				'rating_display' => number_format($gym->avg_rating, 1), // "4.5"
				'reviews_display' => $gym->total_reviews . ' ' . ($gym->total_reviews == 1 ? 'review' : 'reviews'),
			];
		});

		return response()->json([
			'status'  => true,
			'message' => 'General Gym retrieved successfully.',
			'data'    => $formattedData
		], 200);
	}

	public function getShow($id)
	{
		$data = $this->M_Gym->getShow($id);
		$image = $this->M_Gym->getImage($id);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Detail Gym not found.'
			], 404);
		}

		// Format data sesuai kebutuhan Flutter
		$formattedData = [
			'id' => $data->id,
			'name' => $data->g_name,
			'opening_time' => $data->g_opening_time,
			'closing_time' => $data->g_closing_time,
			'image_url' => $data->g_photo,
			'province' => $data->province,
			'city' => $data->city,
			'description' => $data->g_description,
			'phone' => $data->g_phone,
			'email' => $data->g_email,
			'website' => $data->g_website,
			'latitude' => $data->g_latitude,
			'longitude' => $data->g_longitude,
			'image_slide' => $image,
		];

		return response()->json([
			'status'  => true,
			'message' => 'Detail Gym retrieved successfully.',
			'data'    => $formattedData
		], 200);
	}

	public function getExploreGym(Request $request)
	{
		// Get the search name from query parameter
		$searchName = $request->query('name');
		$sortBy = $request->query('sort_by');
		$isOpenNow = $request->query('is_open_now');

		$data = $this->M_Gym->getExploreGym($searchName, $sortBy, $isOpenNow);

		if (!$data) {
			return response()->json([
				'status'  => false,
				'message' => 'Explore Gym not found.'
			], 404);
		}

		// Format data sesuai kebutuhan Flutter
		$formattedData = $data->map(function ($gym) {
			return [
				'id' => $gym->id,
				'name' => $gym->g_name,
				'opening_time' => $gym->g_opening_time,
				'closing_time' => $gym->g_closing_time,
				'image_url' => $gym->g_photo,
				'province' => $gym->province,
				'city' => $gym->city,
				'latitude' => $gym->g_latitude,
				'longitude' => $gym->g_longitude,
				'avg_rating' => round($gym->avg_rating, 1),
				'total_reviews' => (int) $gym->total_reviews,
				'rating_display' => number_format($gym->avg_rating, 1),
				'reviews_display' => $gym->total_reviews . ' ' . ($gym->total_reviews == 1 ? 'review' : 'reviews'),
			];
		});

		return response()->json([
			'status'  => true,
			'message' => 'General Gym retrieved successfully.',
			'data'    => $formattedData
		], 200);
	}
}
