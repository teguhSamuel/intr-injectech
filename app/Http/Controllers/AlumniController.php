<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Alumni\StoreAlumniRequest;
use App\Http\Requests\App\Alumni\UpdateAlumniRequest;

// Model
use App\Models\Alumni;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class AlumniController extends Controller
{
    
    private $menuId = 6;

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.alumni.alumni-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Alumni::query();


        if ($request->filled('ptn')) {
            $data->where('ptn_id', $request->ptn);
        }

        if ($request->filled('admission_path')) {
            $data->where('admission_path', $request->admission_path);
        }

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
                              ->orWhereRaw('UPPER(graduation_year) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(admission_path) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(major) LIKE ?', [$keywordLike])
                              ->orWhereHas('ptn', function($q) use ($keywordLike) {
                                  $q->whereRaw('UPPER(name) LIKE ?', [$keywordLike]);
                              });

                        if (str_contains('AKTIF', $keywordUpper)) {
                            $query->orWhere('show_on_landing', 1);
                        }
                        if (str_contains('TIDAK', $keywordUpper) || str_contains('NO', $keywordUpper)) {
                            $query->orWhere('show_on_landing', 0);
                        }
                    });
                }
            })
            ->editColumn('name', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){
                    return '<div class="py-1">
                        <div class="font-bold text-gray-900 text-sm mb-1">' . $row->name . '</div>
                        
                        <div class="flex flex-col gap-1.5 text-xs text-gray-600">
                            <!-- Baris PTN -->
                            <div class="flex items-start gap-1.5">
                                <svg class="w-3.5 h-3.5 mt-0.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/>
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
                                </svg>
                                <span class="font-medium text-gray-700">' . ($row->ptn ? $row->ptn->name : '-') . '</span>
                            </div>

                            <!-- Baris Jurusan / Major -->
                            <div class="flex items-start gap-1.5">
                                <svg class="w-3.5 mt-0.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
                                </svg>
                                <span class="text-gray-600">' . ($row->major ?? '-') . '</span>
                            </div>

                            <!-- Baris Tahun, Jalur, & Status (Disingkat agar sejajar) -->
                            <div class="flex items-center flex-wrap gap-1.5 mt-0.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-lime-50 text-lime-700 border border-lime-200">
                                    ' . ($row->graduation_year ?? '-') . '
                                </span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-gray-100 text-gray-700">
                                    ' . ($row->admission_path ?? '-') . '
                                </span>
                                ' . ($row->show_on_landing == 1 
                                    ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Show</span>' 
                                    : '<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200">Hide</span>'
                                ) . '
                            </div>
                        </div>
                    </div>';
                }else{
                    return $row->name . '<br>' .
                   '<div class="flex flex-col gap-1 mt-1 text-sm text-gray-500">' .
                       '<div class="flex items-center gap-1.5">' .
                           '<svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">' .
                               '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>' .
                               '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>' .
                           '</svg>' .
                           ($row->ptn ? $row->ptn->name : '-') .
                       '</div>' .
                       '<div class="flex items-center gap-1.5">' .
                           '<svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">' .
                               '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>' .
                           '</svg>' .
                           $row->major .
                       '</div>' .
                   '</div>';
                }
            })
            ->editColumn('show_on_landing', function ($row) use ($isMobileBool) {
                if(canAccess($this->menuId,"is_update")){

                    return '<label class="relative inline-flex items-center cursor-pointer ">
                            <input data-token="'. csrf_token() .'" data-id="'.$row->id.'" type="checkbox" 
                            value="' . $row->show_on_landing . '" 
                            data-target="'. ($row->show_on_landing==1 ? "0" : "1") .'" class="sr-only peer datatable-update-status" 
                            ' . ($row->show_on_landing == 1 ? 'checked' : '') . '>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[\'\'] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#83b832]"></div>
                        </label>';
                }

                return '';

            })
            ->addColumn('action', function ($row) use ($isMobileBool) {
                
                if(canAccess($this->menuId,"is_update")){
                    if($row->show_on_landing==1){
                        $btnUpdateStatus = '<a href="javascript:void(0)"
                                    data-target="0" data-token="'. csrf_token() .'" data-id="'.$row->id.'"
                                    class="datatable-update-status flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                        <svg width="18" height="18" class=" text-[#666666]" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>

                                        Sembunyi Alumni
                                    </a>';
                    }else{

                        $btnUpdateStatus = '<a href="javascript:void(0)"
                                    data-target="1" data-token="'. csrf_token() .'" data-id="'.$row->id.'"
                                    class="datatable-update-status flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                        <svg width="18" height="18" class=" text-[#666666]" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M20 6L9 17L4 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                        </svg>
                                        Tampil Alumni
                                    </a>';
                    }
                }
                    
                $btnEdit            = '';
                $btnDelete          = '';

                if(canAccess($this->menuId,"is_update")){

                    if($isMobileBool){
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('alumni.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit Alumni
                            </a>';
                    }else{
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('alumni.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-2 py-2 text-lime-600 rounded-md transition-colors duration-200 hover:bg-lime-600 hover:text-white group">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                            </a>';   
                    }
                }

                if(canAccess($this->menuId,"is_delete")){
                    if($isMobileBool){
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('alumni.delete',$row->id).'"
                        class="datatable-delete border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#E6381A] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Hapus Alumni
                            </a>';
                    }else{
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('alumni.delete',$row->id).'"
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


                if($isMobileBool){
                    $action = '<div class=" relative cursor-pointer ">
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
                                
                                '.$btnUpdateStatus.'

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
                

                return $action;

            })
            ->rawColumns(['action','name','show_on_landing'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.alumni.alumni-create');
    }


    public function store(StoreAlumniRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");

        $exitsName = Alumni::select('id')
                        ->where(DB::raw('UPPER(name)'), strtoupper($request->name))
                        ->first();

        if ($exitsName) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nama Alumni tersebut sudah terdaftar'
            ], 200);
        }

        try {

            Alumni::create([
                'name'              => $request->name,
                'graduation_year'   => $request->graduation_year,
                'admission_path'    => $request->admission_path,
                'ptn_id'            => $request->ptn_id,
                'major'             => $request->major,
                'show_on_landing'   => $request->show_on_landing,
                'created_by'        => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Alumni berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan data alumni.'
            ], 500);

        }

    }  


    public function edit($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.alumni.alumni-edit',[
            'alumni'   => Alumni::find($id)
        ]);

    }


    public function update($id, UpdateAlumniRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $exitsName = Alumni::select('id')
                        ->where(DB::raw('UPPER(name)'), strtoupper($request->name))
                        ->where('id', '<>', $id)
                        ->first();

        if ($exitsName) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nama Alumni tersebut sudah terdaftar'
            ], 200);
        }

        try {
            $alumni = Alumni::findOrFail($id);

            $alumni->update([
                'name'              => $request->name,
                'graduation_year'   => $request->graduation_year,
                'admission_path'    => $request->admission_path,
                'ptn_id'            => $request->ptn_id,
                'major'             => $request->major,
                'show_on_landing'   => $request->show_on_landing,
                'updated_by'        => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Alumni berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data alumni.'
            ], 500);
        }

    }  

    public function destroy($id)
    {

        getAccessMenu($this->menuId,"is_delete");

        DB::beginTransaction();

        try {
            $alumni = Alumni::findOrFail($id);

            $alumni->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data alumni berhasil dihapus.',
                'data'      => $alumni
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Data alumni gagal dihapus.',
            ], 200);
        }
    }

    public function updateStatus($id, Request $request)
    {
        getAccessMenu($this->menuId,"is_update");

        try {

            $alumni = Alumni::find($id);    

            $alumni->update([
                'show_on_landing'   => $request->status,
                'updated_by'        => Session::get('id')
            ]);

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Status alumni berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui status alumni.'
            ], 500);
        }
        

    }


    public function getOptions()
    {
        $ptns = Alumni::select('id as value', 'name as text')->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }

}
