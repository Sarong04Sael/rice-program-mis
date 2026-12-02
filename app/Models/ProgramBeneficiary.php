<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramBeneficiary extends Model
{
    use HasFactory;

    protected $fillable = [
        'program_id',
        'farmer_id',
        'source_master_list_entry_id',
        'worksheet_id',
        'status',
        'enrolled_at',
        'remarks',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'enrolled_at' => 'date',
        ];
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function farmer()
    {
        return $this->belongsTo(Farmer::class);
    }

    public function sourceEntry()
    {
        return $this->belongsTo(MasterListEntry::class, 'source_master_list_entry_id');
    }

    public function worksheet()
    {
        return $this->belongsTo(Worksheet::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active');
    }
}
