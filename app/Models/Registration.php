<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Registration extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'event_id', 'registration_code', 'payment_proof',
        'payment_status', 'verified_by', 'rejection_reason', 'paid_at',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function verifier()
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }

    public function feedback()
    {
        return $this->hasOne(EventFeedback::class);
    }

    public function certificate()
    {
        return $this->hasOne(Certificate::class);
    }
}