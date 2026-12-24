<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChristmasReaction extends Model
{
    /** @use HasFactory<\Database\Factories\ChristmasReactionFactory> */
    use HasFactory;

    public const TYPE_LIKE = 'like';

    public const TYPE_MERRY = 'merry';

    public const TYPE_LOVE = 'love';

    /**
     * The reactions available on the Christmas card, in display order.
     *
     * @var list<string>
     */
    public const TYPES = [
        self::TYPE_LIKE,
        self::TYPE_MERRY,
        self::TYPE_LOVE,
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'reaction_type',
        'visitor_token',
    ];

    /**
     * Total reactions for every supported type, including types with zero reactions.
     *
     * @return array<string, int>
     */
    public static function countsByType(): array
    {
        $totals = static::query()
            ->selectRaw('reaction_type, COUNT(*) as total')
            ->groupBy('reaction_type')
            ->pluck('total', 'reaction_type');

        $counts = [];

        foreach (self::TYPES as $type) {
            $counts[$type] = (int) $totals->get($type, 0);
        }

        return $counts;
    }
}
