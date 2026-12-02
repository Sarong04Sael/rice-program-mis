<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterListEntry extends Model
{
    use HasFactory;

    protected $fillable = [
        'master_list_id',
        'worksheet_id',
        'sheet_name',
        'row_number',
        'row_type',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'rsbsa_number',
        'rsbsa_status',
        'barangay_name',
        'barangay_id',
        'fca',
        'birthdate',
        'farm_area_raw',
        'farm_area',
        'sex_raw',
        'sex',
        'is_4ps',
        'is_ip',
        'is_arb',
        'is_pwd',
        'is_sc',
        'quantity',
        'date_received',
        'geotag',
        'raw_payload',
        'farmer_id',
        'match_status',
        'match_notes',
        'matched_at',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'date_received' => 'date',
            'farm_area' => 'decimal:4',
            'quantity' => 'decimal:2',
            'is_4ps' => 'boolean',
            'is_ip' => 'boolean',
            'is_arb' => 'boolean',
            'is_pwd' => 'boolean',
            'is_sc' => 'boolean',
            'raw_payload' => 'array',
            'matched_at' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    public function masterList()
    {
        return $this->belongsTo(MasterList::class);
    }

    public function worksheet()
    {
        return $this->belongsTo(Worksheet::class);
    }

    public function barangay()
    {
        return $this->belongsTo(Barangay::class);
    }

    public function farmer()
    {
        return $this->belongsTo(Farmer::class);
    }

    public function programBeneficiary()
    {
        return $this->hasOne(ProgramBeneficiary::class, 'source_master_list_entry_id');
    }

    public function getFullNameAttribute(): string
    {
        $name = trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));

        if ($this->suffix) {
            $name .= ' '.$this->suffix;
        }

        return $name;
    }

    public function scopeBeneficiaries($query)
    {
        return $query->where('row_type', 'beneficiary');
    }

    public function scopePending($query)
    {
        return $query->where('match_status', 'pending');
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
