<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Intervention extends Model
{
    use HasFactory;

    protected $fillable = [
        'farmer_id',
        'agency_id',
        'program_id',
        'worksheet_id',
        'type',
        'intervention_item',
        'funding_source',
        'description',
        'distribution_date',
        'season',
        'cropping_season',
        'cropping_year',
        'quantity',
    ];

    protected function casts(): array
    {
        return [
            'distribution_date' => 'date',
            'quantity' => 'decimal:2',
            'cropping_year' => 'integer',
        ];
    }

    // Relationships
    public function farmer()
    {
        return $this->belongsTo(Farmer::class);
    }

    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function worksheet()
    {
        return $this->belongsTo(Worksheet::class);
    }
}
