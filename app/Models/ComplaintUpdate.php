<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A single entry in a complaint's append-only history. One row is written for
 * every assignment, finding, remark, action taken, verification and status
 * change — nothing here is ever updated in place by the application.
 */
class ComplaintUpdate extends Model
{
    use HasFactory;

    protected $fillable = [
        'complaint_id',
        'user_id',
        'type',
        'notes',
        'status_from',
        'status_to',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    // Relationships
    public function complaint()
    {
        return $this->belongsTo(Complaint::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Presentation helpers
    public function label(): string
    {
        return match ($this->type) {
            'assignment' => 'Investigator Assigned',
            'finding' => 'Investigation Finding',
            'remark' => 'Remark',
            'action' => 'Action Taken',
            'status_change' => 'Status Changed',
            'resolution' => 'Case Resolution',
            'verification' => 'Farmer Verification',
            default => ucfirst((string) $this->type),
        };
    }

    public function tone(): string
    {
        return match ($this->type) {
            'status_change' => 'primary',
            'resolution' => 'secondary',
            'verification' => 'primary',
            'assignment' => 'warning',
            'finding' => 'secondary',
            'action' => 'primary',
            default => 'neutral',
        };
    }
}
