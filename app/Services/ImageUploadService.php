<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class ImageUploadService
{
	public function uploadSingle($file, ?string $oldPhoto = null, ?string $folder = null, ?string $filename = null, int $maxWidth = 800, int $quality = 75): string
	{
		if ($oldPhoto && Storage::disk('public')->exists($oldPhoto)) {
			Storage::disk('public')->delete($oldPhoto);
		}

		Storage::disk('public')->makeDirectory($folder);

		$manager = new ImageManager(driver: new Driver());
		$image = $manager->read($file->getRealPath())
			->scaleDown(width: $maxWidth)
			->toJpeg($quality);

		$path = $folder . '/' . $filename;
		Storage::disk('public')->put($path, $image);

		return $path;
	}

	public function deleteSingle(?string $path): void
	{
		if ($path && Storage::disk('public')->exists($path)) {
			Storage::disk('public')->delete($path);
		}
	}

	public function uploadMultiple(
		string $modelClass,
		string $foreignKey,
		int $foreignId,
		$files,
		string $photoField,
		string $folderPath,
		int $userId,
		int $maxWidth = 1000,
		int $quality = 80
	): void {
		if (!$files) {
			return;
		}

		$oldPhotos = $modelClass::where($foreignKey, $foreignId)->get();
		foreach ($oldPhotos as $old) {
			$this->deleteSingle($old->{$photoField});
		}

		$modelClass::where($foreignKey, $foreignId)->delete();

		$manager = new ImageManager(driver: new Driver());
		foreach ($files as $index => $file) {
			if (!$file || !$file->isValid()) {
				continue;
			}

			$fileName = 'img_' . time() . "_{$index}.jpg";
			$storagePath = "{$folderPath}/{$fileName}";

			$image = $manager->read($file->getRealPath())
				->scaleDown(width: $maxWidth)
				->toJpeg($quality);

			Storage::disk('public')->put($storagePath, $image);

			$modelClass::create([
				$foreignKey  => $foreignId,
				$photoField  => $storagePath,
				'created_by' => $userId,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);
		}
	}

	public function deleteMultiple(iterable $photos, string $column): void
	{
		foreach ($photos as $photo) {
			$this->deleteSingle($photo->{$column} ?? null);
		}
	}
}
