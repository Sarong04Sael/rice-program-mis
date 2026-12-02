<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MasterList extends Model
{
    use HasFactory;

    protected $fillable = [
        'agency_id',
        'program_id',
        'worksheet_id',
        'file_name',
        'file_path',
        'source_type',
        'checksum',
        'status',
        'total_records',
        'duplicates_found',
        'valid_records',
        'invalid_records',
        'matched_records',
        'created_records',
        'skipped_records',
        'uploaded_by',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'synced_at' => 'datetime',
            'total_records' => 'integer',
            'duplicates_found' => 'integer',
            'valid_records' => 'integer',
            'invalid_records' => 'integer',
            'matched_records' => 'integer',
            'created_records' => 'integer',
            'skipped_records' => 'integer',
        ];
    }

    // Relationships
    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function worksheet()
    {
        return $this->belongsTo(Worksheet::class);
    }

    public function entries()
    {
        return $this->hasMany(MasterListEntry::class);
    }

    // Status Helpers
    public function isPending(): bool
    {
        return $this->status === 'Pending';
    }

    public function isSynced(): bool
    {
        return $this->status === 'Synced';
    }

    public function isFailed(): bool
    {
        return $this->status === 'Failed';
    }
}
