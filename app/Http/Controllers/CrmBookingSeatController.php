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
use App\Models\BookingSeat;
use App\Models\NoteBookingSeat;

// Datatables
use Yajra\DataTables\Facades\DataTables;

class CrmBookingSeatController extends Controller
{
    
    private $menuId = 15;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.crm-booking-seat.crm-booking-seat-main');

    }


    public function load(Request $request)
    {

        getAccessMenu($this->menuId,"is_read");

        $isMobile = $request->isMobile;
        $isMobileBool = filter_var($isMobile, FILTER_VALIDATE_BOOLEAN);

        $data = BookingSeat::query();

        
        if ($request->filled('status_payment')) {
            $data->where('status_payment', $request->status_payment);
        }

        if ($request->filled('status_follow_up')) {
            $data->where('status_follow_up', $request->status_follow_up);
        }

        return DataTables::of($data)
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
                    $payStyles = [
                        'PENDING'  => ['bg-amber-50 text-amber-700 ring-amber-600/20', 'bg-amber-500'],
                        'VERIFIED' => ['bg-lime-50 text-lime-700 ring-lime-600/20',    'bg-lime-500'],
                        'EXPAIRED' => ['bg-red-50 text-red-700 ring-red-600/20',       'bg-red-500'],
                    ];

                    $followStyles = [
                        'NEW'         => ['BARU',      'bg-sky-50 text-sky-700 ring-sky-600/20'],
                        'PROCCESS_WA' => ['PROSES WA', 'bg-amber-50 text-amber-700 ring-amber-600/20'],
                        'DEAL'        => ['DEAL',      'bg-lime-50 text-lime-700 ring-lime-600/20'],
                        'CANCEL'      => ['BATAL',     'bg-red-50 text-red-700 ring-red-600/20'],
                    ];

                    $pay    = strtoupper(trim($row->status_payment ?? ''));
                    $follow = strtoupper(trim($row->status_follow_up ?? ''));

                    [$payClass, $payDot] = $payStyles[$pay] ?? ['bg-gray-50 text-gray-600 ring-gray-500/20', 'bg-gray-400'];
                    [$followLabel, $followClass] = $followStyles[$follow] ?? [($follow ?: '-'), 'bg-gray-50 text-gray-600 ring-gray-500/20'];

                    $badgePay = '<span class="inline-flex items-center gap-1.5 px-2 py-1 rounded-md text-[10px] font-semibold ring-1 ring-inset ' . $payClass . '">
                                    <span class="w-1.5 h-1.5 rounded-full ' . $payDot . '"></span>' . e($pay ?: '-') . '
                                 </span>';

                    $badgeFollow = '<span class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-[10px] font-semibold ring-1 ring-inset whitespace-nowrap ' . $followClass . '">
                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>'
                                    . e($followLabel) . '
                                   </span>';

                    $tenor = trim($row->tenor ?? '');
                    $skema = $tenor === '' ? null : (is_numeric($tenor) ? $tenor . '× cicilan' : $tenor);

                    $badgeTenor = $skema
                        ? '<span class="shrink-0 px-2 py-0.5 rounded-full bg-gray-100 text-[10px] font-medium text-gray-600">' . e($skema) . '</span>'
                        : '';

                    $initial = mb_strtoupper(mb_substr(trim($row->name_student ?? '-'), 0, 1));

                    return '
                    <div class="w-full py-3 space-y-3">

                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-mono tracking-tight text-gray-400 truncate">' . e($row->booking_code ?? '-') . '</span>
                            ' . $badgeTenor . '
                        </div>

                        <div class="flex items-center gap-3 min-w-0">
                            <div class="min-w-0">
                                <h4 class="text-sm font-semibold text-gray-900 leading-tight truncate">' . e($row->name_student ?? '-') . '</h4>
                                <p class="text-xs text-gray-500 truncate mt-0.5">Wali · ' . e($row->parent_student ?? '-') . '</p>
                            </div>
                        </div>

                        <div class="flex items-start gap-2 text-xs text-gray-700">
                            <svg class="w-4 h-4 shrink-0 mt-px text-gray-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/>
                                <line x1="7" y1="7" x2="7.01" y2="7"/>
                            </svg>
                            <span class="font-medium leading-snug">' . e($row->name_package ?? '-') . '</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 pt-1 border-t border-gray-100">
                            ' . $badgePay . '
                            ' . $badgeFollow . '
                        </div>
                    </div>';

                }else{
                    return $row->name;
                }
            })
            ->editColumn('booking_code', function ($row) use ($isMobileBool) {
                return '<span class="font-medium text-slate-600 text-xs">'.$row->booking_code.'</span>';
            })
            ->editColumn('name_student', function ($row) use ($isMobileBool) {
                return '<span class="font-semibold text-slate-800 ">'.$row->name_student.'</span>';
            })
            ->editColumn('tenor', function ($row) use ($isMobileBool) {
                if(empty($row->tenor)){
                    return '-';
                }

                return '<span class="font-medium text-slate-600 text-xs">'.$row->tenor.'x</span>';
            })
            ->editColumn('status_payment', function ($row) use ($isMobileBool) {

                if($row->status_payment=="PENDING"){
                    return '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-200/20 text-yellow-900">PENDING</span>';
                }else if($row->status_payment=="VERIFIED"){
                    return '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-lime-200/20 text-lime-900">VERIFIED</span>';
                }else if($row->status_payment=="EXPAIRED"){    
                    return '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-red-200/20 text-red-900">EXPAIRED</span>';
                }

            })
            ->editColumn('status_follow_up', function ($row) use ($isMobileBool) {
                if($row->status_follow_up=="NEW"){
                    return '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-sky-200/20 text-sky-900">BARU</span>';
                }else if($row->status_follow_up=="PROCCESS_WA"){
                    return '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-yellow-200/20 text-yellow-900">PROSES WA</span>';
                }else if($row->status_follow_up=="DEAL"){    
                    return '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-lime-200/20 text-lime-900">DEAL</span>';
                }else if($row->status_follow_up=="CANCEL"){    
                    return '<span class="px-2 py-1 rounded-full text-xs font-semibold bg-red-200/20 text-red-900">BATAL</span>';
                }
            })
            ->addColumn('action', function ($row) use ($isMobileBool) {

                if(canAccess($this->menuId,"is_read")&&canAccess($this->menuId,"is_update")){
                    if($isMobileBool){
                        $action = '
                        <div class="flex justify-center">
                            <button type="button" data-url="' . route('crm-booking-seat.show', $row->id) . '" title="Detail" class="datatable-show cursor-pointer p-2 text-gray-400 hover:text-gray-600 active:text-gray-700 transition-colors">
                                <svg class="w-5 h-5 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>
                            </button>
                        </div>';
                    }else{
                        $action = '
                            <div class="flex gap-x-1 text-nowrap justify-center">
                                <button data-url="'.route('crm-booking-seat.show',$row->id).'" class="datatable-show cursor-pointer text-[#8eb83a] text-xs font-semibold hover:underline">Detail</button>
                            </div>';
                    }
                }
                

                return $action;

            })
            ->rawColumns(['action','booking_code','name_student','tenor','status_payment','status_follow_up','action','name'])
            ->make(true);
    
    }

    public function create()
    {

        getAccessMenu($this->menuId,"is_create");

        return view('app.package.package-create');
    }


    public function saveNote($id, Request $request)
    {

        getAccessMenu($this->menuId,"is_create");

        try {

            if(empty(trim($request->note))){
                throw new \Exception('Catatan tidak boleh kosong.');
            }

            NoteBookingSeat::create([
                'booking_seat_id'           => $id,
                'note'                      => $request->note,
                'created_by'                => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Catatan berhasil ditambahkan.'
            ]);

        } catch (\Throwable $th) {
            
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal menyimpan catatan.'
            ], 200);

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

        return view('app.crm-booking-seat.crm-booking-seat-show',[
            'row'   => BookingSeat::with('notes')->find($id)
        ]);
    }

    public function updateStatusFollowUp($id, Request $request)
    {

        getAccessMenu($this->menuId,"is_update");


        try {

            $booking = BookingSeat::find($id);

            $refresh = false;
            if(strtoupper($booking->status_follow_up)!=strtoupper($request->status)){
                $booking->update([
                    'status_follow_up'      => $request->status,
                    'updated_by'            => Session::get('id')
                ]);
                $refresh = true;
            }

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Status follow up CRM booking seat berhasil diperbarui.',
                'data'      => [
                    'refresh'   => $refresh
                ]
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui status follow up CRM booking seat.'
            ], 500);
        }
        


    }

    public function updateStatusPayment($id, Request $request)
    {

        getAccessMenu($this->menuId,"is_update");


        try {

            $booking = BookingSeat::find($id);

            $refresh = false;
            if(strtoupper($booking->status_payment)!=strtoupper($request->status)){
                $booking->update([
                    'status_payment'        => $request->status,
                    'updated_by'            => Session::get('id')
                ]);
                $refresh = true;
            }

            return response()->json([
                'code'      => 200,
                'success'   => true,
                'message'   => 'Status pembayaran CRM booking seat berhasil diperbarui.',
                'data'      => [
                    'refresh'   => $refresh
                ]
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui status pembayaran CRM booking seat.'
            ], 500);
        }
        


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
        $ptns = Announcement::select('id as value', 'name as text')->orderBy('name', 'asc')->get();
        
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
