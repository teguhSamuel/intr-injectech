<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

// Model
use App\Models\Alumni;
use App\Models\Ptn;
use App\Models\BookingSeat;
use App\Models\Periode;

class DashboardController extends Controller
{
    
    private $menuId = 1;

    public function index()
    {
        getAccessMenu($this->menuId,"is_read");

        return view('app.dashboard.dashboard-main');
    }

    public function getCard()
    {

        getAccessMenu($this->menuId,"is_read");

        $alumni = Alumni::select('id')->where('ptn_id','!=',NULL)->count();

        return response()->json([
            'code'      => 200,
            'success'   => true,
            'message'   => 'Successfully',
            'data'      => [
                'alumni'        => $alumni,
                'leads_new'     => BookingSeat::select('id')->count(),
                'book_fee'      => $this->_getBookFee(),
                'count_chair'   => $this->_getPeriodeActive(),
            ]
        ], 200);


    }



    private function _getBookFee()
    {
            
        $total      = 0;
        $results    = BookingSeat::where('status_payment',"VERIFIED")->get();

        if($results){
            foreach ($results as $row ) {
                        
              $admissionFee = $row->admission_fee ?? 0;
              $admissionFee_ = round(intval($admissionFee) - 1000000);
              $monthlyTuition = $row->monthly_tuition ?? 0;
              $totalMonthlyBill = $admissionFee_ + intval($monthlyTuition);
              $registrationFee = $row->registration_fee ?? 0;
              $uniformAndBookFee = $row->uniform_and_book_fee ?? 0;
              $totalFirst = intval($registrationFee) + intval($uniformAndBookFee) + intval($admissionFee_) + intval($monthlyTuition);

              $total += intval($uniformAndBookFee);

            }
        }

        return formatRupiah($total);
    }

    private function _getPeriodeActive()
    {
        $periode                    = Periode::where('is_active',1)->first();
        if(!$periode){
            return '0/0';
        }

        $count                      = BookingSeat::where('periode_id',$periode->id)->where('status_payment',"VERIFIED")->count();
        $periode->remainingTotal    = $periode->total_quota-$count;

        return $periode->remainingTotal."/".$periode->total_quota;
    }



    public function getChartLead()
    {

        getAccessMenu($this->menuId,"is_read");

        $labels = [];
        $values = [];
        $periods = new \DatePeriod(
            new \DateTime('-29 days'),
            new \DateInterval('P1D'),
            (new \DateTime())->modify('+1 day')
        );

        foreach ($periods as $period) {
            $date = $period->format('Y-m-d');

            $labels[] = formatShortDateIndoWithoutYear($date);
            $values[] = BookingSeat::whereDate('created_at', $date)->count();
        }
    

        return response()->json([
            'code'      => 200,
            'success'   => true,
            'message'   => 'Successfully',
            'data'      => [
                'labels'        => $labels,
                'values'        => $values,
            ]
        ], 200);
    }

    public function getChartPtn()
    {

        getAccessMenu($this->menuId,"is_read");

        $labels = [];
        $values = [];

        $ptns = Ptn::select(['id','name'])->get();
        if($ptns){
            foreach ($ptns as $ptn) {
                $labels[] = $ptn->name;

                $values[] = Alumni::where('ptn_id',$ptn->id)->count();
            }
        }


        return response()->json([
            'code'      => 200,
            'success'   => true,
            'message'   => 'Successfully',
            'data'      => [
                'labels'        => $labels,
                'values'        => $values,
            ]
        ], 200);
    }

    public function get5LastedLead()
    {

        getAccessMenu($this->menuId,"is_read");
        
        $periode = BookingSeat::limit(5)->orderByDesc('id')->get();


        return response()->json([
            'code'      => 200,
            'success'   => true,
            'message'   => 'Successfully',
            'data'      => $periode
        ], 200);


    }

}
