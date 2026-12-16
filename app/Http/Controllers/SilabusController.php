<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\Silabus\StoreSilabusRequest;
use App\Http\Requests\App\Silabus\UpdateSilabusRequest;

// Model
use App\Models\Silabus;
use App\Models\SilabusTreatment;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class SilabusController extends Controller
{
    
    private $menuId = 11;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.silabus.silabus-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = Silabus::with(['treatments','teacher']);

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

                        $isActiveVal = null;
                        if (str_contains('AKTIF', $keywordUpper) && !str_contains('TIDAK AKTIF', $keywordUpper)) {
                            $isActiveVal = 1;
                        } elseif (str_contains('TIDAK AKTIF', $keywordUpper)) {
                            $isActiveVal = 0;
                        }

                        $query->whereRaw('UPPER(tbl_silabus.name) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(tbl_silabus.description) LIKE ?', [$keywordLike]);

                        if (!is_null($isActiveVal)) {
                            $query->orWhere('tbl_silabus.is_active', $isActiveVal);
                        }

                        $query->orWhereHas('treatments', function($q) use ($keywordLike) {
                            $q->whereRaw('UPPER(name) LIKE ?', [$keywordLike]);
                        });

                        $query->orWhereHas('teacher', function($q) use ($keywordLike) {
                            $q->whereRaw('UPPER(name) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(title) LIKE ?', [$keywordLike]);
                        });
                    });
                }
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

        return view('app.silabus.silabus-create');
    }


    public function store(StoreSilabusRequest $request)
    {

        getAccessMenu($this->menuId,"is_create");

        try {

            $result = DB::transaction(function () use ($request) {
            
                $silabus = Silabus::create([
                    'name'         => $request->name,
                    'description'  => $request->description ?? NULL,
                    'teacher_id'   => $request->teacher_id,
                    'is_active'    => $request->is_active,
                    'created_by'   => Session::get('id')
                ]);

                if ($request->has('treatments') && is_array($request->treatments)) {
                    $treatmentData = [];
                    foreach ($request->treatments as $treatmentName) {
                        if (!empty(trim($treatmentName))) {
                            $treatmentData[] = [
                                'silabus_id' => $silabus->id,
                                'name'       => $treatmentName,
                                'created_by' => Session::get('id'),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }

                    if (!empty($treatmentData)) {
                        SilabusTreatment::insert($treatmentData);
                    }
                }

                return $silabus;
            });

            return response()->json([
                'success' => true,
                'message' => 'Silabus berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan data silabus.'
            ], 500);

        }
    }  


    public function edit($id)
    {

        getAccessMenu($this->menuId,"is_update");

        return view('app.silabus.silabus-edit',[
            'silabus'   => Silabus::with(['treatments'])->find($id)
        ]);
    }


    public function update($id, UpdateSilabusRequest $request)
    {
        getAccessMenu($this->menuId, "is_update");

        try {
            DB::transaction(function () use ($id, $request) {
                $silabus = Silabus::findOrFail($id);

                $silabus->update([
                    'name'        => $request->name,
                    'description' => $request->description ?? NULL,
                    'teacher_id'  => $request->teacher_id,
                    'is_active'   => $request->is_active,
                    'updated_by'  => Session::get('id')
                ]);

                $silabus->treatments()->delete();

                if ($request->has('treatments') && is_array($request->treatments)) {
                    $treatmentData = [];
                    foreach ($request->treatments as $treatmentName) {
                        if (!empty(trim($treatmentName))) {
                            $treatmentData[] = [
                                'silabus_id' => $silabus->id,
                                'name'       => $treatmentName,
                                'created_by' => Session::get('id'),
                                'updated_by' => Session::get('id'),
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }

                    if (!empty($treatmentData)) {
                        SilabusTreatment::insert($treatmentData);
                    }
                }
            });

            return response()->json([
                'success' => true,
                'message' => 'Silabus berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui data silabus.'
            ], 500);
        }
    }

    public function destroy($id)
    {
        getAccessMenu($this->menuId, "is_delete");

        DB::beginTransaction();

        try {
            $silabus = Silabus::findOrFail($id);
            
            $silabus->treatments()->delete();

            $silabus->delete();

            DB::commit();

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Data silabus berhasil dihapus.',
                'data'      => $silabus
            ], 200);

        } catch (\Throwable $e) {
            DB::rollBack();

            return response()->json([
                'code'      => 500,
                'success'   => false,
                'message'   => 'Data silabus gagal dihapus'
            ], 500);
        }
    }

    public function getOptions()
    {
        $ptns = Silabus::select('id as value', 'name as text')->orderBy('name', 'asc')->get();
        
        return response()->json($ptns);
    }

}
