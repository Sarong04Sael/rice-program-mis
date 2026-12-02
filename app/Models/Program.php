<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Program extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'description',
        'archived_at',
        'created_by',
        'deleted_by',
        'trashed_from_archived_at',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
            'deleted_at' => 'datetime',
            'trashed_from_archived_at' => 'datetime',
        ];
    }

    public function worksheets()
    {
        return $this->hasMany(Worksheet::class);
    }

    public function records()
    {
        return $this->hasManyThrough(
            WorksheetRecord::class,
            Worksheet::class,
            'program_id',
            'worksheet_id',
            'id',
            'id'
        );
    }

    public function masterLists()
    {
        return $this->hasMany(MasterList::class);
    }

    public function interventions()
    {
        return $this->hasMany(Intervention::class);
    }

    public function beneficiaries()
    {
        return $this->hasMany(ProgramBeneficiary::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deletedBy()
    {
        return $this->belongsTo(User::class, 'deleted_by');
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }
}
