<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

// Model
use App\Models\Ptn;
use App\Models\Periode;
use App\Models\Alumni;
use App\Models\Testimoni;
use App\Models\Gallery;
use App\Models\Package;
use App\Models\Bank;
use App\Models\Faq;
use App\Models\Announcement;
use App\Models\GeneralSetting;
use App\Models\HeroSection;
use App\Models\BookingSeat;
use App\Models\Silabus;

// Requets
use App\Http\Requests\LandingPage\StoreBookRequest;

class LandingPageController extends Controller
{
    

    public function index()
    {
        
        $data = [
            'periode'       => $this->_getPeriodeActive(),
            'alumni'        => $this->_getAlumni(),
            'through'       => $this->_getThrough(),
            'ptn'           => $this->_getPtn(),
            'testimoni'     => $this->_getTestimoni(),
            'gallery'       => $this->_getGallery(),
            'package'       => $this->_getPackage(),
            'bank'          => $this->_getBank(),
            'faq'           => $this->_getFaq(),
            'announcement'  => $this->_getAnnouncement(),
            'silabus'       => $this->_getSilabus(),
            'setting'       => $this->_getGeneralSetting(),
            'section'       => $this->_getHeroSection(),
        ];

        return view('landing-page/landing-page-main',$data);

    }

    public function show($sluq)
    {
        
        $data = [
            'row'           => Announcement::where('sluq',$sluq)->first(),
            'setting'       => $this->_getGeneralSetting(),
            'section'       => $this->_getHeroSection(),
        ];

        return view('landing-page/landing-page-show',$data);

    }

    public function store(StoreBookRequest $request)
    {

        $periode = Periode::where('is_active',1)->first();
        if(empty($periode)){
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Tidak ada periode pendaftaran yang di buka untuk saat ini.',
            ], 200);
        }


        $count = BookingSeat::where('periode_id',$periode->id)->where('status_payment',"VERIFIED")->count();
        if($count>=$periode->total_quota){
            return response()->json([
                'code'      => 200,
                'success'   => false,
                'message'   => 'Kouta pendaftaran sudah penuh.',
            ], 200);
        }

        $package = Package::find($request->package);

        $booking_code = "BKG/".date("Ymd").'/'.date("His");
        BookingSeat::create([
            'booking_code'          => $booking_code,
            'package_id'            => $request->package,
            'periode_id'            => $periode->id,
            'type'                  => $request->type_payment,
            'tenor'                 => $request->tenor ?? NULL,
            'name_package'          => $package->name,
            'registration_fee'      => $package->registration_fee ?? 0,
            'admission_fee'         => $package->admission_fee ?? 0,
            'monthly_tuition'       => $package->monthly_tuition ?? 0,
            'uniform_and_book_fee'  => $package->uniform_and_book_fee ?? 0,
            'cash_discount'         => $package->cash_discount ?? 0,
            'facility_description'  => $package->facility_description ?? NULL,
            'name_student'          => $request->name_student,
            'parent_student'        => $request->parent_student,
            'whatsapp_student'      => $request->whatsapp_student,
            'email_student'         => $request->email_student,
            'created_by'            => Session::get('id'),
        ]);

        return response()->json([
            'code'      => 200,
            'success'   => true,
            'message'   => 'Pendaftaran berhasil disimpan.',
            'data'      => $booking_code  
        ], 200);
    }


    private function _getPeriodeActive()
    {
        $periode                    = Periode::where('is_active',1)->first();
        $count = BookingSeat::where('periode_id',$periode->id)->where('status_payment',"VERIFIED")->count();
        $periode->remainingTotal    = $periode->total_quota-$count;

        return $periode;
    }

    private function _getAlumni()
    {

        $labels = [];
        $values = [];

        $ptns = Ptn::select(['id','name','slang'])->get();
        if($ptns){
            foreach($ptns AS $pnt){

                // $labels[] = $pnt->name;
                $labels[] = $pnt->slang;
                $values[] = Alumni::select('id')->where('ptn_id',$pnt->id)->count();

            }   
        }

        return (object) [
            'labels'    => $labels,
            'values'    => $values,
        ];
    }   

    private function _getThrough()
    {

        $labels = [];
        $values = [];

        $labels[] = "SNBT";
        $values[] = Alumni::select('id')->where('admission_path',"SNBT")->count();

        $labels[] = "SNBP";
        $values[] = Alumni::select('id')->where('admission_path',"SNBP")->count();

        $labels[] = "MANDIRI";
        $values[] = Alumni::select('id')->where('admission_path',"MANDIRI")->count();

        $labels[] = "PRESTASI";
        $values[] = Alumni::select('id')->where('admission_path',"PRESTASI")->count();


        return [
            'labels'    => $labels,
            'values'    => $values,
        ];
    }   

    private function _getPtn()
    {
        $ptn = Ptn::select('id','name','logo','slang')->get();
        return $ptn;
    }  

    private function _getTestimoni()
    {
        $testimoni = Testimoni::with('alumni.ptn')->where('is_publish',1)->orderBy('order_view')->limit(3)->get();
        return $testimoni;
    }   

    private function _getGallery()
    {
        $gallery = Gallery::select('title','category','foto')->where('is_publish',1)->orderBy('order_view')->get();
        return $gallery;
    }

    private function _getPackage()
    {
        $package = Package::where('is_active',1)->get();
        return $package;
    }   

    private function _getBank()
    {
        $bank = Bank::select('name','no_rek','author')->where('show_on_landing_page',1)->orderBy('order_view')->get();
        return $bank;
    } 

    private function _getFaq()
    {

        $data = [];

        $data["BIAYA"] = Faq::select(['id','question','answer'])->where('category',"BIAYA")->where('is_publish',1)->orderBy('order_view')->get();

        $data["JADWAL"] = Faq::select(['id','question','answer'])->where('category',"JADWAL")->where('is_publish',1)->orderBy('order_view')->get();

        $data["SYARAT DAFTAR"] = Faq::select(['id','question','answer'])->where('category',"SYARAT DAFTAR")->where('is_publish',1)->orderBy('order_view')->get();

        $data["FASILITAS"] = Faq::select(['id','question','answer'])->where('category',"FASILITAS")->where('is_publish',1)->orderBy('order_view')->get();

        $data["UMUM"] = Faq::select(['id','question','answer'])->where('category',"UMUM")->where('is_publish',1)->orderBy('order_view')->get();


        return $data;
    }

    private function _getAnnouncement()
    {
        $announcement = Announcement::select(['title','date_publish','sluq','thumbnail','content'])->where('is_publish',1)->get();
        return $announcement;
    }

    public function _getSilabus()
    {
        $silabus = Silabus::with(['treatments','teacher'])->where('is_active',1)->limit(2)->get();
        return $silabus;   
    }

    private function _getGeneralSetting()
    {
        $generalSetting = GeneralSetting::where('id',1)->first();
        return $generalSetting;
    }

    private function _getHeroSection()
    {
        $heroSection = HeroSection::where('id',1)->first();
        return $heroSection;
    }
    

}
