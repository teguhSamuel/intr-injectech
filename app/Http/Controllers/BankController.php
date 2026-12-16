<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Bank\StoreBankRequest;
use App\Http\Requests\App\Bank\UpdateBankRequest;

// Model
use App\Models\Bank;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class BankController extends Controller
{
    
    private $menuId = 4;

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.bank.bank-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Bank::query();

        return DataTables::of($data)
            ->addIndexColumn()
            ->orderColumn('DT_RowIndex', function ($query, $order) {
                $query->orderBy('id', $order);
            })
            ->filter(function ($instance) {
                if ($keyword = request()->query('search')['value']) {
                    $keywordUpper = strtoupper(trim($keyword));
                    $keywordLike  = "%{$keywordUpper}%";

                    $instance->where(function($query) use ($keywordLike, $keywordUpper) {
                        $query->whereRaw('UPPER(name) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(no_rek) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(author) LIKE ?', [$keywordLike]);

                        if (str_contains('AKTIF', $keywordUpper)) {
                            $query->orWhere('show_on_landing_page', 1);
                        }
                        if (str_contains('TIDAK', $keywordUpper) || str_contains('NO', $keywordUpper)) {
                            $query->orWhere('show_on_landing_page', 0);
                        }
                    });
                }
            })
            ->editColumn('logo', function ($row) use ($isMobileBool) {
                $logoUrl = asset(config('constants.BANK_PATH').$row->logo);
                $placeholderUrl = 'https://img.icons8.com/?size=100&id=53386&format=png&color=000000';

                return '<a class="flex justify-center" href="'.$logoUrl.'" target="_blank">
                            <img src="'.$logoUrl.'" class="w-14 h-14 rounded-lg cursor-pointer object-cover" onerror="this.onerror=null; this.src=\''.$placeholderUrl.'\';" />
                        </a>';
                
            })
            ->editColumn('no_rek', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){
                    
                    return '<div class="py-1">
                        <div class="font-bold text-gray-900 text-sm mb-1">' . $row->name . '</div>
                        
                        <div class="flex flex-col gap-1.5 text-xs text-gray-600">
                            <!-- Baris No. Rekening dengan Ikon Kartu -->
                            <div class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"/>
                                </svg>
                                <span class="font-medium text-gray-700">' . ($row->no_rek ?? '-') . '</span>
                            </div>

                            <!-- Baris Atas Nama (Author) dengan Ikon User -->
                            <div class="flex items-center gap-1.5">
                                <svg class="w-3.5 h-3.5 text-gray-400 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span class="text-gray-600">' . ($row->author ?? '-') . '</span>
                            </div>

                            <!-- Baris Badge Urutan & Status Tampilkan -->
                            <div class="flex items-center flex-wrap gap-1.5 mt-0.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-blue-50 text-blue-700 border border-blue-200">
                                    Urutan: ' . ($row->order_view ?? '-') . '
                                </span>
                                
                                ' . ($row->show_on_landing_page == 1 
                                    ? '<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">Show</span>' 
                                    : '<span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-medium bg-rose-50 text-rose-700 border border-rose-200">Hide</span>'
                                ) . '
                            </div>
                        </div>
                    </div>';

                }else{
                    return $row->no_rek.'<br><span class="text-gray-600 text-sm">'.$row->author.'</span>';
                }
            })
            ->editColumn('show_on_landing_page', function ($row) use ($isMobileBool) {
                if(canAccess($this->menuId,"is_update")){
                    return '<label class="relative inline-flex items-center cursor-pointer ">
                            <input data-token="'. csrf_token() .'" data-id="'.$row->id.'" type="checkbox" 
                            value="' . $row->show_on_landing_page . '" 
                            data-target="'. ($row->show_on_landing_page==1 ? "0" : "1") .'" class="sr-only peer datatable-update-status" 
                            ' . ($row->show_on_landing_page == 1 ? 'checked' : '') . '>
                            <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[\'\'] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#83b832]"></div>
                        </label>';
                }

                return '';

            })
            ->addColumn('action', function ($row) use ($isMobileBool) {

                if($row->show_on_landing_page==1){
                    $btnUpdateStatus = '<a href="javascript:void(0)"
                                data-target="0" data-token="'. csrf_token() .'" data-id="'.$row->id.'"
                                class="datatable-update-status flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                    <svg width="18" height="18" class=" text-[#666666]" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M18 6L6 18M6 6l12 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>

                                    Sembunyi Bank
                                </a>';
                }else{

                    $btnUpdateStatus = '<a href="javascript:void(0)"
                                data-target="1" data-token="'. csrf_token() .'" data-id="'.$row->id.'"
                                class="datatable-update-status flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                    <svg width="18" height="18" class=" text-[#666666]" viewBox="0 0 22 22" fill="none" xmlns="http://www.w3.org/2000/svg">
                                        <path d="M20 6L9 17L4 12" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                    Tampil Bank
                                </a>';
                }

                $btnDetail = '<a href="javascript:void(0)"
                    data-logo="'.asset(config('constants.BANK_PATH').$row->logo).'"
                    class="datatable-logo flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="8.5" cy="8.5" r="1.5" fill="#666666"/>
                            <path d="M21 15l-5-5L5 21" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        Lihat Logo
                    </a>';
                    
                $btnEdit            = '';
                $btnDelete          = '';

                if(canAccess($this->menuId,"is_update")){

                    if($isMobileBool){
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('bank.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit Bank
                            </a>';
                    }else{
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('bank.edit',$row->id).'"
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
                        data-url="'.route('bank.delete',$row->id).'"
                        class="datatable-delete border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#E6381A] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Hapus Bank
                            </a>';
                    }else{
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('bank.delete',$row->id).'"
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
                                
                                '.$btnUpdateStatus.'

                                '.$btnDetail.'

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
            ->rawColumns(['action','name','logo','show_on_landing_page','no_rek'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.bank.bank-create');
    }


    public function store(StoreBankRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");

        $exitsName = Bank::select('id')
                        ->where(DB::raw('UPPER(name)'), strtoupper($request->name))
                        ->first();

        if ($exitsName) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nama Bank tersebut sudah terdaftar'
            ], 200);
        }

        $exitsOrderView = Bank::select('id')
                        ->where(DB::raw('UPPER(order_view)'), strtoupper($request->order_view))
                        ->first();

        if ($exitsOrderView) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Urutan tampilan ini sudah digunakan, silakan pilih nomor lain'
            ], 200);
        }


        try {

            $logo = null;
            if ($request->logo) {
                $imageData = $request->logo;
                
                if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $imageData = base64_decode($imageData);

                    $path = config('constants.BANK_PATH'); 
                    $fullPath = public_path($path);

                    if (!File::isDirectory($fullPath)) {
                        File::makeDirectory($fullPath, 0755, true, true);
                    }

                    $logo = 'bank_' . uniqid() . '.' . $extension;
                    
                    File::put($fullPath . $logo, $imageData);
                }
            }

            Bank::create([
                'name'                  => $request->name,
                'no_rek'                => $request->no_rek,
                'author'                => $request->author,
                'logo'                  => $logo,
                'order_view'            => $request->order_view,
                'show_on_landing_page'  => $request->show_on_landing_page,
                'created_by'            => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Bank berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan data bank.'
            ], 500);

        }

    }  


    public function edit($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.bank.bank-edit',[
            'bank'   => Bank::find($id)
        ]);
    }


    public function update($id, UpdateBankRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $exitsName = Bank::select('id')
                        ->where(DB::raw('UPPER(name)'), strtoupper($request->name))
                        ->where('id', '<>', $id)
                        ->first();

        if ($exitsName) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nama Bank tersebut sudah terdaftar'
            ], 200);
        }

        $exitsOrderView = Bank::select('id')
                        ->where(DB::raw('UPPER(order_view)'), strtoupper($request->order_view))
                        ->where('id', '<>', $id)
                        ->first();

        if ($exitsOrderView) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Urutan tampilan ini sudah digunakan, silakan pilih nomor lain'
            ], 200);
        }

        try {
            $bank = Bank::findOrFail($id);
            
            $logo = $bank->logo; 
            $logoState = $request->logo_state;
            $path = config('constants.BANK_PATH'); 
            $fullPath = public_path($path);

            if ($logoState === 'NEW') {
                $imageData = $request->logo;
                
                if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $imageData = base64_decode($imageData);

                    if (!File::isDirectory($fullPath)) {
                        File::makeDirectory($fullPath, 0755, true, true);
                    }

                    if ($bank->logo && File::exists($fullPath . $bank->logo)) {
                        File::delete($fullPath . $bank->logo);
                    }

                    $logo = 'bank_' . uniqid() . '.' . $extension;
                    File::put($fullPath . $logo, $imageData);
                } else {
                    throw new \Exception("Format logo Bank yang baru tidak valid.");
                }

            } elseif ($logoState === 'REMOVE') {
                $path = config('constants.BANK_PATH');
                $fullPath = public_path($path);
                if ($bank->photo && File::exists($fullPath . $bank->photo)) {
                    File::delete($fullPath . $bank->photo);
                }

                $logo = NULL; 
            }
            
            $bank->update([
                'name'                  => $request->name,
                'no_rek'                => $request->no_rek,
                'author'                => $request->author,
                'logo'                  => $logo,
                'order_view'            => $request->order_view,
                'show_on_landing_page'  => $request->show_on_landing_page,
                'updated_by'            => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Bank berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data bank.'
            ], 500);
        }

    }  

    public function destroy($id)
    {

        getAccessMenu($this->menuId,"is_delete");

        DB::beginTransaction();

        try {
            $bank = Bank::findOrFail($id);
            
            $path = config('constants.BANK_PATH'); 
            $fullPath = public_path($path);

            if ($bank->logo && File::exists($fullPath . $bank->logo)) {
                File::delete($fullPath . $bank->logo);
            }

            $bank->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data Bank berhasil dihapus.',
                'data'      => $bank
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Data Bank gagal dihapus.',
            ], 200);
        }
    }

    public function getOptions()
    {
        $ptns = Bank::select('id as value', 'name as text')->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }


    public function updateStatus($id, Request $request)
    {
        
        getAccessMenu($this->menuId,"is_update");

        try {

            $bank = Bank::find($id);    

            $bank->update([
                'show_on_landing_page'      => $request->status,
                'updated_by'                => Session::get('id')
            ]);

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Status bank berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui status bank.'
            ], 500);
        }
        

    }

}
