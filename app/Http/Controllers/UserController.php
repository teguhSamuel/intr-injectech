<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Hash;

// Request
use App\Http\Requests\App\User\StoreUserRequest;
use App\Http\Requests\App\User\UpdateUserRequest;
use App\Http\Requests\App\User\UpdatePasswordUserRequest;

// Model
use App\Models\User;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class UserController extends Controller
{
    
    private $menuId = 28;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.user.user-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = User::with('role');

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
                          ->orWhereRaw('UPPER(phone_number) LIKE ?', [$keywordLike])
                          ->orWhereRaw('UPPER(status) LIKE ?', [$keywordLike])
                          ->orWhereRaw('UPPER(address) LIKE ?', [$keywordLike]);
                    });
                }
            })
            ->editColumn('name', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){
                    $isActive = strtolower($row->status ?? '') === 'active';
                    $statusBadge = $isActive
                        ? '<span class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-lime-100 text-lime-700">Active</span>'
                        : '<span class="shrink-0 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-600">Inactive</span>';

                    return '<div class="pb-3">

                        <!-- Baris 1: Nama + Status -->
                        <div class="flex items-start justify-between gap-x-2 mb-2">
                            <div class="font-semibold text-gray-800 text-sm leading-snug">' . e($row->name) . '</div>
                            ' . $statusBadge . '
                        </div>

                        <div class="space-y-1.5 text-[#3D4348]">

                            <!-- Role -->
                            <div class="flex items-center gap-x-2">
                                <span class="text-lime-600">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                    </svg>
                                </span>
                                <span class="text-xs text-gray-700 font-medium">' . e($row->role->name ?? '-') . '</span>
                            </div>

                            <!-- No. Telp -->
                            <div class="flex items-center gap-x-2">
                                <span class="text-lime-600">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>
                                    </svg>
                                </span>
                                <span class="text-xs text-gray-700 font-medium">' . e($row->phone_number ?? '-') . '</span>
                            </div>

                            <!-- Alamat -->
                            <div class="flex items-start gap-x-2">
                                <span class="text-lime-600 mt-0.5">
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                                    </svg>
                                </span>
                                <span class="text-xs text-gray-700 font-medium break-words">' . e($row->address ?? '-') . '</span>
                            </div>

                        </div>
                    </div>';
                }else{
                    return $row->name;
                }
            })
            ->editColumn('status', function ($row) use ($isMobileBool) {
                return $row->status == "ACTIVE" 
                ? '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-lime-600/10 text-lime-600">Active</span>' 
                : '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-gray-600/10 text-gray-600">Inactive</span>';
            })
            ->editColumn('role', function ($row) use ($isMobileBool) {
                return $row->role ? $row->role->name : "-";
            })
            ->editColumn('address', function ($row) use ($isMobileBool) {
                return $row->address ?? '-';
            })
            ->addColumn('action', function ($row) use ($isMobileBool) {
                
                $btnChangePassword  = '';
                $btnEdit            = '';
                $btnDelete          = '';

                if(canAccess($this->menuId,"is_update")&&$row->id!=1){

                    if($isMobileBool){
                        $btnChangePassword = '<a href="javascript:void(0)"
                            data-url="'.route('user.change-password',$row->id).'"
                            class="datatable-change-password flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M7 11V7C7 5.67392 7.52678 4.40215 8.46447 3.46447C9.40215 2.52678 10.6739 2 12 2C13.3261 2 14.5979 2.52678 15.5355 3.46447C16.4732 4.40215 17 5.67392 17 7V11" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Ubah Password
                            </a>';
                    }else{
                        $btnChangePassword = '<a href="javascript:void(0)"
                            data-url="'.route('user.change-password',$row->id).'"
                            title="Ubah Password"
                            class="datatable-change-password flex items-center poppins-medium text-sm px-2 py-2 text-gray-600 rounded-md transition-colors duration-200 hover:bg-gray-600 hover:text-white group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M7 11V7C7 5.67392 7.52678 4.40215 8.46447 3.46447C9.40215 2.52678 10.6739 2 12 2C13.3261 2 14.5979 2.52678 15.5355 3.46447C16.4732 4.40215 17 5.67392 17 7V11" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>';
                    }
                }

                if(canAccess($this->menuId,"is_update")&&$row->id!=1){

                    if($isMobileBool){
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('user.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit Pengguna
                            </a>';
                    }else{
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('user.edit',$row->id).'"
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
                        data-url="'.route('user.delete',$row->id).'"
                        class="datatable-delete border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#E6381A] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Hapus Pengguna
                            </a>';
                    }else{
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('user.delete',$row->id).'"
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

                                    '.$btnChangePassword.'

                                    '.$btnEdit.'

                                    '.$btnDelete.'

                                </div>
                            </div>
                        </div>';
                    }else{
                        $action = '
                                <div class="flex gap-x-1 text-nowrap justify-center">
                                    
                                    '.$btnChangePassword.'

                                    '.$btnEdit.'

                                    '.$btnDelete.'


                                </div>';
                    }                    

                }else{
                    $action = '';
                }


                return $action;

            })
            ->rawColumns(['action','name','status'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.user.user-create');
    }


    public function store(StoreUserRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");

        $exitsPhone = User::select('id')
                        ->where(DB::raw('UPPER(phone_number)'), strtoupper($request->phone_number))
                        ->first();

        if ($exitsPhone) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nomor telepon sudah terdaftar. silahkan gunakan nomor telepon yang lain.'
            ], 200);
        }

        try {

            User::create([
                'name'              => $request->name,
                'role_id'           => $request->role_id,
                'phone_number'      => formatPhoneNomorTo628($request->phone_number),
                'address'           => $request->address ?? NULL,
                'password'          => Hash::make($request->password),
                'status'            => $request->status,
                'created_by'        => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Pengguna berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan data pengguna.'
            ], 500);

        }

    }  


    public function edit($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.user.user-edit',[
            'user'   => User::find($id)
        ]);
    }

    public function changePassword($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.user.user-change-password',[
            'user'   => User::find($id)
        ]);
    }


    public function update($id, UpdateUserRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $exitsPhone = User::select('id')
                        ->where(DB::raw('UPPER(phone_number)'), strtoupper($request->phone_number))
                        ->where('id', '<>', $id)
                        ->first();

        if ($exitsPhone) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nomor telepon sudah terdaftar. silahkan gunakan nomor telepon yang lain.'
            ], 200);
        }

        try {
            $user = User::findOrFail($id);

            $user->update([
                'name'              => $request->name,
                'role_id'           => $request->role_id,
                'phone_number'      => formatPhoneNomorTo628($request->phone_number),
                'address'           => $request->address ?? NULL,
                'status'            => $request->status,
                'updated_by'        => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data user.'
            ], 500);
        }

    }  

    public function updatePassword($id, UpdatePasswordUserRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        try {
            $user = User::findOrFail($id);

            $user->update([
                'password'          => Hash::make($request->password),
                'updated_by'        => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'User berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data user.'
            ], 500);
        }
    }

    public function destroy($id)
    {

        getAccessMenu($this->menuId,"is_delete");

        DB::beginTransaction();

        try {
            $user = User::findOrFail($id);
            
            $user->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data pengguna berhasil dihapus.',
                'data'      => $user
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Data pengguna gagal dihapus.',
            ], 200);
        }
    }

    public function getOptions()
    {
        $ptns = User::select('id as value', 'name as text')->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }

}
