<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DataTableOrderingTest extends TestCase
{
	use RefreshDatabase;

	public function test_attandence_datatable_ignores_dt_row_index_ordering_and_searching(): void
	{
		$this->seed(DatabaseSeeder::class);

		$this->postJson('/auth/login', [
			'email'    => 'applicator@example.com',
			'password' => 'password123',
		])->assertOk()->assertJsonPath('status', true);

		$queryParams = [
			'draw'   => 1,
			'start'  => 0,
			'length' => 10,
			'order'  => [
				['column' => 0, 'dir' => 'asc'],
			],
			'columns' => [
				[
					'data'       => 'DT_RowIndex',
					'name'       => 'DT_RowIndex',
					'searchable' => 'true',
					'orderable'  => 'true',
				],
				[
					'data'       => 'name',
					'name'       => 'name',
					'searchable' => 'true',
					'orderable'  => 'true',
				],
			],
			'search' => ['value' => '', 'regex' => 'false'],
		];

		DB::flushQueryLog();
		DB::enableQueryLog();

		$this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
			->getJson('/dashboard/listAttandence?' . http_build_query($queryParams))
			->assertOk()
			->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

		$this->withHeaders(['X-Requested-With' => 'XMLHttpRequest'])
			->getJson('/attandence?' . http_build_query($queryParams))
			->assertOk()
			->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data']);

		$executedSql = array_column(DB::getQueryLog(), 'query');
		$this->assertNotEmpty($executedSql);

		foreach ($executedSql as $sql) {
			$this->assertStringNotContainsString(
				'DT_RowIndex',
				$sql,
				"SQL query unexpectedly referenced virtual column DT_RowIndex: {$sql}"
			);
		}
	}
}
