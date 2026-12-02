<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Worksheet extends Model
{
    use HasFactory;

    protected $fillable = [
        'program_id',
        'name',
        'document_title',
        'province',
        'municipality',
        'document_date',
        'revision_number',
        'prepared_by',
        'remarks',
        'position',
        'archived_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'archived_at' => 'datetime',
            'document_date' => 'date',
        ];
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function columns()
    {
        return $this->hasMany(WorksheetColumn::class)->orderBy('position')->orderBy('id');
    }

    public function records()
    {
        return $this->hasMany(WorksheetRecord::class)->orderBy('position')->orderBy('id');
    }

    public function beneficiaries()
    {
        return $this->hasMany(ProgramBeneficiary::class);
    }

    public function masterListEntries()
    {
        return $this->hasMany(MasterListEntry::class);
    }

    public function masterLists()
    {
        return $this->hasMany(MasterList::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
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
