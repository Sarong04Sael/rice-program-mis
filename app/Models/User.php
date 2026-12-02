<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Auth\MustVerifyEmail;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;

class User extends Authenticatable implements MustVerifyEmailContract
{
    use HasFactory, Notifiable, MustVerifyEmail;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'agency_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // Relationships
    public function agency()
    {
        return $this->belongsTo(Agency::class);
    }

    public function systemLogs()
    {
        return $this->hasMany(SystemLog::class);
    }

    public function masterLists()
    {
        return $this->hasMany(MasterList::class, 'uploaded_by');
    }

    public function programs()
    {
        return $this->hasMany(Program::class, 'created_by');
    }

    public function worksheets()
    {
        return $this->hasMany(Worksheet::class, 'created_by');
    }

    public function notifications()
    {
        return $this->hasMany(FarmerNotification::class);
    }

    public function reportedComplaints()
    {
        return $this->hasMany(Complaint::class, 'reported_by');
    }

    public function assignedComplaints()
    {
        return $this->hasMany(Complaint::class, 'assigned_to');
    }

    public function complaintUpdates()
    {
        return $this->hasMany(ComplaintUpdate::class);
    }

    // Role Helpers
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff()
    {
        return $this->role === 'staff';
    }

    // Notification Helpers
    public function unreadNotificationsCount(): int
    {
        // 60s TTL; invalidated by FarmerNotificationService whenever a
        // notification is sent / read / cleared.
        return Cache::remember(
            "user:unread:{$this->id}",
            60,
            fn () => $this->notifications()
                ->where('is_read', false)
                ->count()
        );
    }
}
