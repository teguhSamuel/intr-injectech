<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Periode\StorePeriodeRequest;
use App\Http\Requests\App\Periode\UpdatePeriodeRequest;

// Model
use App\Models\Periode;
use App\Models\BookingSeat;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class PeriodeController extends Controller
{
    
    private $menuId = 3;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.periode.periode-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Periode::query();

        return DataTables::of($data)
            ->addIndexColumn()
            ->orderColumn('DT_RowIndex', function ($query, $order) {
                $query->orderBy('id', $order);
            })
            ->filter(function ($instance) {
                if ($keyword = request()->query('search')['value']) {
                    $keywordUpper = strtoupper(trim($keyword));
                    $keywordLike  = "%{$keywordUpper}%";

                    $instance->where(function($query) use ($keywordLike, $keywordUpper, $keyword) {
                        $query->whereRaw('UPPER(name) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(academic_year) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(total_quota) LIKE ?', [$keywordLike]);

                        $parsedDate = null;
                        $formats = ['d M Y', 'd M y', 'd/m/Y', 'd/m/y', 'd-m-Y', 'd-m-y', 'Y-m-d', 'Y/m/d'];
                        
                        foreach ($formats as $format) {
                            $dateObj = \DateTime::createFromFormat($format, trim($keyword));
                            if ($dateObj && $dateObj->format($format) === trim($keyword)) {
                                $parsedDate = $dateObj->format('Y-m-d');
                                break;
                            }
                        }

                        if (!$parsedDate) {
                            $timestamp = strtotime($keyword);
                            if ($timestamp !== false) {
                                $parsedDate = date('Y-m-d', $timestamp);
                            }
                        }

                        if ($parsedDate) {
                            $query->orWhereDate('start_date', $parsedDate)
                                  ->orWhereDate('end_date', $parsedDate);
                        } else {
                            $query->orWhereRaw('UPPER(start_date) LIKE ?', [$keywordLike])
                                  ->orWhereRaw('UPPER(end_date) LIKE ?', [$keywordLike]);
                        }

                        if (str_contains('AKTIF', $keywordUpper)) {
                            $query->orWhere('is_active', 1);
                        }
                        if (str_contains('TIDAK', $keywordUpper) || str_contains('NO', $keywordUpper)) {
                            $query->orWhere('is_active', 0);
                        }
                    });
                }
            })
            ->editColumn('applyed', function ($row) {
                return BookingSeat::where('periode_id',$row->id)->where('status_payment',"VERIFIED")->count();
            })
            ->editColumn('is_update', function ($row) {
                return canAccess($this->menuId,"is_update");
            })
            ->editColumn('is_delete', function ($row) {
                return canAccess($this->menuId,"is_delete");
            })
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.periode.periode-create');
    }


    public function store(StorePeriodeRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");


        try {

            if($request->is_active==1){
                Periode::where('is_active', 1)->update(['is_active' => 0]);
            }

            Periode::create([
                'name'                  => $request->name,
                'academic_year'         => $request->academic_year,
                'start_date'            => $request->start_date,
                'end_date'              => $request->end_date,
                'total_quota'           => $request->total_quota,
                'is_active'             => $request->is_active,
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

        return view('app.periode.periode-edit',[
            'periode'   => Periode::find($id)
        ]);
    }


    public function update($id, UpdatePeriodeRequest $request)
    {

        getAccessMenu($this->menuId,"is_update");

        try {
            $periode = Periode::findOrFail($id);
            
            if($request->is_active==1){
                Periode::where('is_active', 1)->where('id','<>',$id)->update(['is_active' => 0]);
            }
            
            $periode->update([
                'name'                  => $request->name,
                'academic_year'         => $request->academic_year,
                'start_date'            => $request->start_date,
                'end_date'              => $request->end_date,
                'total_quota'           => $request->total_quota,
                'is_active'             => $request->is_active,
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
            $periode = Periode::findOrFail($id);

            if($periode->is_active==1){
                return response()->json([
                    'code'      => 200,
                    'success'   => false,
                    'message'   => 'Periode tersebut saat ini sedang aktif dan tidak dapat dihapus.',
                    'data'      => $periode
                ], 200);
            }else{

                $periode->delete();

                DB::commit();

                return response()->json([
                    'code'      => 200,
                    'success'   => true,
                    'message'   => 'Data periode berhasil dihapus.',
                    'data'      => $periode
                ], 200);
            }
        } catch (Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 500,
                'success'   => false,
                'message'   => $e->getMessage() ?? 'Data periode gagal dihapus.',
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

            $periode = Periode::find($id);    
            
            if($request->status==1){
                Periode::where('is_active', 1)->update(['is_active' => 0]);
            }

            $periode->update([
                'is_active'         => $request->status,
                'updated_by'        => Session::get('id')
            ]);

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Status periode berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui status periode.'
            ], 500);
        }
        

    }

}
