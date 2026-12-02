<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WorksheetCell extends Model
{
    use HasFactory;

    protected $fillable = [
        'record_id',
        'column_id',
        'value',
    ];

    public function record()
    {
        return $this->belongsTo(WorksheetRecord::class, 'record_id');
    }

    public function column()
    {
        return $this->belongsTo(WorksheetColumn::class, 'column_id');
    }
}
