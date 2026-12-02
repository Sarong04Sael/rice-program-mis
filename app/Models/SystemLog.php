<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SystemLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'action',
        'module',
        'description',
        'ip_address',
        'archived_at',
    ];

    protected $casts = [
        'archived_at' => 'datetime',
    ];

    // Relationships
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Default queries only see active (non-archived) logs so archived entries
     * never resurface on dashboards or the active list.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('active', function (Builder $builder) {
            $builder->whereNull('archived_at');
        });
    }

    public function scopeArchivedOnly(Builder $query): Builder
    {
        return $query
            ->withoutGlobalScope('active')
            ->whereNotNull('archived_at');
    }
}