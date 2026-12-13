<?php

namespace App\Http\Controllers\Web;

use App\Models\M_Access;
use App\Models\M_Role;
use Carbon\Carbon;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Yajra\DataTables\Facades\DataTables;

class C_Role
{
	protected $user;
	protected $M_Role;

	public function __construct(Request $request)
	{
		$this->user = $request->user();
		$this->M_Role = new M_Role();
	}

	/**
	 * Display a listing of the resource.
	 */
	public function index(Request $request)
	{
		checkAccess('md_management_role', 'a_read');

		$user = $this->user;
		$data['level'] = DB::table('tbl_roles')->max('r_level');

		$data['title'] = 'Role Data Management';
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Management', 'link' => ''],
			['name' => 'Role', 'link' => '']
		];

		if ($request->ajax()) {
			$pagination = getDatatablePagination($request);

			if ($pagination instanceof \Illuminate\Http\JsonResponse) {
				return $pagination; // if limit exceeds maxLength
			}

			$start = $pagination['start'];
			$length = $pagination['length'];
			$page = $pagination['page'];

			$data = M_Role::orderBy('created_at', 'desc')->get();
			return DataTables::of($data)
				->addIndexColumn()
				->addColumn('action', function ($row) {
					$actionBtnEdit = '';
					$actionBtnDelete = '';

					if ($row->id != 1) {
						$actionBtnEdit = '<a href="' . route('role.edit', Crypt::encrypt($row->id)) . '" class="btn-edit btn btn-label-warning btn-sm p-2 mx-1" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-pencil-alt"></i></a>';
						$actionBtnDelete = '<a href="javascript:void(0)" class="btn-delete btn btn-label-danger btn-sm p-2" data-id="' . Crypt::encrypt($row->id) . '"><i class="fas fa-trash"></i></a>';
					}

					return $actionBtnEdit . $actionBtnDelete;
				})
				->rawColumns(['action'])
				->make(true);
		}

		return view('pages.home.role.index', compact('user', 'data'));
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
		checkAccess('md_management_role', 'a_create');

		$existingRole = M_Role::where('r_level', $request->r_level)->first();

		if ($existingRole) {
			return response()->json([
				'status' => false,
				'message' => 'Role with this level already exists.',
			]);
		}

		$validator = $this->validationData($request);

		if ($validator->fails()) {
			return response()->json(['status' => false, 'errors' => $validator->errors()]);
		}

