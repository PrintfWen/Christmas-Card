<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReactionRequest;
use App\Models\ChristmasReaction;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReactionController extends Controller
{
    /**
     * Current reaction totals plus the reactions already sent by this visitor.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'visitor_token' => ['nullable', 'uuid'],
        ]);

        return response()->json($this->state($validated['visitor_token'] ?? null));
    }

    /**
     * Store one reaction type per anonymous visitor.
     */
    public function store(StoreReactionRequest $request): JsonResponse
    {
        $data = $request->validated();
        $alreadyReacted = false;

        try {
            $reaction = ChristmasReaction::query()->firstOrCreate([
                'reaction_type' => $data['reaction_type'],
                'visitor_token' => $data['visitor_token'],
            ]);

            $alreadyReacted = ! $reaction->wasRecentlyCreated;
        } catch (UniqueConstraintViolationException) {
            // Two identical requests raced; the database kept exactly one reaction.
            $alreadyReacted = true;
        }

        return response()->json(
            [
                'already_reacted' => $alreadyReacted,
                'message' => $alreadyReacted
                    ? 'You already sent this one — thank you!'
                    : 'Saved! Thanks for spreading a little Christmas love.',
                ...$this->state($data['visitor_token']),
            ],
            $alreadyReacted ? 200 : 201,
        );
    }

    /**
     * @return array{counts: array<string, int>, reacted: list<string>}
     */
    private function state(?string $visitorToken): array
    {
        $reacted = $visitorToken === null
            ? []
            : ChristmasReaction::query()
                ->where('visitor_token', $visitorToken)
                ->whereIn('reaction_type', ChristmasReaction::TYPES)
                ->pluck('reaction_type')
                ->all();

        return [
            'counts' => ChristmasReaction::countsByType(),
            'reacted' => array_values(array_intersect(ChristmasReaction::TYPES, $reacted)),
        ];
    }
}
