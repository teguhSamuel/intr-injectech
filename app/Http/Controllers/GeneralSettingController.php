<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Session;

// Request
use App\Http\Requests\App\GeneralSetting\UpdateGeneralSettingRequest;

// Model
use App\Models\GeneralSetting;


class GeneralSettingController extends Controller
{
    
    private $menuId = 2;   

    public function index()
    {

        getAccessMenu($this->menuId,"is_read");

        return view('app.general-setting.general-setting-main',[
            'row'   => GeneralSetting::find(1)
        ]);

    }


    public function update($id, UpdateGeneralSettingRequest $request)
    {
        getAccessMenu($this->menuId, "is_update");

        try {
            $generalSetting = GeneralSetting::findOrFail($id);
            
            $path = config('constants.GENERAL_SETTING_PATH'); 
            $fullPath = public_path($path);

            if (!File::isDirectory($fullPath)) {
                File::makeDirectory($fullPath, 0755, true, true);
            }

            $icHeader = $generalSetting->ic_header;
            $icHeaderState = $request->ic_header_state;

            if ($icHeaderState === 'NEW') {
                $imageData = $request->ic_header;
                
                if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $imageData = base64_decode($imageData);

                    if ($generalSetting->ic_header && File::exists($fullPath . $generalSetting->ic_header)) {
                        File::delete($fullPath . $generalSetting->ic_header);
                    }

                    $icHeader = 'header_' . uniqid() . '.' . $extension;
                    File::put($fullPath . $icHeader, $imageData);
                } else {
                    throw new \Exception("Format logo header baru tidak valid.");
                }
            } elseif ($icHeaderState === 'REMOVE') {
                if ($generalSetting->ic_header && File::exists($fullPath . $generalSetting->ic_header)) {
                    File::delete($fullPath . $generalSetting->ic_header);
                }
                $icHeader = null;
            }

            $icFavicon = $generalSetting->ic_favicon;
            $icFaviconState = $request->ic_favicon_state;

            if ($icFaviconState === 'NEW') {
                $imageData = $request->ic_favicon;
                
                if (preg_match('/^data:image\/(\w+);base64,/', $imageData, $type)) {
                    $imageData = substr($imageData, strpos($imageData, ',') + 1);
                    $extension = strtolower($type[1]); 
                    $imageData = base64_decode($imageData);

                    if ($generalSetting->ic_favicon && File::exists($fullPath . $generalSetting->ic_favicon)) {
                        File::delete($fullPath . $generalSetting->ic_favicon);
                    }

                    $icFavicon = 'favicon_' . uniqid() . '.' . $extension;
                    File::put($fullPath . $icFavicon, $imageData);
                } else {
                    throw new \Exception("Format favicon baru tidak valid.");
                }
            } elseif ($icFaviconState === 'REMOVE') {
                
                if ($generalSetting->ic_favicon && File::exists($fullPath . $generalSetting->ic_favicon)) {
                    File::delete($fullPath . $generalSetting->ic_favicon);
                }
                $icFavicon = null;
            }

            $generalSetting->update([
                'school'              => $request->school,
                'address'             => $request->address,
                'phone'               => $request->phone,
                'whatsapp'            => $request->whatsapp,
                'email'               => $request->email,
                'ic_header'           => $icHeader,
                'ic_favicon'          => $icFavicon,
                'instagram'           => $request->instagram,
                'youtube'             => $request->youtube,
                'facebook'            => $request->facebook,
                'google_map_embed'    => $request->google_map_embed,
                'meta_title'          => $request->meta_title,
                'meta_description'    => $request->meta_description,
                'google_analytics_id' => $request->google_analytics_id,
                'meta_pixel'          => $request->meta_pixel,
                'updated_by'          => Session::get('id')
            ]);

            return response()->json([
                'success' => true,
                'message' => 'General setting berhasil diperbarui.'
            ]);

        } catch (\Throwable $th) {
            return response()->json([
                'success' => false,
                'message' => $th->getMessage() ?? 'Gagal memperbarui general setting.'
            ], 500);
        }
    } 

}
