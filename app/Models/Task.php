<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    protected $fillable = [
        'title', 'description', 'assigned_to', 'created_by',
        'status', 'priority', 'stage', 'stage_note', 'due_date', 'remarks',
        'submitted_at', 'verified_at',
    ];

    protected $casts = [
        // the staff note and the admin's rejection reason are both
        // encrypted with AES, so they cannot be read in the database
        'remarks'      => 'encrypted',
        'stage_note'   => 'encrypted',
        'due_date'     => 'date',
        'submitted_at' => 'datetime',
        'verified_at'  => 'datetime',
    ];

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}