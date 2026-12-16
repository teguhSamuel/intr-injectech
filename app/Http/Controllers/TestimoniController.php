<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Testimoni\StoreTestimoniRequest;
use App\Http\Requests\App\Testimoni\UpdateTestimoniRequest;

// Model
use App\Models\Testimoni;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class TestimoniController extends Controller
{
    
    private $menuId = 9;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.testimoni.testimoni-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Testimoni::with('alumni.ptn');

        return DataTables::of($data)
            ->addIndexColumn()
            ->orderColumn('DT_RowIndex', function ($query, $order) {
                $query->orderBy('id', $order);
            })
            ->filter(function ($instance) {
                if ($keyword = request()->query('search')['value']) {
                    $keywordUpper = strtoupper(trim($keyword));
                    $keywordLike  = "%{$keywordUpper}%";

                    $publishVal = null;
                    if (str_contains('PUBLISHED', $keywordUpper)) {
                        $publishVal = 1;
                    } elseif (str_contains('DRAFT', $keywordUpper)) {
                        $publishVal = 0;
                    }

                    $instance->where(function($query) use ($keywordLike, $publishVal) {
                        $query->whereRaw('UPPER(quote) LIKE ?', [$keywordLike])
                              ->orWhereRaw('CAST(order_view AS CHAR) LIKE ?', [$keywordLike]);

                        if (!is_null($publishVal)) {
                            $query->orWhere('is_publish', $publishVal);
                        }

                        $query->orWhereHas('alumni', function($q) use ($keywordLike) {
                            $q->whereRaw('UPPER(name) LIKE ?', [$keywordLike])
                              
                              ->orWhereHas('ptn', function($subQ) use ($keywordLike) {
                                  $subQ->whereRaw('UPPER(name) LIKE ?', [$keywordLike]);
                              });
                        });
                    });
                }
            })
            ->editColumn('video', function ($row) use ($isMobileBool) {
                $videoUrl = asset(config('constants.TESTIMONI_PATH').$row->video);

                return '<a href="'.$videoUrl.'" target="_blank" rel="noopener noreferrer" class="text-lime-600 text-xs hover:underline">Lihat Video</a>';
                
            })
            ->editColumn('alumni', function ($row) use ($isMobileBool) {

                $alumniName = e($row->alumni?->name ?? '-');
                $ptnName    = e($row->alumni?->ptn?->name ?? '-');
                $quote      = e($row->quote ?? '-');
                $orderView  = e($row->order_view ?? '-');

                if ($isMobileBool) {
                    return '
                    <div class="py-1.5 space-y-1.5 max-w-full">
                        <div>
                            <span class="font-bold text-gray-900 text-xs sm:text-sm leading-tight">' . $alumniName . '</span>
                        </div>

                        <div>
                            <span class="inline-flex items-center gap-1 font-medium text-lime-700 bg-lime-50 px-2 py-0.5 rounded text-[11px] sm:text-xs border border-lime-200/60 shadow-2xs">
                                <svg class="w-2.5 h-2.5 text-lime-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path>
                                </svg>
                                <span class="truncate max-w-[200px] sm:max-w-xs">' . $ptnName . '</span>
                            </span>
                        </div>

                        <div class="text-[11px] sm:text-xs text-gray-600 italic bg-gray-50/80 px-2.5 py-1.5 rounded-md border border-gray-100 leading-relaxed">
                            <span class="text-gray-400 font-serif text-sm">“</span>
                            <span>' . $quote . '</span>
                            <span class="text-gray-400 font-serif text-sm">”</span>
                        </div>

                        <div class="flex items-center gap-x-2 pt-0.5">
                            <span class="px-3 py-1 rounded-lg text-[10px] font-semibold bg-gray-600/10 text-gray-700">
                                Urutan: <strong class="font-bold">' . $orderView . '</strong>
                            </span>

                            ' . (($row->is_publish == 1)
                                ? '<span class="px-4 py-1 rounded-lg text-[11px] font-semibold bg-lime-600/10 text-lime-600">Published</span>'
                                : '<span class="px-4 py-1 rounded-lg text-[11px] font-semibold bg-gray-600/10 text-gray-600">Draft</span>') . '
                        </div>
                    </div>';
                }

                return '
                <div class="py-1">
                    <div class="font-semibold text-gray-900 text-[15px] tracking-wide">' . $alumniName . '</div>
                    <div class="flex items-center gap-2 mt-0.5 text-xs">
                        <div class="inline-flex items-center gap-2 py-1 rounded-md border border-gray-100 text-gray-700 text-sm font-medium">
                            <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path>
                            </svg>
                            <span>' . $ptnName . '</span>
                        </div>
                    </div>
                </div>';
            })
            ->editColumn('title', function ($row) use ($isMobileBool) {
                return $row->quote ?? '-';
            })
            ->editColumn('is_publish', function ($row) use ($isMobileBool) {
                return $row->is_publish == 1 
                ? '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-lime-600/10 text-lime-600">Published</span>' 
                : '<span class="px-4 py-1 rounded-full text-xs font-semibold bg-gray-600/10 text-gray-600">Draft</span>';
            })
            ->addColumn('action', function ($row) use ($isMobileBool) {
                $btnDetail = '<a href="javascript:void(0)"
                    data-video="'.asset(config('constants.TESTIMONI_PATH').$row->video).'"
                    class="datatable-video flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
                            <polygon points="23 7 16 12 23 17 23 7"></polygon>
                            <rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect>
                        </svg>
                        Lihat Video
                    </a>';
                    
                $btnEdit            = '';
                $btnDelete          = '';

                if(canAccess($this->menuId,"is_update")){

                    if($isMobileBool){
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('testimoni.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit Testimoni
                            </a>';
                    }else{
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('testimoni.edit',$row->id).'"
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
                        data-url="'.route('testimoni.delete',$row->id).'"
                        class="datatable-delete border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#E6381A] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Hapus Testimoni
                            </a>';
                    }else{
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('testimoni.delete',$row->id).'"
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
            ->rawColumns(['action','name','video','alumni','is_publish'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.testimoni.testimoni-create');
    }


    public function store(StoreTestimoniRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");


        $exitsOrderView = Testimoni::select('id')
                        ->where(DB::raw('UPPER(order_view)'), strtoupper($request->order_view))
                        ->first();

        if ($exitsOrderView) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Urutan tampil ini sudah digunakan, silakan pilih nomor lain'
            ], 200);
        }

        try {

            $video = null;
            if ($request->video) {
                $videoData = $request->video;
                
                if (preg_match('/^data:video\/(\w+);base64,/', $videoData, $type)) {
                    $videoData = substr($videoData, strpos($videoData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $videoData = base64_decode($videoData);

                    $path = config('constants.TESTIMONI_PATH'); 
                    $fullPath = public_path($path);

                    if (!File::isDirectory($fullPath)) {
                        File::makeDirectory($fullPath, 0755, true, true);
                    }

                    $video = 'video_' . uniqid() . '.' . $extension;
                    
                    File::put($fullPath . $video, $videoData);
                }
            }

            Testimoni::create([
                'alumni_id'             => $request->alumni_id,
                'quote'                 => $request->quote,
                'video'                 => $video,
                'order_view'            => $request->order_view,
                'is_publish'            => $request->is_publish,
                'created_by'            => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Guru berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan data guru.'
            ], 500);

        }

    }  


    public function edit($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.testimoni.testimoni-edit',[
            'testimoni'   => Testimoni::find($id)
        ]);
    }


    public function update($id, UpdateTestimoniRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $exitsOrderView = Testimoni::select('id')
                        ->where(DB::raw('UPPER(order_view)'), strtoupper($request->order_view))
                        ->where('id', '<>', $id)
                        ->first();

        if ($exitsOrderView) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Urutan tampil ini sudah digunakan, silakan pilih nomor lain'
            ], 200);
        }

        try {
            $testimoni = Testimoni::findOrFail($id);
            
            $data = [
                'alumni_id'             => $request->alumni_id,
                'quote'                 => $request->quote,
                'order_view'            => $request->order_view,
                'is_publish'            => $request->is_publish,
                'updated_by'            => Session::get('id')
            ];

            $video = $testimoni->video; 
            $videoState = $request->video_state;
            $path = config('constants.TESTIMONI_PATH'); 
            $fullPath = public_path($path);

            if ($videoState === 'NEW') {
                $videoData = $request->video;
                
                if (preg_match('/^data:video\/(\w+);base64,/', $videoData, $type)) {
                    $videoData = substr($videoData, strpos($videoData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $videoData = base64_decode($videoData);

                    $path = config('constants.TESTIMONI_PATH'); 
                    $fullPath = public_path($path);

                    if (!File::isDirectory($fullPath)) {
                        File::makeDirectory($fullPath, 0755, true, true);
                    }

                    $video = 'video_' . uniqid() . '.' . $extension;
                    
                    File::put($fullPath . $video, $videoData);

                    $data['video'] = $video;
                } else {
                    throw new \Exception("Format video yang baru tidak valid.");
                }

            } elseif ($videoState === 'REMOVE') {

                // $path = config('constants.TESTIMONI_PATH');
                // $fullPath = public_path($path);
                // if ($teacher->photo && File::exists($fullPath . $teacher->photo)) {
                //     File::delete($fullPath . $teacher->photo);
                // }
                throw new \Exception("Video testimoni tidak boleh kosong.");
                // $data['video'] = NULL;
            }

            $testimoni->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Testimoni berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data testimoni.'
            ], 500);
        }

    }  

    public function destroy($id)
    {

        getAccessMenu($this->menuId,"is_delete");

        DB::beginTransaction();

        try {
            $testimoni = Testimoni::findOrFail($id);
            
            $path = config('constants.TESTIMONI_PATH'); 
            $fullPath = public_path($path);

            if ($testimoni->video && File::exists($fullPath . $testimoni->video)) {
                File::delete($fullPath . $testimoni->video);
            }

            $testimoni->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data testimoni berhasil dihapus.',
                'data'      => $testimoni
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Data testimoni gagal dihapus.',
            ], 200);
        }
    }

    public function getOptions()
    {
        $ptns = Testimoni::select('id as value', 'name as text')->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }

}
