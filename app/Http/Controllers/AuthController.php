<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

// Request
use App\Http\Requests\Auth\Login\LoginRequest;

// Model
use App\Models\User;


class AuthController extends Controller
{
    

    public function index()
    {

        $config = [];

        return  view('auth.login.header', $config) . 
                view('auth.login.content', $config) .
                view('auth.login.footer', $config);
    }

    public function login(LoginRequest $request)
    {


        $user = User::select(
            'status',
            'password',
            'id',
            'name',
            'phone_number',
            'role_id'
        )
        ->with('role')
        ->where('phone_number', $request->phone)
        ->first();

        if (!$user) {

            return response()->json([
                'code' => 200,
                'success' => false,
                'message' => 'No Telepon tersebut tidak terdaftar'
            ], 200);
        }   

        if ($user->status != 'ACTIVE') {

            return response()->json([
                'code' => 200,
                'success' => false,
                'message' => 'Akun anda tidak aktif. Silahkan hubungi admin'
            ], 200);
        }

        if (!Hash::check($request->password, $user->password)) {

            \DB::table('tbl_user')
                ->where('id', $user->id)
                ->decrement('login_attempts');

            return response()->json([
                'code' => 200,
                'success' => false,
                'message' => 'Password yang anda masukan salah'
            ],200);
        }

        $userData = [
            'id'                    => $user->id,
            'name'                  => $user->name,
            'phone_number'          => $user->phone_number,
            'address'               => $user->address,
            'profile_photo'         => $user->profile_photo,
            'role_id'               => $user->role_id,
            'role_name'             => $user->role->name ?? '',
        ];

        Session::put($userData);
        Session::put('is_logged_in', true);
        Session::put('last_activity', now());

        $uuid = (string) Str::uuid();

        Cookie::queue('twuuidinds', $uuid, 60 * 24 * 30); 
        Cookie::queue('_twuuidinds', $user->id, 60 * 24 * 30);

        $user->remember_token       = $uuid;
        $user->login_attempts       = 5; 
        $user->save();

        return response()->json([
            'code' => 200,
            'success' => true,
            'message' => 'Login berhasil',
        ]);

    }


    public function logout(Request $request)
    {

        $userId = Session::get('id');

        if ($userId) {
            User::where('id', $userId)->update(['remember_token' => null]);
        }

        Session::flush(); 
        $request->session()->regenerateToken();

        Cookie::queue(Cookie::forget('twuuidinds'));
        Cookie::queue(Cookie::forget('_twuuidinds'));

        return redirect()->route('auth');   
    }


}
