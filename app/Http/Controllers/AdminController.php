<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Jobs\ProcessEmployeeJob;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $userdet=User::query();
        if($request->search)
        {
             $userdet->where(function ($q) use ($request) {
                $q->where('name','like','%'.$request->search.'%')
                 ->orWhere('email','like','%'.$request->search.'%');
             });
        }
        if ($request->role) {
        $userdet->where('role', $request->role);
    }
    $userdet = $userdet->paginate(10);
       
        return view('employee.index',compact('userdet'));

    }
    public function create(){

        return view('employee.create');
    }
    public function store(Request $request)
    {

        $validated=$request->validate([
            'name'=>'required|string|max:255',
            'email'=>'required|email'
        ]);

    $password='cdit1234';
       $employee= User::create([
            'name'=>$request->name,
            'email'=>$request->email,
            'password' => Hash::make($password),
        ]);

        ProcessEmployeeJob::dispatch($employee);
        return  redirect()->route('emplist')->with('success', 'User added successfully!');

    }

   
public function edit($id)
{
    $userdet = User::findOrFail($id);

    return view('employee.edit', compact('userdet'));
}

public function update(Request $request, $id)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email,' . $id,
    ]);

    $user = User::findOrFail($id);

    $user->update([
        'name' => $validated['name'],
        'email' => $validated['email'],
    ]);

    return redirect()->route('emplist')
                     ->with('success', 'Employee updated successfully!');
}

public function destroy(Request $request,$id)
{
   $user = User::findOrFail($id);

    $user->delete();
     return  redirect()->route('emplist')->with('success', 'Removed successfully!');
}

}














