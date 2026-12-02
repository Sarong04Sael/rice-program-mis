<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Agency extends Model
{
    use HasFactory;

    /**
     * Agencies that are no longer offered as options on the Intervention
     * forms. The records themselves are kept in the database so historical
     * interventions that reference them remain intact and viewable.
     */
    public const EXCLUDED_FROM_INTERVENTION_FORMS = ['BSWM', 'PHILMECH'];

    protected $fillable = [
        'name',
        'abbreviation',
    ];

    // Agencies selectable on the Intervention create/edit dropdowns.
    public function scopeSelectable($query)
    {
        return $query->whereNotIn(
            'abbreviation',
            self::EXCLUDED_FROM_INTERVENTION_FORMS
        );
    }

    // Relationships
    public function interventions()
    {
        return $this->hasMany(Intervention::class);
    }

    public function masterLists()
    {
        return $this->hasMany(MasterList::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
