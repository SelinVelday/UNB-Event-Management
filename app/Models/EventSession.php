<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventSession extends Model
{
    protected $fillable = ['event_id', 'session_title', 'session_date', 'requires_checkout'];

    protected function casts(): array
    {
        return [
            'session_date' => 'datetime',
            'requires_checkout' => 'boolean',
        ];
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function attendances()
    {
        return $this->hasMany(Attendance::class);
    }
}