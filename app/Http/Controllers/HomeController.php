<?php

namespace App\Http\Controllers;

// Others
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

// Model
use App\Models\User;

class HomeController extends Controller
{
    

    public function index()
    {
        $data = [
            'user' => User::find(Session::get('id'))
        ];
        return  view('templates.header',$data).
                view('templates.sidebar',$data).
                view('templates.topbar',$data).
                view('templates.css-style',$data).
                view('templates.content',$data).
                view('templates.js-script',$data).
                view('templates.footer',$data);
    

    }


}
