<?php

namespace App\Models;

use App\Support\ComplaintStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Complaint extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Complaint categories offered by the registration form.
     */
    public const CATEGORIES = [
        'Seeds',
        'Fertilizer',
        'Machinery',
        'Others',
    ];

    /**
     * Database value used for the "Others" category.
     *
     * Historically the registry stored the singular "Other". New submissions
     * persist "Others" for readability; both values represent the same
     * parent category and are treated interchangeably for display/filtering.
     */
    public const CATEGORY_OTHER = 'Others';

    /** Legacy stored value still present in existing records. */
    public const CATEGORY_OTHER_LEGACY = 'Other';

    protected $fillable = [
        'reference_number',
        'farmer_id',
        'complainant_name',
        'complainant_rsbsa_number',
        'barangay_id',
        'contact_number',
        'category',
        'category_other',
        'description',
        'remarks',
        'reported_at',
        'reported_by',
        'assigned_to',
        'investigator_assigned_at',
        'verification_status',
        'verified_by',
        'verified_at',
        'status',
        'resolution',
        'resolution_date',
        'resolution_remarks',
        'referral_destination',
        'referral_reason',
    ];

    protected function casts(): array
    {
        return [
            'reported_at' => 'datetime',
            'investigator_assigned_at' => 'datetime',
            'verified_at' => 'datetime',
            'resolution_date' => 'date',
        ];
    }

    // ── Relationships ────────────────────────────────
    public function farmer()
    {
        return $this->belongsTo(Farmer::class);
    }

    public function barangay()
    {
        return $this->belongsTo(Barangay::class);
    }

    public function reportedBy()
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function verifiedBy()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function updates()
    {
        return $this->hasMany(ComplaintUpdate::class)->latest('occurred_at');
    }

    // ── Presentation / workflow helpers ──────────────
    public function badgeClass(): string
    {
        return ComplaintStatus::badgeClass($this->status);
    }

    public function isVerified(): bool
    {
        return $this->verification_status === 'Verified';
    }

    public function isTerminal(): bool
    {
        return ComplaintStatus::isTerminal((string) $this->status);
    }

    /**
     * Whether the stored category represents the "Others" parent category.
     */
    public static function isOtherCategory(?string $category): bool
    {
        return in_array($category, [self::CATEGORY_OTHER, self::CATEGORY_OTHER_LEGACY], true);
    }

    /**
     * Human-readable category label. Both the stored "Other" and "Others"
     * values render as "Others".
     */
    public static function categoryLabel(?string $category): string
    {
        return self::isOtherCategory($category)
            ? self::CATEGORY_OTHER
            : (string) $category;
    }

    /**
     * Category as shown in listings/details. For "Others" complaints the
     * free-text specification is appended so the detail is never lost.
     */
    public function displayCategory(): string
    {
        $label = static::categoryLabel($this->category);

        if (static::isOtherCategory($this->category) && ! empty($this->category_other)) {
            $label .= ' — '.$this->category_other;
        }

        return $label;
    }

    /**
     * @return array<int, string>
     */
    public function allowedTransitions(): array
    {
        return ComplaintStatus::allowedTransitions((string) $this->status);
    }
}
