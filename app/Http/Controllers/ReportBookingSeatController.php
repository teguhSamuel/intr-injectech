<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Jenssegers\Agent\Agent;

// Model
use App\Models\BookingSeat;
use App\Models\NoteBookingSeat;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class ReportBookingSeatController extends Controller
{
              
    private $menuId = 20;

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.report-booking-seat.report-booking-seat-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);
        $data = BookingSeat::query();
        $summaryQuery = clone $data;

        $totalOmset = (clone $summaryQuery)
        // ->where('status_payment', 'VERIFIED')
        ->get()
        ->sum(function ($row) {

            if ($row->type == "INSTALLMENT") {

                $tenor = $row->tenor ?? 0;
                $admissionFee = $row->admission_fee ?? 0;
                $admissionFee_ = intval($tenor) > 0
                    ? round((intval($admissionFee) - 1000000) / intval($tenor))
                    : 0;
                $monthlyTuition = $row->monthly_tuition ?? 0;
                $totalMonthlyBill = $admissionFee_ + intval($monthlyTuition);
                $registrationFee = $row->registration_fee ?? 0;
                $uniformAndBookFee = $row->uniform_and_book_fee ?? 0;
                $totalFirst = intval($registrationFee) + intval($uniformAndBookFee) + intval($admissionFee_) + intval($monthlyTuition);

            } else {

                $admissionFee = $row->admission_fee ?? 0;
                $admissionFee_ = round(intval($admissionFee) - 1000000);
                $monthlyTuition = $row->monthly_tuition ?? 0;
                $totalMonthlyBill = $admissionFee_ + intval($monthlyTuition);
                $registrationFee = $row->registration_fee ?? 0;
                $uniformAndBookFee = $row->uniform_and_book_fee ?? 0;
                $totalFirst = intval($registrationFee) + intval($uniformAndBookFee) + intval($admissionFee_) + intval($monthlyTuition);

            }

            return intval($uniformAndBookFee);
        });

        $summary = [
            'total_booking' => (clone $summaryQuery)->count(),
            'verified'      => (clone $summaryQuery)->where('status_payment', 'VERIFIED')->count(),
            'pending'       => (clone $summaryQuery)->where('status_payment', 'PENDING')->count(),
            'total_omset'   => $totalOmset,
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

                        $followMap = [
                            'BARU'      => 'NEW',
                            'PROSES WA' => 'PROCCESS_WA',
                            'BATAL'     => 'CANCEL',
                        ];
                        $followVal = $followMap[$keywordUpper] ?? $keywordUpper;

                        $query->whereRaw('UPPER(booking_code) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(name_student) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(parent_student) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(name_package) LIKE ?', [$keywordLike])
                              ->orWhereRaw('whatsapp_student LIKE ?', [$keywordLike])
                              ->orWhereRaw('tenor LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(status_payment) LIKE ?', [$keywordLike])
                              ->orWhereRaw('UPPER(status_follow_up) LIKE ?', ["%{$followVal}%"]);
                    });
                }
            })
            ->editColumn('name', function ($row) use ($isMobileBool) {
                
                if($isMobileBool){

                    $followMap = [
                        'NEW'         => 'BARU',
                        'PROCCESS_WA' => 'PROSES WA',
                        'DEAL'        => 'DEAL',
                        'CANCEL'      => 'BATAL',
                    ];

                    $payLabel    = e($row->status_payment);
                    $followLabel = $followMap[$row->status_follow_up] ?? e($row->status_follow_up);
                    $skema       = empty($row->tenor) ? 'CASH LUNAS' : 'CICILAN';
                    $bookingFee  = 'Rp. ' . formatRupiah($row->uniform_and_book_fee ?? 0);

                    return '
                    <div class="flex flex-col gap-2 py-1 min-w-[220px]">
                        <div class="flex items-start justify-between gap-2">
                            <span class="text-[11px] font-semibold text-gray-500 break-all">' . e($row->booking_code) . '</span>
                            <span class="shrink-0 px-2 py-0.5 rounded-full text-[10px] font-semibold border border-gray-300 text-gray-600">' . $skema . '</span>
                        </div>

                        <div class="flex flex-col">
                            <span class="text-sm font-bold text-gray-800 leading-tight">' . e($row->name_student) . '</span>
                            <span class="text-xs text-gray-500">Wali: ' . e($row->parent_student) . '</span>
                        </div>

                        <div class="flex items-center gap-1.5 text-xs text-gray-600">
                            <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.2l-2.26 1.13a11 11 0 005.52 5.52l1.13-2.26a1 1 0 011.2-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.72 21 3 14.28 3 6V5z"/></svg>
                            <span>' . e($row->whatsapp_student) . '</span>
                        </div>

                        <div class="flex items-center justify-between rounded-md bg-gray-50 border border-gray-200 px-2.5 py-1.5">
                            <span class="text-[11px] text-gray-500">Booking Fee</span>
                            <span class="text-sm font-bold text-gray-800">' . $bookingFee . '</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-600">Bayar: ' . $payLabel . '</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-gray-100 text-gray-600">Follow-up: ' . $followLabel . '</span>
                        </div>
                    </div>';

                }else{
                    return $row->name;
                }
            })
            ->editColumn('booking_code', function ($row) use ($isMobileBool) {
                return $row->booking_code;
            })
            ->editColumn('name_student', function ($row) use ($isMobileBool) {
                return $row->name_student;
            })
            ->editColumn('booking_fee', function ($row) use ($isMobileBool) {
                
                if($row->type=="INSTALLMENT"){

                  $tenor = $row->tenor ?? 0;
                  $admissionFee = $row->admission_fee ?? 0;
                  $admissionFee_ = round((intval($admissionFee) - 1000000) / intval($tenor));
                  $monthlyTuition = $row->monthly_tuition ?? 0;
                  $totalMonthlyBill = $admissionFee_ + intval($monthlyTuition);
                  $registrationFee = $row->registration_fee ?? 0;
                  $uniformAndBookFee = $row->uniform_and_book_fee ?? 0;
                  $totalFirst = intval($registrationFee) + intval($uniformAndBookFee) + intval($admissionFee_) + intval($monthlyTuition);

                  $valCicilan = "Rp. " . formatRupiah($admissionFee_);
                  $valSpp = "Rp. " . formatRupiah($monthlyTuition);
                  $valTotalBulan = "Rp. " . formatRupiah($totalMonthlyBill);
                  $valPembayaranPertama = "Rp. " . formatRupiah($totalFirst);

                }else{

                  $admissionFee = $row->admission_fee ?? 0;
                  $admissionFee_ = round(intval($admissionFee) - 1000000);
                  $monthlyTuition = $row->monthly_tuition ?? 0;
                  $totalMonthlyBill = $admissionFee_ + intval($monthlyTuition);
                  $registrationFee = $row->registration_fee ?? 0;
                  $uniformAndBookFee = $row->uniform_and_book_fee ?? 0;
                  $totalFirst = intval($registrationFee) + intval($uniformAndBookFee) + intval($admissionFee_) + intval($monthlyTuition);

                  $valCicilan = "Rp. " . formatRupiah($admissionFee_);
                  $valSpp = "Rp. " . formatRupiah($monthlyTuition);
                  $valTotalBulan = "Rp. " . formatRupiah($totalMonthlyBill);
                  $valPembayaranPertama = "Rp. " . formatRupiah($totalFirst);

                }

                return 'Rp. '. formatRupiah($uniformAndBookFee);

            })
            ->editColumn('tenor', function ($row) use ($isMobileBool) {
                if(empty($row->tenor)){
                    return 'CASH LUNAS';
                }

                return "CICILAN";
            })
            ->editColumn('status_payment', function ($row) use ($isMobileBool) {

                if($row->status_payment=="PENDING"){
                    return '<span class="">PENDING</span>';
                }else if($row->status_payment=="VERIFIED"){
                    return '<span class="">VERIFIED</span>';
                }else if($row->status_payment=="EXPAIRED"){    
                    return '<span class="">EXPAIRED</span>';
                }

            })
            ->editColumn('status_follow_up', function ($row) use ($isMobileBool) {
                if($row->status_follow_up=="NEW"){
                    return '<span class="">BARU</span>';
                }else if($row->status_follow_up=="PROCCESS_WA"){
                    return '<span class="">PROSES WA</span>';
                }else if($row->status_follow_up=="DEAL"){    
                    return '<span class="">DEAL</span>';
                }else if($row->status_follow_up=="CANCEL"){    
                    return '<span class="">BATAL</span>';
                }
            })
            ->rawColumns(['action','booking_code','name_student','tenor','status_payment','status_follow_up','action','name'])
            ->make(true);
    
    }


}
