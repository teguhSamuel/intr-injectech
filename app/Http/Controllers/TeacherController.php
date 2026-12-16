<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Teacher\StoreTeacherRequest;
use App\Http\Requests\App\Teacher\UpdateTeacherRequest;

// Model
use App\Models\Teacher;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class TeacherController extends Controller
{
    
    private $menuId = 7;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.teacher.teacher-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Teacher::query();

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
                          ->orWhereRaw('UPPER(title) LIKE ?', [$keywordLike])
                          ->orWhereRaw('UPPER(subject) LIKE ?', [$keywordLike])
                          ->orWhereRaw('UPPER(education_history) LIKE ?', [$keywordLike])
                          ->orWhereRaw('UPPER(certification) LIKE ?', [$keywordLike]);
                    });
                }
            })
            ->editColumn('photo', function ($row) use ($isMobileBool) {
                $photoUrl = asset(config('constants.TEACHER_PATH').$row->photo);
                $placeholderUrl = 'https://img.icons8.com/?size=100&id=53386&format=png&color=000000';

                return '<a href="'.$photoUrl.'" target="_blank">
                            <img src="'.$photoUrl.'" class="w-20 h-20 rounded-xl cursor-pointer object-cover" onerror="this.onerror=null; this.src=\''.$placeholderUrl.'\';" />
                        </a>';
                
            })
            ->editColumn('name', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){
                    return '
                    <div class="py-1.5 space-y-1 w-full overflow-hidden">
                        <!-- Nama & Gelar (Otomatis turun jika tidak muat) -->
                        <div class="flex flex-wrap items-baseline gap-x-1.5 gap-y-0.5">
                            <span class="font-bold text-gray-900 text-sm break-words">' . $row->name . '</span>
                            <span class="text-xs font-medium text-gray-500">(' . ($row->title ?? '-') . ')</span>
                        </div>

                        <!-- Mata Pelajaran & Riwayat Pendidikan -->
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-gray-600">
                            <span class="inline-flex items-center font-semibold text-lime-700 bg-lime-50 px-1.5 py-0.5 rounded">' . ($row->subject ?? '-') . '</span>
                            <span class="text-gray-300">•</span>
                            <span class="text-gray-600 break-words">' . ($row->education_history ?? '-') . '</span>
                        </div>

                        <!-- Sertifikat / Prestasi (Tanpa truncate agar bisa wrap ke bawah) -->
                        <div class="text-xs text-gray-500 italic pt-0.5 leading-relaxed">
                            <span class="text-gray-400 font-normal">Sertifikat:</span> 
                            <span class="text-gray-600 break-words">' . ($row->certification ?? '-') . '</span>
                        </div>
                    </div>';
                }else{
                    return '
                    <div class="py-1">
                        <div class="font-semibold text-gray-900 text-sm tracking-wide">' . $row->name . '</div>
                        <div class="flex items-center gap-2 mt-0.5 text-xs">
                            <span class="inline-flex items-center font-medium text-lime-700 bg-lime-50 px-1.5 py-0.5 rounded">' . $row->subject . '</span>
                            <span class="text-gray-300">|</span>
                            <span class="text-gray-500 font-normal">' . $row->education_history . '</span>
                        </div>
                    </div>';
                }
            })
            ->editColumn('title', function ($row) use ($isMobileBool) {
                return $row->title ?? '-';
            })
            ->editColumn('certification', function ($row) use ($isMobileBool) {
                return $row->certification ?? '-';
            })
            ->addColumn('action', function ($row) use ($isMobileBool) {
                $btnDetail = '<a href="javascript:void(0)"
                    data-photo="'.asset(config('constants.TEACHER_PATH').$row->photo).'"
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
                            data-url="'.route('teacher.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit Guru
                            </a>';
                    }else{
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('teacher.edit',$row->id).'"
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
                        data-url="'.route('teacher.delete',$row->id).'"
                        class="datatable-delete border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#E6381A] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Hapus Guru
                            </a>';
                    }else{
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('teacher.delete',$row->id).'"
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
            ->rawColumns(['action','name','photo'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.teacher.teacher-create');
    }


    public function store(StoreTeacherRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");

        $exitsName = Teacher::select('id')
                        ->where(DB::raw('UPPER(name)'), strtoupper($request->name))
                        ->first();

        if ($exitsName) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nama guru tersebut sudah terdaftar'
            ], 200);
        }

        try {

            $photo = null;
            if ($request->photo) {
                $imageData = $request->photo;
                
                if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $imageData = base64_decode($imageData);

                    $path = config('constants.TEACHER_PATH'); 
                    $fullPath = public_path($path);

                    if (!File::isDirectory($fullPath)) {
                        File::makeDirectory($fullPath, 0755, true, true);
                    }

                    $photo = 'teacher_' . uniqid() . '.' . $extension;
                    
                    File::put($fullPath . $photo, $imageData);
                }
            }

            Teacher::create([
                'name'                  => $request->name,
                'title'                 => $request->title ?? NULL,
                'subject'               => $request->subject,
                'education_history'     => $request->education_history,
                'certification'         => $request->certification ?? NULL,
                'photo'                 => $photo ?? NULL,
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

        return view('app.teacher.teacher-edit',[
            'teacher'   => Teacher::find($id)
        ]);
    }


    public function update($id, UpdateTeacherRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $exitsName = Teacher::select('id')
                        ->where(DB::raw('UPPER(name)'), strtoupper($request->name))
                        ->where('id', '<>', $id)
                        ->first();

        if ($exitsName) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Nama Guru tersebut sudah terdaftar'
            ], 200);
        }

        try {
            $teacher = Teacher::findOrFail($id);
            
            $data = [
                'name'                  => $request->name,
                'title'                 => $request->title ?? NULL,
                'subject'               => $request->subject,
                'education_history'     => $request->education_history,
                'certification'         => $request->certification ?? NULL,
                'updated_by'            => Session::get('id')
            ];

            $photo = $teacher->photo; 
            $logoState = $request->photo_state;
            $path = config('constants.TEACHER_PATH'); 
            $fullPath = public_path($path);

            if ($logoState === 'NEW') {
                $imageData = $request->photo;
                
                if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $imageData = base64_decode($imageData);

                    if (!File::isDirectory($fullPath)) {
                        File::makeDirectory($fullPath, 0755, true, true);
                    }

                    if ($teacher->photo && File::exists($fullPath . $teacher->photo)) {
                        File::delete($fullPath . $teacher->photo);
                    }

                    $photo = 'ptn_' . uniqid() . '.' . $extension;
                    File::put($fullPath . $photo, $imageData);

                    $data['photo'] = $photo;

                } else {
                    throw new \Exception("Format foto guru yang baru tidak valid.");
                }

            } elseif ($logoState === 'REMOVE') {

                $path = config('constants.TEACHER_PATH');
                $fullPath = public_path($path);
                if ($teacher->photo && File::exists($fullPath . $teacher->photo)) {
                    File::delete($fullPath . $teacher->photo);
                }

                $data['photo'] = NULL;
            }

            $teacher->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Guru berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data guru.'
            ], 500);
        }

    }  

    public function destroy($id)
    {

        getAccessMenu($this->menuId,"is_delete");

        DB::beginTransaction();

        try {
            $ptn = Teacher::findOrFail($id);
            
            $path = config('constants.TEACHER_PATH'); 
            $fullPath = public_path($path);

            if ($ptn->photo && File::exists($fullPath . $ptn->photo)) {
                File::delete($fullPath . $ptn->photo);
            }

            $ptn->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data Guru berhasil dihapus.',
                'data'      => $ptn
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Data Guru gagal dihapus.',
            ], 200);
        }
    }

    public function getOptions()
    {
        $ptns = Teacher::select('id as value', 'name as text')->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }

}
