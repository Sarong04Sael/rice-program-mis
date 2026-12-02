<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorksheetColumn extends Model
{
    use HasFactory;

    public const TYPES = ['text', 'number', 'date'];

    protected $fillable = [
        'worksheet_id',
        'name',
        'type',
        'position',
    ];

    public function worksheet()
    {
        return $this->belongsTo(Worksheet::class);
    }

    public function cells()
    {
        return $this->hasMany(WorksheetCell::class, 'column_id');
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('position')->orderBy('id');
    }
}
