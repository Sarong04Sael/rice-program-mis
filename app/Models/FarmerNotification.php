<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FarmerNotification extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'message',
        'type',
        'link',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
        ];
    }

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Heroicon component name per type (rendered as <x-dynamic-component>)
    public function iconComponent(): string
    {
        return match ($this->type) {
            'duplicate_detected' => 'heroicon-o-exclamation-triangle',
            'masterlist_synced' => 'heroicon-o-document-check',
            'intervention_added' => 'heroicon-o-arrow-trending-up',
            default => 'heroicon-o-bell',
        };
    }

    // Color helper per type
    public function colorClass(): string
    {
        return match ($this->type) {
            'duplicate_detected' => 'border-l-yellow-500 bg-yellow-50',
            'masterlist_synced' => 'border-l-blue-500 bg-blue-50',
            'intervention_added' => 'border-l-green-500 bg-green-50',
            default => 'border-l-gray-400 bg-gray-50',
        };
    }
}
