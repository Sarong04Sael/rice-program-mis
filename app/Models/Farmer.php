<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Farmer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'rsbsa_number',
        'rsbsa_status',
        'first_name',
        'middle_name',
        'last_name',
        'suffix',
        'sex',
        'birthdate',
        'contact_number',
        'barangay_id',
        'farm_location',
        'farm_area',
        'geotag',
        'fca',
        'is_4ps',
        'is_ip',
        'is_arb',
        'is_pwd',
        'is_sc',
        'is_duplicate',
        'profile_status',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'birthdate' => 'date',
            'is_duplicate' => 'boolean',
            'is_4ps' => 'boolean',
            'is_ip' => 'boolean',
            'is_arb' => 'boolean',
            'is_pwd' => 'boolean',
            'is_sc' => 'boolean',
            'farm_area' => 'decimal:4',
            'archived_at' => 'datetime',
        ];
    }

    // Relationships
    public function barangay()
    {
        return $this->belongsTo(Barangay::class);
    }

    public function interventions()
    {
        return $this->hasMany(Intervention::class);
    }

    public function latestIntervention()
    {
        return $this->hasOne(Intervention::class)->latestOfMany('distribution_date');
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class);
    }

    public function programBeneficiaries()
    {
        return $this->hasMany(ProgramBeneficiary::class);
    }

    public function programs()
    {
        return $this->belongsToMany(Program::class, 'program_beneficiaries')
            ->withPivot(['status', 'source_master_list_entry_id', 'worksheet_id', 'enrolled_at', 'remarks'])
            ->withTimestamps();
    }

    public function masterListEntries()
    {
        return $this->hasMany(MasterListEntry::class);
    }

    public function worksheetRecords()
    {
        return $this->hasMany(WorksheetRecord::class);
    }

    public function scopeActive($query)
    {
        return $query->whereNull('archived_at');
    }

    public function scopeArchivedOnly($query)
    {
        return $query->whereNotNull('archived_at');
    }

    public function isArchived(): bool
    {
        return $this->archived_at !== null;
    }

    // Full Name Helper
    public function getFullNameAttribute(): string
    {
        $name = $this->first_name;
        if ($this->middle_name) {
            $name .= ' '.$this->middle_name;
        }
        $name .= ' '.$this->last_name;
        if ($this->suffix) {
            $name .= ' '.$this->suffix;
        }

        return $name;
    }

    // Address Helpers
    public function getFarmerAddressAttribute(): ?string
    {
        return $this->barangay?->name;
    }

    public function getFarmAddressAttribute(): ?string
    {
        return $this->farm_location;
    }

    public function setFarmAddressAttribute(?string $value): void
    {
        $this->attributes['farm_location'] = $value;
    }
}
