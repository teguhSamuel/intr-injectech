<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Log;
use App\Models\User;

class AuthMiddleware
{

    protected $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {   

        $cookies = $request->cookie();

        $id = $cookies['_twuuidinds'] ?? null;
        $cookiesUuid = $cookies['twuuidinds'] ?? null;
        $isLoggedIn = Session::has('id') &&
                      !empty(Session::get('id')) &&
                      trim(Session::get('id')) != "" &&
                      Session::get('id') != "0";

        if ($isLoggedIn) {

            $user_ = User::where('id', $id)
                        ->where('remember_token', $cookiesUuid)
                        ->with('role')
                        ->first();
            if(!$user_){
                Cookie::queue(Cookie::forget('twuuidinds'));
                Cookie::queue(Cookie::forget('_twuuidinds'));

                return redirect()->route('auth');
            }

            return $next($request);
        }
        
        if (empty($cookies['twuuidinds']) || empty($cookies['_twuuidinds'])) {
            
            return redirect()->route('auth');
        }

        try {
            
            $user = User::where('id', $id)
                        ->where('remember_token', $cookiesUuid)
                        ->with('role')
                        ->first();

            if ($user) {
                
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

                Session::regenerate();

                return $next($request);

            } else {
                
                Cookie::queue(Cookie::forget('twuuidinds'));
                Cookie::queue(Cookie::forget('_twuuidinds'));

                return redirect()->route('auth');
            }

        } catch (\Exception $e) {
            // Hapus cookies yang bermasalah
            Cookie::queue(Cookie::forget('twuuidinds'));
            Cookie::queue(Cookie::forget('_twuuidinds'));

            return redirect()->route('auth');
        }
    }

}
