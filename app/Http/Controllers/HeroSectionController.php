<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\HeroSection\UpdateHeroSectionRequest;

// Model
use App\Models\HeroSection;


class HeroSectionController extends Controller
{
    
    private $menuId = 8;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.hero-section.hero-section-main',[
            'row'   => HeroSection::find(1)
        ]);

    }


    public function update($id, UpdateHeroSectionRequest $request)
    {
        
        getAccessMenu($this->menuId, "is_update");

        try {
            $heroSection = HeroSection::findOrFail($id);
            
            $path = config('constants.HERO_SECTION_PATH'); 
            $fullPath = public_path($path);

            if (!File::isDirectory($fullPath)) {
                File::makeDirectory($fullPath, 0755, true, true);
            }

            $banner = $heroSection->banner;
            $bannerState = $request->banner_state;

            if ($bannerState === 'NEW') {
                $imageData = $request->banner;
                
                if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $imageData = base64_decode($imageData);

                    if ($heroSection->banner && File::exists($fullPath . $heroSection->banner)) {
                        File::delete($fullPath . $heroSection->banner);
                    }

                    $banner = 'banner_' . uniqid() . '.' . $extension;
                    File::put($fullPath . $banner, $imageData);
                } else {
                    throw new \Exception("Format logo header baru tidak valid.");
                }
            } elseif ($bannerState === 'REMOVE') {
                if ($heroSection->banner && File::exists($fullPath . $heroSection->banner)) {
                    File::delete($fullPath . $heroSection->banner);
                }
                $banner = null;
            }

            $heroSection->update([
                'main_headline'         => $request->main_headline,
                'sub_headline'          => $request->sub_headline,
                'tagline'               => $request->tagline,
                'banner'                => $banner,
                'value_propositio_1'    => $request->value_propositio_1,
                'value_propositio_2'    => $request->value_propositio_2,
                'value_propositio_3'    => $request->value_propositio_3,
                'value_propositio_4'    => $request->value_propositio_4,
                'updated_by'            => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Hero section berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui hero section.'
            ], 500);
        }
    } 

}
