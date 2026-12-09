<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
   

    
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $validated=$request->validate([
                                       'email'=>'required|email',
                                       'password' =>'required']);

        if (Auth::attempt($validated))
         {
             $request->session()->regenerate();
             $user=Auth::user($validated);

              


             if($user->role=='admin')
                {
                    return redirect('/admin/dashboard');
                }
                else if($user->role=='employee')
                {
                    return redirect('/employee/dashboard');
                }

                Auth::logout();
                return back()->withErrors('Unauthorised user ');


        }

            return back()->withErrors('email' , 'Invalid email or password.')->onlyInput('email');

    }
    public function logout(Request $request)
    {

        auth()->logout();
        $request->session()->inValidate();
        $request->session()->regenerateToken();
        return redirect('/login');

    }
}
