<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Jenssegers\Agent\Agent;

// Model
use App\Models\Periode;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class ReportPeriodeController extends Controller
{
              
    private $menuId = 25;

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.report-periode.report-periode-main');

    }

    public function load(Request $request)
    {
        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);
        
        $data = Periode::query();
        $summaryQuery = clone $data;

        $summary = [
            'total_periode' => (clone $summaryQuery)->count(),
        ];

        return DataTables::of($data)
            ->with('summary', $summary)
            ->addIndexColumn()
            ->orderColumn('DT_RowIndex', function ($query, $order) {
                $query->orderBy('id', $order);
            })
            ->filter(function ($instance) {
                if ($keyword = request()->query('search')['value']) {
                    $instance->where(function ($query) use ($keyword) {
                        $keywordUpper = strtoupper(trim($keyword));
                        $keywordLike  = "%{$keywordUpper}%";

                        $activeVal = null;
                        if (str_contains('YA', $keywordUpper) || str_contains('AKTIF', $keywordUpper)) {
                            $activeVal = '1';
                        } elseif (str_contains('TIDAK', $keywordUpper) || str_contains('TIDAK AKTIF', $keywordUpper)) {
                            $activeVal = '0';
                        }

                        $query->whereRaw('UPPER(name) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(academic_year) LIKE ?', [$keywordLike])
                              ->orWhereRaw('start_date LIKE ?', [$keywordLike])
                              ->orWhereRaw('end_date LIKE ?', [$keywordLike])
                              ->orWhereRaw('total_quota LIKE ?', [$keywordLike]);

                        if ($activeVal !== null) {
                            $query->orWhere('is_active', $activeVal);
                        }
                    });
                }
            })
            ->editColumn('name', function ($row) use ($isMobileBool) {
                if($isMobileBool){
                    $activeLabel = ($row->is_active == "1" || $row->is_active == 1) 
                        ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-green-100 text-green-700">✓ Ya</span>' 
                        : '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-100 text-red-700">✕ Tidak</span>';

                    $startDate = formatShortDateIndo($row->start_date);
                    $endDate = formatShortDateIndo($row->end_date);

                    return '
                    <div class="flex flex-col gap-1.5 py-1">
                        <span class="text-sm font-bold text-gray-800 leading-snug">' . e($row->name) . '</span>
                        <div class="text-xs text-gray-500 font-medium">TA: ' . e($row->academic_year) . ' | Kuota: ' . $row->total_quota . '</div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-gray-100 mt-0.5 text-xs text-gray-500">
                            <span>' . $startDate . ' s/d ' . $endDate . '</span>
                            <div class="flex items-center gap-1">
                                <span>Aktif:</span> ' . $activeLabel . '
                            </div>
                        </div>
                    </div>';
                }else{
                    return $row->name;
                }
            })
            ->editColumn('start_date', function ($row) {
                return formatShortDateIndo($row->start_date);
            })
            ->editColumn('end_date', function ($row) {
                return formatShortDateIndo($row->end_date);
            })
            ->editColumn('total_quota', function ($row) {
                return $row->total_quota;
            })
            ->editColumn('is_active', function ($row) {
                if($row->is_active == "1" || $row->is_active == 1){
                    return '✓ Ya';
                }else{
                    return '✕ Tidak';
                }
            })
            ->rawColumns(['name', 'is_active'])
            ->make(true);
    }


}
