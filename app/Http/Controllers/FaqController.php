<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Faq\StoreFaqRequest;
use App\Http\Requests\App\Faq\UpdateFaqRequest;

// Model
use App\Models\Faq;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class FaqController extends Controller
{
    
    private $menuId = 12;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.faq.faq-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Faq::query();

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
                              ->orWhereRaw('UPPER(question) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(answer) LIKE ?', [$keywordLike])
                              ->orWhereRaw('is_publish LIKE ?', [$publishVal])
                              ->orWhereRaw('UPPER(category) LIKE ?', [$keywordLike]);
                        });
                }
            })
            ->editColumn('question', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){
                    return '
                    <div class=" w-full overflow-hidden py-3">
                        <!-- 1. Pertanyaan -->
                        <div>
                            <h4 class="text-sm font-bold text-[#1A1D1F] break-words leading-snug">
                                ' . ($row->question ?? '-') . '
                            </h4>
                        </div>

                        <!-- Kutipan / Quote Testimoni -->
                        <div class="text-[11px] sm:text-xs text-gray-600 italic bg-gray-50/80 py-1 rounded-md border border-gray-100 leading-relaxed">
                            <span class="text-gray-400 font-serif text-sm">“</span>
                            <span>' . ($row->answer ?? '-') . '</span>
                            <span class="text-gray-400 font-serif text-sm">”</span>
                        </div>

                        <!-- 3. Kategori (IC Kategori) -->
                        <div>
                            <span class="inline-flex items-center gap-1.5 font-semibold text-lime-700 bg-lime-50 px-2.5 py-1 rounded-md text-xs border border-lime-200/60">
                                <svg class="w-3.5 h-3.5 text-lime-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                                </svg>
                                <span class="break-words uppercase tracking-wide text-[10px]">' . ($row->category ?? '-') . '</span>
                            </span>
                        </div>

                        <!-- 4. Badge Urutan & Badge Status (Sejajar) -->
                        <div class="flex items-center gap-x-2 pt-2 border-t border-gray-100">
                            <span class="px-2.5 py-1 rounded-md text-[11px] font-semibold bg-gray-100 text-gray-700 border border-gray-200">
                                Urutan: <strong class="font-bold text-gray-900">' . ($row->order_view ?? '-') . '</strong>
                            </span>

                            ' . (($row->is_publish == 1) 
                                ? '<span class="px-3 py-1 rounded-lg text-[10px] font-bold bg-lime-100 text-lime-700 border border-lime-200">Published</span>' 
                                : '<span class="px-3 py-1 rounded-lg text-[10px] font-bold bg-gray-100 text-gray-600 border border-gray-200">Draft</span>') . '
                        </div>
                    </div>';

                }else{
                    return $row->question;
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
                
                $btnEdit            = '';
                $btnDelete          = '';

                if(canAccess($this->menuId,"is_update")){

                    if($isMobileBool){
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('faq.edit',$row->id).'"
                            class="datatable-edit flex items-center poppins-medium text-sm px-4 py-2 text-[#666666] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M11 4H4C3.46957 4 2.96086 4.21071 2.58579 4.58579C2.21071 4.96086 2 5.46957 2 6V20C2 20.5304 2.21071 21.0391 2.58579 21.4142C2.96086 21.7893 3.46957 22 4 22H18C18.5304 22 19.0391 21.7893 19.4142 21.4142C19.7893 21.0391 20 20.5304 20 20V13" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M18.5 2.5C18.8978 2.10217 19.4374 1.87868 20 1.87868C20.5626 1.87868 21.1022 2.10217 21.5 2.5C21.8978 2.89783 22.1213 3.43739 22.1213 4C22.1213 4.56261 21.8978 5.10217 21.5 5.5L12 15L8 16L9 12L18.5 2.5Z" stroke="#666666" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Edit Faq
                            </a>';
                    }else{
                        $btnEdit = '<a href="javascript:void(0)"
                            data-url="'.route('faq.edit',$row->id).'"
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
                        data-url="'.route('faq.delete',$row->id).'"
                        class="datatable-delete border-t border-gray-300 flex items-center poppins-medium text-sm px-4 py-2 text-[#E6381A] gap-x-2">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M3 6H5H21" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M8 6V4C8 3.46957 8.21071 2.96086 8.58579 2.58579C8.96086 2.21071 9.46957 2 10 2H14C14.5304 2 15.0391 2.21071 15.4142 2.58579C15.7893 2.96086 16 3.46957 16 4V6M19 6V20C19 20.5304 18.7893 21.0391 18.4142 21.4142C18.0391 21.7893 17.5304 22 17 22H7C6.46957 22 5.96086 21.7893 5.58579 21.4142C5.21071 21.0391 5 20.5304 5 20V6H19Z" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M10 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                    <path d="M14 11V17" stroke="#E6381A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                                </svg>
                                Hapus Faq
                            </a>';
                    }else{
                        $btnDelete = '<a href="javascript:void(0)"
                        data-token="'.csrf_token().'"
                        data-url="'.route('faq.delete',$row->id).'"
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
            ->rawColumns(['action','name','foto','title','is_publish','question'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.faq.faq-create');
    }


    public function store(StoreFaqRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");

        $exitsOrderView = Faq::select('id')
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

            Faq::create([
                'question'              => $request->question,
                'answer'                => $request->answer,
                'category'              => strtoupper($request->category),
                'order_view'            => $request->order_view,
                'is_publish'            => $request->is_publish,
                'created_by'            => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Faq berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan data faq.'
            ], 500);

        }
    }  


    public function edit($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.faq.faq-edit',[
            'faq'   => Faq::find($id)
        ]);
    }


    public function update($id, UpdateFaqRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        $exitsOrderView = Faq::select('id')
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
            $faq = Faq::findOrFail($id);
            
            $data = [
                'question'              => $request->question,
                'answer'                => $request->answer,
                'category'              => strtoupper($request->category),
                'order_view'            => $request->order_view,
                'is_publish'            => $request->is_publish,
                'updated_by'            => Session::get('id')
            ];

            $faq->update($data);

            return response()->json([
                'success' => true,
                'message' => 'Faq berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data faq.'
            ], 500);
        }

    }  

    public function destroy($id)
    {

        getAccessMenu($this->menuId,"is_delete");

        DB::beginTransaction();

        try {
            $faq = Faq::findOrFail($id);

            $faq->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data faq berhasil dihapus.',
                'data'      => $faq
            ], 200);
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Data faq gagal dihapus.',
            ], 200);
        }
    }

    public function getOptions()
    {
        $ptns = Faq::select('id as value', 'question as text')->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }

}
