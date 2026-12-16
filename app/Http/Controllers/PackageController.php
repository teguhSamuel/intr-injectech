<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Package\StorePackageRequest;
use App\Http\Requests\App\Package\UpdatePackageRequest;

// Model
use App\Models\Package;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class PackageController extends Controller
{
    
    private $menuId = 14;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.package.package-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Package::query();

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

                        $publishVal = null;
                        if (str_contains($keywordUpper, 'TIDAK AKTIF')) {
                            $publishVal = 0;
                        } elseif (str_contains($keywordUpper, 'AKTIF')) {
                            $publishVal = 1;
                        }

                        $query->whereRaw('UPPER(name) LIKE ?', [$keywordLike])
                              ->orWhereRaw('registration_fee LIKE ?', [$keywordLike])
                              ->orWhereRaw('admission_fee LIKE ?', [$keywordLike])
                              ->orWhereRaw('monthly_tuition LIKE ?', [$keywordLike])
                              ->orWhereRaw('uniform_and_book_fee LIKE ?', [$keywordLike])
                              ->orWhereRaw('cash_discount LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(facility_description) LIKE ?', [$keywordLike])
                              ->orWhereRaw('is_active LIKE ?', [$publishVal])
                              ->orWhereRaw('is_populer LIKE ?', [$publishVal]);
                        });
                }
            })
            ->editColumn('name', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){

                    $badgePopuler = ($row->is_populer == 1) 
                        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                <svg class="w-3 h-3 text-amber-500 fill-current" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                Highlight
                           </span>' 
                        : '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-50 text-gray-400 border border-gray-200">
                                <svg class="w-3 h-3 text-gray-300 fill-current" viewBox="0 0 24 24"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
                                Highlight
                           </span>';

                    $badgeActive = ($row->is_active == 1) 
                        ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-lime-50 text-lime-700 border border-lime-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-lime-500"></span> Aktif
                           </span>' 
                        : '<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-semibold bg-gray-50 text-gray-500 border border-gray-200">
                                <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> Nonaktif
                           </span>';

                    return '
                    <div class="py-3 px-1 w-full space-y-2 border-b border-gray-100">
                        <!-- Baris 1: Judul Saja -->
                        <div class="flex items-center justify-between">
                            <h4 class="text-sm font-bold text-gray-900 truncate pr-2">
                                ' . ($row->name ?? '-') . '
                            </h4>
                        </div>

                        <!-- Baris 2: Rincian Biaya (Judul & Nominal Disingkat) -->
                        <div class="text-xs space-y-1 py-1 text-gray-600">
                            <div class="flex justify-between items-center">
                                <span class="text-gray-400">Daftar</span>
                                <span class="font-medium text-gray-800">' . $this->_formatShortRupiah($row->registration_fee) . '</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-400">Pangkal</span>
                                <span class="font-medium text-gray-800">' . $this->_formatShortRupiah($row->admission_fee) . '</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-400">SPP</span>
                                <span class="font-medium text-gray-800">' . $this->_formatShortRupiah($row->monthly_tuition) . '</span>
                            </div>
                            <div class="flex justify-between items-center">
                                <span class="text-gray-400">Seragam</span>
                                <span class="font-medium text-gray-800">' . $this->_formatShortRupiah($row->uniform_and_book_fee) . '</span>
                            </div>
                            <div class="flex justify-between items-center pt-1 border-t border-dashed border-gray-100">
                                <span class="text-lime-700 font-medium">Diskon</span>
                                <span class="font-bold text-lime-600">' . $this->_formatShortRupiah($row->cash_discount) . '</span>
                            </div>
                        </div>

                        <!-- Baris 3: Deskripsi singkat -->
                        <div class="text-[11px] text-gray-500 italic truncate">
                            ' . (!empty($row->facility_description) ? strip_tags($row->facility_description) : 'Tanpa deskripsi fasilitas') . '
                        </div>

                        <!-- Baris 4: Badge Ikon Highlight & Status di Bawah -->
                        <div class="flex items-center gap-1.5 pt-1">
                            ' . $badgePopuler . '
                            ' . $badgeActive . '
                        </div>
                    </div>';

                }else{
                    return $row->name;
                }
            })
            ->editColumn('registration_fee', function ($row) use ($isMobileBool) {

                if(empty($row->registration_fee)){
                    return "Rp. 0";
                }

                return "Rp. ".number_format( intval($row->registration_fee),0,',','.');

            })
            ->editColumn('admission_fee', function ($row) use ($isMobileBool) {

                if(empty($row->admission_fee)){
                    return "Rp. 0";
                }

                return "Rp. ".number_format( intval($row->admission_fee),0,',','.');

            })
            ->editColumn('monthly_tuition', function ($row) use ($isMobileBool) {

                if(empty($row->monthly_tuition)){
                    return "Rp. 0";
                }

                return "Rp. ".number_format( intval($row->monthly_tuition),0,',','.');

            })
            ->editColumn('uniform_and_book_fee', function ($row) use ($isMobileBool) {

                if(empty($row->uniform_and_book_fee)){
                    return "Rp. 0";
                }

                return "Rp. ".number_format( intval($row->uniform_and_book_fee),0,',','.');

            })
            ->editColumn('cash_discount', function ($row) use ($isMobileBool) {

                if(empty($row->cash_discount)){
                    return "Rp. 0";
                }

                return "Rp. ".number_format( intval($row->cash_discount),0,',','.');

            })
            ->editColumn('facility_description', function ($row) use ($isMobileBool) {

                if(empty($row->facility_description)){
                    return "-";
                }

                return $row->facility_description;

            })
            ->editColumn('is_populer', function ($row) use ($isMobileBool) {
                return $row->is_populer == 1 
                ? '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-lime-600/10 text-lime-600">Aktif</span>' 
                : '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-gray-600/10 text-gray-600">Tidak Aktif</span>';
            })
            ->editColumn('is_active', function ($row) use ($isMobileBool) {
                return $row->is_active == 1 
                ? '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-lime-600/10 text-lime-600">Aktif</span>' 
                : '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-gray-600/10 text-gray-600">Tidak Aktif</span>';
            })
            ->addColumn('action', function ($row) use ($isMobileBool) {
                // $btnShowImage = '<a href="javascript:void(0)"
                //     data-photo="'.asset(config('constants.ANNOUNCEMENT_PATH').$row->thumbnail).'"
                //     class="datatable-photo flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                //         <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                //             <rect x="3" y="3" width="18" height="18" rx="2" ry="2" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                //             <circle cx="8.5" cy="8.5" r="1.5" fill="#666666"/>
                //             <path d="M21 15l-5-5L5 21" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                //         </svg>
                //         Lihat Foto
                //     </a>';
   
                $btnEdit            = '';
                $btnDelete          = '';

                if(canAccess($this->menuId,"is_update")){

                    if($isMobileBool){
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('package.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit B.Paket
                            </a>';
                    }else{
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('package.edit',$row->id).'"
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
                        data-url="'.route('package.delete',$row->id).'"
                        class="datatable-delete border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#E6381A] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Hapus B.Paket
                            </a>';
                    }else{
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('package.delete',$row->id).'"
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
            ->rawColumns(['action','name','thumbnail','title','is_publish','sluq','is_active','is_populer'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.package.package-create');
    }


    public function store(StorePackageRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");

        try {

            Package::create([
                'name'                      => $request->name,
                'registration_fee'          => $request->registration_fee ?? 0,
                'admission_fee'             => $request->admission_fee ?? 0,
                'monthly_tuition'           => $request->monthly_tuition ?? 0,
                'uniform_and_book_fee'      => $request->uniform_and_book_fee ?? 0,
                'cash_discount'             => $request->cash_discount ?? 0,
                'facility_description'      => $request->facility_description ?? NULL,
                'is_active'                 => $request->is_active,
                'is_populer'                => $request->is_populer,
                'created_by'                => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Paket biaya berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan data paket biaya.'
            ], 500);

        }

    }  


    public function edit($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.package.package-edit',[
            'package'   => Package::find($id)
        ]);
    }


    public function update($id, UpdatePackageRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");


        try {
            $package = Package::findOrFail($id);
            
            $data = [
                'name'                      => $request->name,
                'registration_fee'          => $request->registration_fee ?? 0,
                'admission_fee'             => $request->admission_fee ?? 0,
                'monthly_tuition'           => $request->monthly_tuition ?? 0,
                'uniform_and_book_fee'      => $request->uniform_and_book_fee ?? 0,
                'cash_discount'             => $request->cash_discount ?? 0,
                'facility_description'      => $request->facility_description ?? NULL,
                'is_active'                 => $request->is_active,
                'is_populer'                => $request->is_populer,
                'updated_by'                => Session::get('id')
            ];

            $package->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Paket biaya berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data paket biaya.'
            ], 500);
        }

    }  


    public function show($id)
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.announcement.announcement-show',[
            'announcement'   => Announcement::find($id)
        ]);
    }

    public function destroy($id)
    {

        getAccessMenu($this->menuId,"is_delete");

        DB::beginTransaction();

        try {
            $package = Package::findOrFail($id);

            $package->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data paket biaya berhasil dihapus.',
                'data'      => $package
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Data paket biaya gagal dihapus.',
            ], 200);
        }
    }

    public function getOptions()
    {
        $ptns = Package::select('id as value', 'name as text')->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }

    private function _formatShortRupiah($angka) {
        if (!$angka || $angka == 0) return 'Rp 0';
        
        if ($angka >= 1000000000) {
            return 'Rp ' . number_format($angka / 1000000000, 1, ',', '.') . ' Miliar';
        } elseif ($angka >= 1000000) {
            return 'Rp ' . number_format($angka / 1000000, 1, ',', '.') . ' jt';
        } elseif ($angka >= 1000) {
            return 'Rp ' . number_format($angka / 1000, 0, ',', '.') . 'rb';
        } else {
            return 'Rp ' . number_format($angka, 0, ',', '.');
        }
    }

}
