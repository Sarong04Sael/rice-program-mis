<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorksheetRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'worksheet_id',
        'farmer_id',
        'record_type',
        'position',
    ];

    public function worksheet()
    {
        return $this->belongsTo(Worksheet::class);
    }

    public function farmer()
    {
        return $this->belongsTo(Farmer::class);
    }

    public function cells()
    {
        return $this->hasMany(WorksheetCell::class, 'record_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position')->orderBy('id');
    }

    public function scopeBeneficiaries($query)
    {
        return $query->where('record_type', 'beneficiary');
    }

    /**
     * Values keyed by column id, ready for Blade rendering.
     *
     * @return array<int, string>
     */
    public function valuesByColumn(): array
    {
        return $this->cells->pluck('value', 'column_id')->all();
    }
}
