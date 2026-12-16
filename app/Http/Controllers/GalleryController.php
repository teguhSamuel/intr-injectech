<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Gallery\StoreGalleryRequest;
use App\Http\Requests\App\Gallery\UpdateGalleryRequest;

// Model
use App\Models\Gallery;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class GalleryController extends Controller
{
    
    private $menuId = 10;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.gallery.gallery-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Gallery::query();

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
                        if (str_contains('PUBLISHED', $keywordUpper)) {
                            $publishVal = 1;
                        } elseif (str_contains('DRAFT', $keywordUpper)) {
                            $publishVal = 0;
                        }

                        $query->whereRaw('UPPER(order_view) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(title) LIKE ?', [$keywordLike])
                              ->orWhereRaw('is_publish LIKE ?', [$publishVal])
                              ->orWhereRaw('UPPER(category) LIKE ?', [$keywordLike]);
                        });
                }
            })
            ->editColumn('foto', function ($row) use ($isMobileBool) {
                $fotoUrl = asset(config('constants.GALLERY_PATH').$row->foto);
                $placeholderUrl = 'https://img.icons8.com/?size=100&id=53386&format=png&color=000000';

                return '<a href="'.$fotoUrl.'" target="_blank">
                            <img src="'.$fotoUrl.'" class="w-20 h-20 rounded-xl cursor-pointer object-cover" onerror="this.onerror=null; this.src=\''.$placeholderUrl.'\';" />
                        </a>';
                
            })
            ->editColumn('title', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){
                    return '
                    <div class="py-1.5 space-y-1.5 w-full overflow-hidden">
                        <!-- Nama Alumni -->
                        <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                            <span class="font-bold text-gray-900 text-sm break-words">' . ($row->title ?? '-') . '</span>
                        </div>

                        <div>
                            <span class="inline-flex items-center gap-1 font-medium text-lime-700 bg-lime-50 px-2 py-0.5 rounded text-[11px] sm:text-xs border border-lime-200/60 shadow-2xs">
                                <svg class="w-2.5 h-2.5 text-lime-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path>
                                </svg>
                                <span class="break-words">' . ($row->category ?? '-') . '</span>
                            </span>
                        </div>

                        <!-- Urutan & Status (Berjajar ke samping dengan gap-x) -->
                        <div class="flex items-center gap-x-2 pt-0.5">
                            <span class="px-3 py-1 rounded-lg text-[10px] font-semibold bg-gray-600/10 text-gray-700">
                                Urutan: <strong class="font-bold">' . ($row->order_view ?? '-') . '</strong>
                            </span>

                            ' . (($row->is_publish == 1) 
                                ? '<span class="px-4 py-1 rounded-lg text-[10px] font-semibold bg-lime-600/10 text-lime-600">Published</span>' 
                                : '<span class="px-4 py-1 rounded-lg text-[10px] font-semibold bg-gray-600/10 text-gray-600">Draft</span>') . '
                        </div>
                    </div>';
                }else{
                    return $row->title;
                }
            })
            ->editColumn('category', function ($row) use ($isMobileBool) {
                return ucfirst(strtolower($row->category)) ?? '-';
            })
            ->editColumn('is_publish', function ($row) use ($isMobileBool) {
                return $row->is_publish == 1 
                ? '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-lime-600/10 text-lime-600">Published</span>' 
                : '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-gray-600/10 text-gray-600">Draft</span>';
            })
            ->addColumn('action', function ($row) use ($isMobileBool) {
                $btnDetail = '<a href="javascript:void(0)"
                    data-photo="'.asset(config('constants.GALLERY_PATH').$row->foto).'"
                    class="datatable-photo flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="3" y="3" width="18" height="18" rx="2" ry="2" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            <circle cx="8.5" cy="8.5" r="1.5" fill="#666666"/>
                            <path d="M21 15l-5-5L5 21" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                        Lihat Foto
                    </a>';
                    
                $btnEdit            = '';
                $btnDelete          = '';

                if(canAccess($this->menuId,"is_update")){

                    if($isMobileBool){
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('gallery.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit Galeri
                            </a>';
                    }else{
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('gallery.edit',$row->id).'"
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
                        data-url="'.route('gallery.delete',$row->id).'"
                        class="datatable-delete border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#E6381A] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Hapus Galeri
                            </a>';
                    }else{
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('gallery.delete',$row->id).'"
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
            ->rawColumns(['action','name','foto','title','is_publish'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.gallery.gallery-create');
    }


    public function store(StoreGalleryRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");

        $exitsOrderView = Gallery::select('id')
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

            $foto = null;
            if ($request->foto) {
                $imageData = $request->foto;
                
                if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $imageData = base64_decode($imageData);

                    $path = config('constants.GALLERY_PATH'); 
                    $fullPath = public_path($path);

                    if (!File::isDirectory($fullPath)) {
                        File::makeDirectory($fullPath, 0755, true, true);
                    }

                    $foto = 'gallery_' . uniqid() . '.' . $extension;
                    
                    File::put($fullPath . $foto, $imageData);
                }
            }

            Gallery::create([
                'title'                 => $request->title,
                'category'              => strtoupper($request->category),
                'foto'                  => $foto,
                'order_view'            => $request->order_view,
                'is_publish'            => $request->is_publish,
                'created_by'            => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Galeri berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan data galeri.'
            ], 500);

        }

    }  


    public function edit($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.gallery.gallery-edit',[
            'gallery'   => Gallery::find($id)
        ]);
    }


    public function update($id, UpdateGalleryRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $exitsOrderView = Gallery::select('id')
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
            $gallery = Gallery::findOrFail($id);
            
            $data = [
                'title'                 => $request->title,
                'category'              => strtoupper($request->category),
                'order_view'            => $request->order_view,
                'is_publish'            => $request->is_publish,
                'updated_by'            => Session::get('id')
            ];

            $foto = $gallery->foto; 
            $fotoState = $request->foto_state;
            $path = config('constants.GALLERY_PATH'); 
            $fullPath = public_path($path);

            if ($fotoState === 'NEW') {
                $imageData = $request->foto;
                
                if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $imageData = base64_decode($imageData);

                    if (!File::isDirectory($fullPath)) {
                        File::makeDirectory($fullPath, 0755, true, true);
                    }

                    if ($gallery->foto && File::exists($fullPath . $gallery->foto)) {
                        File::delete($fullPath . $gallery->foto);
                    }

                    $foto = 'gallery_' . uniqid() . '.' . $extension;
                    File::put($fullPath . $foto, $imageData);

                    $data['foto'] = $foto;

                } else {
                    throw new \Exception("Format foto yang baru tidak valid.");
                }

            } elseif ($fotoState === 'REMOVE') {

                // $path = config('constants.TEACHER_PATH');
                // $fullPath = public_path($path);
                // if ($gallery->foto && File::exists($fullPath . $gallery->foto)) {
                //     File::delete($fullPath . $gallery->foto);
                // }

                // $data['foto'] = NULL;

                throw new \Exception("Foto tidak boleh kosong.");
            }

            $gallery->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Galeri berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data galeri.'
            ], 500);
        }

    }  

    public function destroy($id)
    {

        getAccessMenu($this->menuId,"is_delete");

        DB::beginTransaction();

        try {
            $gallery = Gallery::findOrFail($id);
            
            $path = config('constants.GALLERY_PATH'); 
            $fullPath = public_path($path);

            if ($gallery->photo && File::exists($fullPath . $gallery->photo)) {
                File::delete($fullPath . $gallery->photo);
            }

            $gallery->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data galeri berhasil dihapus.',
                'data'      => $gallery
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Data galeri gagal dihapus.',
            ], 200);
        }
    }

    public function getOptions()
    {
        $ptns = Gallery::select('id as value', 'name as text')->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }

}
