<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Role\StoreRoleRequest;
use App\Http\Requests\App\Role\UpdateRoleRequest;

// Model
use App\Models\Role;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class RoleController extends Controller
{
    
    private $menuId = 29;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.role.role-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Role::query();

        return DataTables::of($data)
            ->addIndexColumn()
            ->orderColumn('DT_RowIndex', function ($query, $order) {
                $query->orderBy('id', $order);
            })
            ->filter(function ($instance) {
                if ($keyword = request()->query('search')['value']) {
                    $instance->where(function($query) use ($keyword) {
                    $keywordUpper = strtoupper(trim($keyword));
                    $keywordLike  = "%{$keywordUpper}%";

                    $query->whereRaw('UPPER(name) LIKE ?', [$keywordLike])
                          ->orWhereRaw('UPPER(description) LIKE ?', [$keywordLike]);
                    });
                }
            })
            ->editColumn('name', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){
                    return '<div class="pb-3">
                        <div class="font-semibold text-gray-800 text-sm mb-1.5">' . $row->name . '</div>
                        <div class="font-semibold text-gray-600 text-xs mb-1.5">' . ($row->address ?? "-") . '</div>
                        
                    </div>';
                }else{
                    return $row->name;
                }
            })
            ->editColumn('description', function ($row) use ($isMobileBool) {
                return $row->description ?? '-';
            })
            ->addColumn('action', function ($row) use ($isMobileBool) {
                
                $btnEdit            = '';
                $btnDelete          = '';

                if(canAccess($this->menuId,"is_update")&&$row->id!=1){

                    if($isMobileBool){
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('role.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit Role
                            </a>';
                    }else{
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('role.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-2 py-2 text-lime-600 rounded-md transition-colors duration-200 hover:bg-lime-600 hover:text-white group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>';   
                    }
                }

                if(canAccess($this->menuId,"is_delete")&&$row->id!=1){
                    if($isMobileBool){
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('role.delete',$row->id).'"
                        class="datatable-delete border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#E6381A] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Hapus Role
                            </a>';
                    }else{
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('role.delete',$row->id).'"
                        class="datatable-delete flex items-center poppins-medium text-sm px-2 py-2 text-[#E6381A] rounded-md transition-colors duration-200 hover:bg-[#E6381A] hover:text-white group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>';
                    }
                    
                }

                if($row->id!=1){
                    if($isMobileBool){
                        $action = '<div class=" relative cursor-pointer">
                            <button class="menu-button p-2 focus:outline-none cursor-pointer">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <circle cx="12" cy="5" r="2" fill="#5F6E7F"/>
                                    <circle cx="12" cy="12" r="2" fill="#5F6E7F"/>
                                    <circle cx="12" cy="19" r="2" fill="#5F6E7F"/>
                                </svg>
                            </button>

                            <!-- Menu Dropdown -->
                            <div class="dropdown-menu hidden absolute right-2 mt-[-5px] w-44 bg-white border border-gray-200 rounded-lg shadow-lg z-99999 cursor-pointer">
                                <div class="py-1 text-sm text-gray-700">

                                    '.$btnEdit.'

                                    '.$btnDelete.'

                                </div>
                            </div>
                        </div>';
                    }else{
                        $action = '
                                <div class="flex gap-x-1 text-nowrap justify-center">
                                    
                                    '.$btnEdit.'

                                    '.$btnDelete.'


                                </div>';
                    }
                }else{
                    $action = '';
                }

                return $action;

            })
            ->rawColumns(['action','name'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.role.role-create');
    }


    public function store(StoreRoleRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");

        $exitsName = Role::select('id')
                        ->where(DB::raw('UPPER(name)'), strtoupper($request->name))
                        ->first();

        if ($exitsName) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nama role tersebut sudah terdaftar. silahkan gunakan nama role yang lain.'
            ], 200);
        }

        try {


            Role::create([
                'name'              => $request->name,
                'description'       => $request->description ?? NULL,
                'created_by'        => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Role berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan data role.'
            ], 500);

        }

    }  


    public function edit($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.role.role-edit',[
            'role'   => Role::find($id)
        ]);
    }


    public function update($id, UpdateRoleRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $exitsName = Role::select('id')
                        ->where(DB::raw('UPPER(name)'), strtoupper($request->name))
                        ->where('id', '<>', $id)
                        ->first();

        if ($exitsName) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nama role tersebut sudah terdaftar. silahkan gunakan nama role yang lain.'
            ], 200);
        }

        try {
            $role = Role::findOrFail($id);

            $role->update([
                'name'          => $request->name,
                'description'   => $request->description ?? NULL,
                'updated_by'    => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Role berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data role.'
            ], 500);
        }

    }  

    public function destroy($id)
    {

        getAccessMenu($this->menuId,"is_delete");

        DB::beginTransaction();

        try {
            $role = Role::findOrFail($id);
            
            $role->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data role berhasil dihapus.',
                'data'      => $role
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Data role gagal dihapus.',
            ], 200);
        }
    }

    public function getOptions()
    {
        $ptns = Role::select('id as value', 'name as text')->where('id','<>',1)->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }

}
