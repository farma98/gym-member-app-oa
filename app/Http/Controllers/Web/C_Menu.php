<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Menu;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_Menu
{
	public function __construct(Request $request)
	{
		$this->user = $request->user();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		$user = $this->user;

		$data['title'] = 'Menu Data Setting';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Setting', 'link' => ''],
			['name' => 'Menu', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = M_Menu::orderBy('created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('a_menu', function ($row) {
					if ($row->a_menu == '1') {
						return '<label class="badge bg-success"><i class="fas fa-check"></i></label>';
					} else {
						return '<label class="badge bg-danger"><i class="fas fa-close"></i></label>';
					}
				})
				->addColumn('a_read', function ($row) {
					if ($row->a_read == '1') {
						return '<label class="badge bg-success"><i class="fas fa-check"></i></label>';
					} else {
						return '<label class="badge bg-danger"><i class="fas fa-close"></i></label>';
					}
				})
				->addColumn('a_create', function ($row) {
					if ($row->a_create == '1') {
						return '<label class="badge bg-success"><i class="fas fa-check"></i></label>';
					} else {
						return '<label class="badge bg-danger"><i class="fas fa-close"></i></label>';
					}
				})
				->addColumn('a_update', function ($row) {
					if ($row->a_update == '1') {
						return '<label class="badge bg-success"><i class="fas fa-check"></i></label>';
					} else {
						return '<label class="badge bg-danger"><i class="fas fa-close"></i></label>';
					}
				})
				->addColumn('a_delete', function ($row) {
					if ($row->a_delete == '1') {
						return '<label class="badge bg-success"><i class="fas fa-check"></i></label>';
					} else {
						return '<label class="badge bg-danger"><i class="fas fa-close"></i></label>';
					}
				})
				->addColumn('a_approve', function ($row) {
					if ($row->a_approve == '1') {
						return '<label class="badge bg-success"><i class="fas fa-check"></i></label>';
					} else {
						return '<label class="badge bg-danger"><i class="fas fa-close"></i></label>';
					}
				})
				->addColumn('action', function ($row) {
					$actionBtnEdit = '<a href="javascript:void(0)" class="btn-edit btn btn-label-warning btn-sm p-2 mx-1" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-pencil-alt"></i></a>';
					$actionBtnDelete = '<a href="javascript:void(0)" class="btn-delete btn btn-label-danger btn-sm p-2" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-trash"></i></a>';

					return $actionBtnEdit . $actionBtnDelete;
				})
				->rawColumns(['a_menu', 'a_read', 'a_create', 'a_update', 'a_delete', 'a_approve', 'action'])
				->make(true);
		}

		return view('pages.home.menu.index', compact('user', 'data'));
	}

	/**
	 * Show the form for creating a new resource.
	 */
	public function create()
	{
		//
	}

	/**
	 * Store a newly created resource in storage.
	 */
	public function store(Request $request)
	{
		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'a_name' => 'required|unique:tbl_menus,a_name|regex:/^[\w\s.,\-()]+$/u',
				'a_link' => 'required|unique:tbl_menus,a_link|regex:/^[A-Za-z0-9\/._-]+$/u',
			], [
				'a_name.required' => 'Access Menu Name Must Be Filled.',
				'a_name.unique' => 'Access Menu Name Cannot Be The Same.',
				'a_name.regex' => 'Access Menu Name Contains Invalid Characters.',
				'a_link.required' => 'Access Menu Link Must Be Filled.',
				'a_link.unique' => 'Access Menu Link Cannot Be the Same.',
				'a_link.regex' => 'Access Menu Link Contains Invalid Characters.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data = M_Menu::create([
				'a_name' => $request->a_name,
				'a_link' => $request->a_link,
				'a_menu' => $request->boolean('a_menu'),
				'a_read' => $request->boolean('a_read'),
				'a_create' => $request->boolean('a_create'),
				'a_update' => $request->boolean('a_update'),
				'a_delete' => $request->boolean('a_delete'),
				'a_approve' => $request->boolean('a_approve'),
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			$savedAccessData = $data;

			$roles = DB::table('tbl_roles')->where('id', '!=', 1)->get();

			$roleInsert = [];

			foreach ($roles as $role) {
				$roleInsert[] = [
					'role_id' => $role->id,
					'menu_id' => $savedAccessData->id,
					'a_menu' => $savedAccessData->a_menu,
					'a_create' => $savedAccessData->a_create,
					'a_read' => $savedAccessData->a_read,
					'a_update' => $savedAccessData->a_update,
					'a_delete' => $savedAccessData->a_delete,
					'a_approve' => $savedAccessData->a_approve,
					'created_by' => $request->user()->id,
					'created_at' => Carbon::now(),
					'updated_at' => null,
				];
			}

			DB::table('tbl_accesses')->insert($roleInsert);

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => "Data has been saved successfully."
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => 'Failed To Add Data',
				'error' => $e->getMessage()
			]);
		}
	}

	/**
	 * Display the specified resource.
	 */
	public function show(M_Menu $m_Menu)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit($idEncrypted)
	{
		try {
			$id = Crypt::decrypt($idEncrypted);
		} catch (DecryptException $e) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid or corrupted ID.'
			]);
		}

		$data = M_Menu::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found.'
			]);
		}

		return response()->json([
			'status' => true,
			'message' => 'Data retrieved successfully.',
			'data' => $data,
			'id' => $idEncrypted
		]);
	}

	/**
	 * Update the specified resource in storage.
	 */
	public function update(Request $request, $id)
	{
		$data = M_Menu::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();

			$validator = Validator::make($request->all(), [
				'a_name' => 'required|regex:/^[\w\s.,\-()]+$/u|unique:tbl_menus,a_name,' . $data->id,
				'a_link' => 'required|regex:/^[A-Za-z0-9\/._-]+$/u|unique:tbl_menus,a_link,' . $data->id,
			], [
				'a_name.required' => 'Access Menu Name Must Be Filled.',
				'a_name.unique' => 'Access Menu Name Cannot Be The Same.',
				'a_name.regex' => 'Access Menu Name Contains Invalid Characters.',
				'a_link.required' => 'Access Menu Link Must Be Filled.',
				'a_link.unique' => 'Access Menu Link Cannot Be The Same.',
				'a_link.regex' => 'Access Menu Link Contains Invalid Characters.',
			]);

			if ($validator->fails()) {
				return response()->json([
					'status' => false,
					'errors' => $validator->errors()
				]);
			}

			$data->update([
				'a_name'       => $request->a_name,
				'a_link'       => $request->a_link,
				'a_menu'     => $request->boolean('a_menu'),
				'a_read'     => $request->boolean('a_read'),
				'a_create'   => $request->boolean('a_create'),
				'a_update'   => $request->boolean('a_update'),
				'a_delete'   => $request->boolean('a_delete'),
				'a_approve'  => $request->boolean('a_approve'),
				'updated_by' => $request->user()->id,
				'updated_at' => Carbon::now(),
			]);

			$roles = DB::table('tbl_roles')->where('id', '!=', 1)->pluck('id');

			if ($roles->isNotEmpty()) {
				DB::table('tbl_access')
					->where('menu_id', $data->id)
					->whereIn('role_id', $roles)
					->update([
						'a_read'    => $data->a_read,
						'a_create'  => $data->a_create,
						'a_update'  => $data->a_update,
						'a_delete'  => $data->a_delete,
						'a_approve' => $data->a_approve,
						'updated_at' => Carbon::now(),
						'updated_by' => $request->user()->id,
					]);
			}

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => "Data has been updated successfully."
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => "Failed to update data",
				'error' => $e->getMessage()
			]);
		}
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy($id)
	{
		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data = M_Menu::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			]);
		}

		try {
			DB::beginTransaction();
			DB::table('tbl_accesses')->where('menu_id', $id)->delete();

			$data->delete();

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => 'Successfully deleted data!'
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => 'Failed to delete data!',
				'error' => $e->getMessage()
			]);
		}
	}
}