		try {
			DB::beginTransaction();

			$data = M_Role::create([
				'r_name'    => $request->r_name,
				'r_level'   => $request->r_level,
				'r_description'   => $request->r_description,
				'created_by' => $request->user()->id,
				'created_at' => Carbon::now(),
				'updated_at' => null,
			]);

			saveLogActivity($request->user()->id, 'Add', 'Role Data', "Add Role:\n" . json_encode($data, JSON_PRETTY_PRINT));

			$accessItems = $this->_getAccessItem();

			$accessItemRole = collect($accessItems)->map(function ($item) use ($data, $request) {
				return [
					'menu_id' 		   => $item->id,
					'role_id'          => $data->id,
					'a_menu'           => $item->a_menu,
					'a_read'           => $item->a_read,
					'a_create'         => $item->a_create,
					'a_update'         => $item->a_update,
					'a_delete'         => $item->a_delete,
					'a_approve'        => $item->a_approve,
					'created_at'       => Carbon::now(),
					'created_by'       => $request->user()->id,
					'updated_at'       => null,
				];
			})->toArray();

			if (!empty($accessItemRole)) {
				DB::table('tbl_accesses')->insert($accessItemRole);
			}

			DB::commit();
			return response()->json([
				'status' => true,
				'message' => "Data has been saved successfully."
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();
			return response()->json([
				'status' => false,
				'message' => 'Failed to add data',
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	/**
	 * Display the specified resource.
	 */
	public function show(M_Role $m_Role)
	{
		//
	}

	/**
	 * Show the form for editing the specified resource.
	 */
	public function edit($id)
	{
		checkAccess('md_management_role', 'a_update');

		$user = $this->user;

		try {
			$data['roleId'] = decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		$data['role'] = DB::table('tbl_roles')->where('id', $data['roleId'])->first();

		if (!$data['role']) {
			abort(404, 'Role not found');
		}

		$data['data'] = M_Access::where('role_id', $data['roleId'])->get();
		$data['title'] = 'Role Data Management - Update Role Access ' . $data['role']->r_name;
		$data['breadcrumb'] = [
			['name' => 'Dashboard', 'link' => route('dashboard')],
			['name' => 'Management', 'link' => ''],
			['name' => 'Role', 'link' => '']
		];

		return view('pages.home.role.edit.index', compact('user', 'data'));
	}


	/**
	 * Update the specified resource in storage.
	 */
	public function update(Request $request, M_Role $m_Role)
	{
		//
	}

	/**
	 * Remove the specified resource from storage.
	 */
	public function destroy(Request $request, $id)
	{
		checkAccess('md_management_role', 'a_delete');

		try {
			$id = Crypt::decrypt($id);
		} catch (DecryptException $e) {
			abort(404);
		}

		if ((int) $id === 1) {
			return response()->json([
				'status' => false,
				'message' => 'Superadmin role cannot be deleted.',
			], 403);
		}

		$data = M_Role::find($id);

		if (!$data) {
			return response()->json([
				'status' => false,
				'message' => 'Forbidden, Data not found!',
			], 200);
		}

		try {
			DB::beginTransaction();

			$check_employee = DB::table('tbl_users')->where('role_id', $id)->count();

			if ($check_employee > 0) {
				return response()->json([
					'status' => false,
					'message' => 'There are user using this role. Please update their role first.',
				]);
			}

			DB::table('tbl_accesses')->where('role_id', $id)->delete();

			// save old data before deleting it
			$oldData = $data->toArray();

			saveLogActivity(
				$request->user()->id,
				'Delete',
				'Role Data',
				"Delete Role:\n" . json_encode($oldData, JSON_PRETTY_PRINT)
			);

			$data->delete();

			DB::commit();

			return response()->json([
				'status' => true,
				'message' => 'Successfully deleted data!',
			], 200);
		} catch (\Exception $e) {
			DB::rollBack();

			return response()->json([
				'status' => false,
				'message' => 'Failed to add data',
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	private function _getAccessItem()
	{
		return DB::table('tbl_menus')
			->select('id', 'a_menu', 'a_create', 'a_read', 'a_update', 'a_delete', 'a_approve')
			->orderBy('a_link', 'asc')
			->get();
	}

	private function renderCheckbox($row, $field)
	{
		$checked = $row->$field == '1' ? 'checked' : '';
		return '<input class="form-check-input chk-access" type="checkbox" data-id="' . $row->id . '" data-target="' . $field . '" value="" ' . $checked . '>';
	}

	public function getListAccess(Request $request, $id)
	{
		checkAccess('md_management_role', 'a_update');

		$pagination = getDatatablePagination($request);
		if ($pagination instanceof \Illuminate\Http\JsonResponse) {
			return $pagination; // if limit exceeds maxLength
		}

		if ($request->ajax()) {
			// Use Query Builder For Server Side Processing
			$query = M_Access::select('tbl_accesses.*', 'tbl_menus.a_name AS menu_name')
				->leftJoin('tbl_menus', 'tbl_menus.id', '=', 'tbl_accesses.menu_id')
				->where('role_id', $id);
			$start = $request->start ?? 0;
			return DataTables::of($query->get())
				->addColumn('DT_RowIndex', function ($row) use (&$start) {
					return ++$start;
				})
				->addColumn('a_menu', fn($row) => $this->renderCheckbox($row, 'a_menu'))
				->addColumn('a_read', fn($row) => $this->renderCheckbox($row, 'a_read'))
				->addColumn('a_create', fn($row) => $this->renderCheckbox($row, 'a_create'))
				->addColumn('a_update', fn($row) => $this->renderCheckbox($row, 'a_update'))
				->addColumn('a_delete', fn($row) => $this->renderCheckbox($row, 'a_delete'))
				->addColumn('a_approve', fn($row) => $this->renderCheckbox($row, 'a_approve'))
				->addColumn('action', function ($row) {
					return '<p class="m-0 text-nowrap">
                        <a href="javascript:void(0)" title="Select all access for this row" class="btn btn-label-primary btn-sm p-2 btn-update-access" data-id="' . $row->id . '" data-target="check_all">
                            <i class="fas fa-check"></i>
                        </a>
                        <a href="javascript:void(0)" title="Deselect all selected access for this row" class="btn btn-label-danger btn-sm p-2 btn-update-access" data-id="' . $row->id . '" data-target="clear_all">
                            <i class="fas fa-times"></i>
                        </a>
                    </p>';
				})
				->rawColumns(['a_menu', 'a_read', 'a_create', 'a_update', 'a_delete', 'a_approve', 'action'])
				->make(true);
		}
	}

	public function storeAccess(Request $request)
	{
		checkAccess('md_management_role', 'a_update');

		$validated = $request->validate([
			'id'           => 'required|integer',
			'data_target'  => 'required|string',
			'access_value' => 'required',
			'role_id'      => 'required|integer',
		]);

		$id = $validated['id'];
		$data_target = $validated['data_target'];
		$access_value = $validated['access_value'];
		$role_id = $validated['role_id'];

		// Allowed Based On Column
		$allowed_columns = ['a_menu', 'a_read', 'a_create', 'a_update', 'a_delete', 'a_approve'];
		if (!in_array($data_target, $allowed_columns)) {
			return response()->json([
				'status' => false,
				'message' => 'Invalid data_target column.',
			]);
		}

		$roleAccess = M_Access::find($id);
		if (!$roleAccess) {
			return response()->json([
				'status' => false,
				'message' => 'Data not found!',
			]);
		}

		$data_access = [$data_target => $access_value];

		$update = M_Access::where('id', $id)
			->where('role_id', $role_id)
			->update($data_access);

		if ($update) {
			return response()->json([
				'status' => true,
				'message' => 'Data has been updated successfully.',
			], 200);
		} else {
			return response()->json([
				'status' => false,
				'message' => 'Failed to update data. Maybe no changes were made or role_id mismatch.',
			]);
		}
	}

	public function storeAccessAll(Request $request)
	{
		checkAccess('md_management_role', 'a_update');

		try {
			$id = $request->id;
			$data_target = $request->data_target;

			if (in_array($data_target, ['check_all', 'checkall', 'all', '1'])) {
				$data_access = [
					'a_menu'    => 1,
					'a_read'    => 1,
					'a_create'  => 1,
					'a_update'  => 1,
					'a_delete'  => 1,
					'a_approve' => 1,
				];
			} elseif (in_array($data_target, ['clear_all', 'clearall', 'none', '0'])) {
				$data_access = [
					'a_menu'    => 0,
					'a_read'    => 0,
					'a_create'  => 0,
					'a_update'  => 0,
					'a_delete'  => 0,
					'a_approve' => 0,
				];
			} else {
				return response()->json([
					'status' => false,
					'message' => "Invalid action: $data_target",
				], 400);
			}

			M_Access::where('id', $id)->update($data_access);

			return response()->json([
				'status' => true,
				'message' => "All permissions updated successfully."
			]);
		} catch (\Throwable $e) {
			return response()->json([
				'status' => false,
				'message' => 'Failed to update data. Maybe no changes were made or role_id mismatch.',
				'error' => safeExceptionMessage($e)
			]);
		}
	}

	public function selectAll(Request $request)
	{
		return response()->json(['results' => $this->M_Role->selectAll($request->term)]);
	}

	private function validationData(Request $request)
	{
		return Validator::make($request->all(), [
			'r_name'  => 'required|unique:tbl_roles,r_name|regex:/^[\w\s.,\-()]+$/u',
			'r_level' => 'required|unique:tbl_roles,r_level',
		], [
			'r_name.required' => 'Role Name Must Be Filled.',
			'r_name.unique'   => 'Role Name Cannot Be The Same.',
			'r_name.regex'    => 'Role Name Contains Invalid Characters.',
			'r_level.required' => 'Role Level Must Be Filled.',
			'r_level.unique'  => 'Role Level Cannot Be The Same.',
		]);
	}
}
