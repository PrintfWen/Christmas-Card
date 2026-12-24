<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChristmasMessage extends Model
{
    /** @use HasFactory<\Database\Factories\ChristmasMessageFactory> */
    use HasFactory;

    /**
     * Only visitor-provided fields are mass assignable. Moderation status is
     * controlled by the database default / moderators, never by request data.
     *
     * @var list<string>
     */
    protected $fillable = [
        'visitor_name',
        'message',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_approved' => 'boolean',
        ];
    }
}
