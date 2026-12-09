<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveApplication extends Model
{
    
    protected $fillable=['user_id','leave_type','from_date','to_date','reason','application_date','approved_by','approved_at','status'];



     // Employee who applied for leave
    public function employee()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Admin who approved or rejected the leave
    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
 