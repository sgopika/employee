<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\LeaveApplication;

class LeaveApplicationController extends Controller
{
    public function index()
    {
        $userid = auth()->user()->id;
        if (auth()->user()->role == 'admin') {
            $leavedet = LeaveApplication::paginate(10);
        } else {
            $leavedet = LeaveApplication::where('user_id', $userid)->paginate(10);
        }

        return view('leave.index', compact('leavedet'));
    }


    public function create()
    {
        return view('leave.form');
    }

    public function store(Request $request)
    {
        $userid = auth()->user()->id;
        $validated = [
            'leave_type' => 'required|in:Casual leave,Sick leave,Earned leave',
            'from_date' => 'required|date|after_or_equal:today',
            'to_date' => 'required|date|after_or_equal:from_date',
            'reason' => 'required|string|max:1000',
        ];

        LeaveApplication::create([
            'user_id' => $userid,
            'leave_type' => $request->leave_type,
            'from_date' => $request->from_date,
            'to_date' => $request->to_date,
            'reason' => $request->reason,
            'application_date' => now(),
            'status' => 'Pending'
        ]);


        return redirect()->route('leavelist')->with('status', 'Applied fro leave Successfully...');
    }
    public function approve($id)
    {
        $leave = LeaveApplication::findOrFail($id);
        $leave->status = 'Approved';
        $leave->approved_at = now();
        $leave->save();

        return redirect()->route('admin.leavelist')->with('status', 'Leave application approved successfully.');
    }
    public function reject($id)
    {
        $leave = LeaveApplication::findOrFail($id);
        $leave->status = 'Rejected';
        $leave->approved_at = now();
        $leave->save();

        return redirect()->route('admin.leavelist')->with('status', 'Leave application rejected successfully.');
    }
}
