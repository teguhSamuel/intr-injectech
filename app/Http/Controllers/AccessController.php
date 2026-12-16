<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Jenssegers\Agent\Agent;

// Model
use App\Models\Role;
use App\Models\Menu;
use App\Models\AccessMenu;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class AccessController extends Controller
{
              
    private $menuId = 30;

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.access.access-main',[
            'roles' => Role::where('id','<>',1)->get()
        ]);

    }

    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");
        getAccessMenu($this->menuId,"is_create");
        getAccessMenu($this->menuId,"is_delete");
        getAccessMenu($this->menuId,"is_update");

        $isMobile     = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);
        $role         = $request->role;
        $canUpdate    = canAccess($this->menuId,"is_update");

        $permissions = [
            'is_view'    => 'Buka Menu',
            'is_read'    => 'Lihat',
            'is_create'  => 'Buat',
            'is_update'  => 'Ubah',
            'is_delete'  => 'Hapus',
            'is_approve' => 'Setujui',
            'is_export'  => 'Export',
            'is_import'  => 'Import',
            'is_print'   => 'Cetak',
        ];

        $data = DB::table('tbl_menu as m')
            ->leftJoin('tbl_access_menu as a', function ($join) use ($role) {
                $join->on('a.menu_id', '=', 'm.id')
                     ->where('a.role_id', '=', $role)
                     ->whereNull('a.deleted_at');
            })
            ->select(
                'm.id',
                'm.name',
                'm.description',
                DB::raw('COALESCE(a.is_view, 0)    as is_view'),
                DB::raw('COALESCE(a.is_create, 0)  as is_create'),
                DB::raw('COALESCE(a.is_read, 0)    as is_read'),
                DB::raw('COALESCE(a.is_update, 0)  as is_update'),
                DB::raw('COALESCE(a.is_delete, 0)  as is_delete'),
                DB::raw('COALESCE(a.is_approve, 0) as is_approve'),
                DB::raw('COALESCE(a.is_export, 0)  as is_export'),
                DB::raw('COALESCE(a.is_import, 0)  as is_import'),
                DB::raw('COALESCE(a.is_print, 0)   as is_print')
            )
            ->orderBy('m.id');

        $renderCheck = function ($row, $field, $withWrapper = true) use ($canUpdate, $role) {

            // $checked  = ($row->$field == 1 || $row->$field == '1') ? ' checked' : '';
            // $disabled = $canUpdate ? '' : ' disabled';

            $isExits  = AccessMenu::where('menu_id',$row->id)->where('role_id',$role)->where($field,1)->count();
            $checked  = $isExits>0 ? 'checked' : '';
            $cursor   = $canUpdate ? 'cursor-pointer' : 'cursor-not-allowed opacity-60';

            $input = '<div class="inline-flex items-center">
                <label class="flex items-center '.$cursor.' relative">
                    <input type="checkbox" data-menu="'.$row->id.'" data-current-value="'.( $isExits>0 ? 1 : 0 ).'" data-type="'.$field.'" id="'.$field.'" name="'.$field.'"'.$checked.'
                        class="switch-permission peer h-4.5 w-4.5 '.$cursor.' transition-all appearance-none rounded border border-lime-400 checked:bg-[#83b832] checked:border-[#83b832]">
                    <span class="absolute text-white opacity-0 peer-checked:opacity-100 top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 pointer-events-none">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" stroke="currentColor" stroke-width="1">
                            <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"></path>
                        </svg>
                    </span>
                </label>
            </div>';

            if (!$withWrapper) {
                return $input;
            }

            return '<div class="flex justify-center">'.$input.'</div>';
        };

        $renderButtons = function ($row, $isMobileView) use ($canUpdate) {

            if (!$canUpdate) {
                return '';
            }

            if ($isMobileView) {
                return '<div class="relative cursor-pointer">
                    <button class="menu-button p-2 focus:outline-none cursor-pointer">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <circle cx="12" cy="5" r="2" fill="#5F6E7F"/>
                            <circle cx="12" cy="12" r="2" fill="#5F6E7F"/>
                            <circle cx="12" cy="19" r="2" fill="#5F6E7F"/>
                        </svg>
                    </button>

                    <div class="dropdown-menu hidden absolute right-2 mt-[-5px] w-44 bg-white border border-gray-200 rounded-lg shadow-lg z-99999 cursor-pointer">
                        <div class="py-1 text-sm text-gray-700">

                            <a href="javascript:void(0)" data-id="'.$row->id.'"
                                class="access-check-all flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M9 11l3 3L22 4" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Check Semua
                            </a>

                            <a href="javascript:void(0)" data-id="'.$row->id.'"
                                class="access-uncheck-all border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <rect x="3" y="3" width="18" height="18" rx="2" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M9 9l6 6M15 9l-6 6" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Uncheck Semua
                            </a>

                        </div>
                    </div>
                </div>';
            }

            return '<div class="flex gap-x-1 text-nowrap justify-center">
                <button type="button" data-id="'.$row->id.'" title="Centang semua"
                    class="access-check-all cursor-pointer flex items-center px-2 py-2 text-[#8eb73a] rounded-md transition-colors duration-200 hover:bg-[#8eb73a] hover:text-white">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M9 11l3 3L22 4" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M21 12v7a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h11" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
                <button type="button" data-id="'.$row->id.'" title="Hapus semua centang"
                    class="access-uncheck-all cursor-pointer flex items-center px-2 py-2 text-gray-600 rounded-md transition-colors duration-200 hover:bg-gray-600 hover:text-white">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect x="3" y="3" width="18" height="18" rx="2" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M9 9l6 6M15 9l-6 6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </button>
            </div>';
        };

        return DataTables::of($data)
            ->addIndexColumn()
            ->orderColumn('DT_RowIndex', function ($query, $order) {
                $query->orderBy('m.id', $order);
            })
            ->filter(function ($instance) {
                if ($keyword = request()->query('search')['value']) {
                    $instance->where(function ($query) use ($keyword) {
                        $keywordUpper = strtoupper(trim($keyword));
                        $keywordLike  = "%{$keywordUpper}%";

                        $query->whereRaw('UPPER(m.name) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(m.description) LIKE ?', [$keywordLike]);
                    });
                }
            })
            ->editColumn('name', function ($row) use ($isMobileBool, $permissions, $renderCheck) {

                if ($isMobileBool) {

                    $grid = '';
                    foreach ($permissions as $field => $label) {
                        $grid .= '<div class="flex items-center gap-x-2 text-xs text-gray-700">
                            '.$renderCheck($row, $field, false).'
                            <span>'.$label.'</span>
                        </div>';
                    }

                    return '<div class="pb-3">

                        <div class="font-semibold text-gray-800 text-sm leading-snug">' . e($row->name) . '</div>

                        <div class="text-xs text-gray-500 mt-0.5 mb-3">' . e($row->description ?? '-') . '</div>

                        <div class="grid grid-cols-2 gap-x-4 gap-y-2.5">
                            '.$grid.'
                        </div>
                    </div>';
                }

                return '<div class="font-medium text-sm text-gray-800">' . e($row->name) . '</div>
                        <div class="text-xs text-gray-500 mt-0.5">' . e($row->description ?? '-') . '</div>';
            })
            ->editColumn('is_view',    fn ($row) => $renderCheck($row, 'is_view'))
            ->editColumn('is_read',    fn ($row) => $renderCheck($row, 'is_read'))
            ->editColumn('is_create',  fn ($row) => $renderCheck($row, 'is_create'))
            ->editColumn('is_update',  fn ($row) => $renderCheck($row, 'is_update'))
            ->editColumn('is_delete',  fn ($row) => $renderCheck($row, 'is_delete'))
            ->editColumn('is_approve', fn ($row) => $renderCheck($row, 'is_approve'))
            ->editColumn('is_export',  fn ($row) => $renderCheck($row, 'is_export'))
            ->editColumn('is_import',  fn ($row) => $renderCheck($row, 'is_import'))
            ->editColumn('is_print',   fn ($row) => $renderCheck($row, 'is_print'))
            ->addColumn('action', function ($row) use ($isMobileBool, $renderButtons) {

                return $renderButtons($row, $isMobileBool);
            })
            ->rawColumns([
                'name', 'action',
                'is_view', 'is_read', 'is_create', 'is_update', 'is_delete',
                'is_approve', 'is_export', 'is_import', 'is_print',
            ])
            ->make(true);

    }


    public function update($menuId, Request $request)
    {

        getAccessMenu($this->menuId,"is_update");


        $role   = $request->role;
        $type   = $request->type;
        $val    = $request->val;

        try {
            
            $access = AccessMenu::where('role_id',$role)->where('menu_id',$menuId)->first();

            if(empty((array)$access)){
                AccessMenu::create([
                    "role_id"       => $role,
                    "menu_id"       => $menuId,
                    "$type"         => $val,
                    'created_by'    => Session::get('id')
                ]);
            }else{
                $access->update([
                    "$type"         => $val,
                    'updated_by'    => Session::get('id')
                ]);
            }

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Akses berhasil diperbarui.'
            ], 200);

        } catch (\Exception $e) {
            
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Akses gagal diperbarui.'
            ], 200);
        }

    }

    public function checkAll($menuId, Request $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $role   = $request->role;

        try {
            
            $access = AccessMenu::where('role_id',$role)->where('menu_id',$menuId)->first();

            if(empty((array)$access)){
                AccessMenu::create([
                    "role_id"       => $role,
                    "menu_id"       => $menuId,
                    "is_view"       => 1,
                    "is_create"     => 1,
                    "is_read"       => 1,
                    "is_update"     => 1,
                    "is_delete"     => 1,
                    "is_approve"    => 1,
                    "is_export"     => 1,
                    "is_import"     => 1,
                    "is_print"      => 1,
                    'created_by'    => Session::get('id')
                ]);
            }else{
                $access->update([
                    "is_view"       => 1,
                    "is_create"     => 1,
                    "is_read"       => 1,
                    "is_update"     => 1,
                    "is_delete"     => 1,
                    "is_approve"    => 1,
                    "is_export"     => 1,
                    "is_import"     => 1,
                    "is_print"      => 1,
                    'updated_by'    => Session::get('id')
                ]);
            }

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Akses berhasil diperbarui.'
            ], 200);

        } catch (\Exception $e) {
            
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Akses gagal diperbarui.'
            ], 200);
        }
    }

    public function uncheckAll($menuId, Request $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $role   = $request->role;

        try {
            
            $access = AccessMenu::where('role_id',$role)->where('menu_id',$menuId)->first();

            if(empty((array)$access)){
                AccessMenu::create([
                    "role_id"       => $role,
                    "menu_id"       => $menuId,
                    "is_view"       => 0,
                    "is_create"     => 0,
                    "is_read"       => 0,
                    "is_update"     => 0,
                    "is_delete"     => 0,
                    "is_approve"    => 0,
                    "is_export"     => 0,
                    "is_import"     => 0,
                    "is_print"      => 0,
                    'created_by'    => Session::get('id')
                ]);
            }else{
                $access->update([
                    "is_view"       => 0,
                    "is_create"     => 0,
                    "is_read"       => 0,
                    "is_update"     => 0,
                    "is_delete"     => 0,
                    "is_approve"    => 0,
                    "is_export"     => 0,
                    "is_import"     => 0,
                    "is_print"      => 0,
                    'updated_by'    => Session::get('id')
                ]);
            }

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Akses berhasil diperbarui.'
            ], 200);

        } catch (\Exception $e) {
            
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Akses gagal diperbarui.'
            ], 200);
        }
    }


}
