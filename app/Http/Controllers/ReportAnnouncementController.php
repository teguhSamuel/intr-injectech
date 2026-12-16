<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Jenssegers\Agent\Agent;

// Model
use App\Models\Announcement;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class ReportAnnouncementController extends Controller
{
              
    private $menuId = 24;

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.report-announcement.report-announcement-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);
        $data = Announcement::query();
        $summaryQuery = clone $data;

        $summary = [
            'total_announcement' => (clone $summaryQuery)->count(),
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

                        $publishVal = null;
                        if (str_contains('YA', $keywordUpper) || str_contains('PUBLISH', $keywordUpper)) {
                            $publishVal = '1';
                        } elseif (str_contains('TIDAK', $keywordUpper) || str_contains('DRAFT', $keywordUpper)) {
                            $publishVal = '0';
                        }

                        $query->whereRaw('UPPER(title) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(sluq) LIKE ?', [$keywordLike])
                              ->orWhereRaw('date_publish LIKE ?', [$keywordLike]);

                        if ($publishVal !== null) {
                            $query->orWhere('is_publish', $publishVal);
                        }
                    });
                }
            })
            ->editColumn('title', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){

                    $publishLabel = ($row->is_publish == "1" || $row->is_publish == 1) 
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-green-100 text-green-700">✓ Ya</span>' 
                    : '<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-red-100 text-red-700">✕ Tidak</span>';

                    $tglPublish = formatShortDateIndo($row->date_publish);

                    return '
                    <div class="flex flex-col gap-1.5 py-1">
                        <span class="text-sm font-bold text-gray-800 leading-snug">' . e($row->title) . '</span>
                        
                        <div class="flex items-center gap-2 text-xs text-gray-500">
                            <span class="bg-gray-100 px-1.5 py-0.5 rounded text-[11px] font-mono text-gray-600">' . e($row->sluq) . '</span>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1 border-t border-gray-100 mt-0.5 text-xs text-gray-500">
                            <span>Tgl: <strong class="text-gray-700">' . $tglPublish . '</strong></span>
                            <div class="flex items-center gap-1">
                                <span>Publish:</span> ' . $publishLabel . '
                            </div>
                        </div>
                    </div>';

                }else{
                    return $row->title;
                }
            })
            ->editColumn('date_publish', function ($row) use ($isMobileBool) {
                return formatShortDateIndo($row->date_publish);
            })
            ->editColumn('is_publish', function ($row) use ($isMobileBool) {

                if($row->is_publish=="1"||$row->is_publish==1){
                    return '✓ Ya';
                }else{
                    return '✕ Tidak';
                }

            })
            ->rawColumns(['action','booking_code','name_student','tenor','status_payment','status_follow_up','action','name','title'])
            ->make(true);
    
    }


}
