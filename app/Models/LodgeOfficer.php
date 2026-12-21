<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class LodgeOfficer extends Model
{
    protected $fillable = [
        'slot_key',
        'title',
        'display_order',
        'person_id',
        'photo_path',
    ];

    public function photoUrl(): ?string
    {
        return $this->person_id && $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function person(): BelongsTo
    {
        return $this->belongsTo(Person::class);
    }
}

