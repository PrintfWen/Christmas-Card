<?php

namespace Tests\Feature;

use App\Models\ChristmasReaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class ReactionTest extends TestCase
{
    use RefreshDatabase;

    private function visitorToken(): string
    {
        return (string) Str::uuid();
    }

    public function test_state_returns_totals_and_this_visitors_reactions(): void
    {
        $visitor = $this->visitorToken();

        ChristmasReaction::factory()->create([
            'reaction_type' => ChristmasReaction::TYPE_LIKE,
            'visitor_token' => $visitor,
        ]);
        ChristmasReaction::factory()->create(['reaction_type' => ChristmasReaction::TYPE_LIKE]);
        ChristmasReaction::factory()->create([
            'reaction_type' => ChristmasReaction::TYPE_MERRY,
            'visitor_token' => $visitor,
        ]);

        $this->getJson('/reactions?visitor_token='.$visitor)
            ->assertOk()
            ->assertExactJson([
                'counts' => ['like' => 2, 'merry' => 1, 'love' => 0],
                'reacted' => ['like', 'merry'],
            ]);
    }

    public function test_state_without_a_token_returns_totals_and_no_personal_reactions(): void
    {
        ChristmasReaction::factory()->create(['reaction_type' => ChristmasReaction::TYPE_LOVE]);

        $this->getJson('/reactions')
            ->assertOk()
            ->assertExactJson([
                'counts' => ['like' => 0, 'merry' => 0, 'love' => 1],
                'reacted' => [],
            ]);
    }

    public function test_state_rejects_an_invalid_visitor_token(): void
    {
        $this->getJson('/reactions?visitor_token=not-a-uuid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('visitor_token');
    }

    public function test_visitor_can_add_each_reaction_once(): void
    {
        $visitor = $this->visitorToken();

        $this->postJson('/reactions', [
            'reaction_type' => 'like',
            'visitor_token' => $visitor,
        ])
            ->assertCreated()
            ->assertJson([
                'already_reacted' => false,
                'message' => 'Saved! Thanks for spreading a little Christmas love.',
                'counts' => ['like' => 1, 'merry' => 0, 'love' => 0],
                'reacted' => ['like'],
            ]);

        $this->postJson('/reactions', [
            'reaction_type' => 'merry',
            'visitor_token' => $visitor,
        ])->assertCreated();

        $this->postJson('/reactions', [
            'reaction_type' => 'love',
            'visitor_token' => $visitor,
        ])->assertCreated();

        $this->assertDatabaseCount('christmas_reactions', 3);
        $this->assertDatabaseHas('christmas_reactions', [
            'reaction_type' => 'like',
            'visitor_token' => $visitor,
        ]);
    }

    public function test_duplicate_reaction_is_not_counted_twice(): void
    {
        $visitor = $this->visitorToken();
        $payload = [
            'reaction_type' => 'like',
            'visitor_token' => $visitor,
        ];

        $this->postJson('/reactions', $payload)->assertCreated();

        $this->postJson('/reactions', $payload)
            ->assertOk()
            ->assertJson([
                'already_reacted' => true,
                'message' => 'You already sent this one — thank you!',
                'counts' => ['like' => 1, 'merry' => 0, 'love' => 0],
                'reacted' => ['like'],
            ]);

        $this->assertDatabaseCount('christmas_reactions', 1);
    }

    public function test_different_visitors_can_send_the_same_reaction(): void
    {
        $first = $this->visitorToken();
        $second = $this->visitorToken();

        $this->postJson('/reactions', ['reaction_type' => 'merry', 'visitor_token' => $first])
            ->assertCreated();
        $this->postJson('/reactions', ['reaction_type' => 'merry', 'visitor_token' => $second])
            ->assertCreated()
            ->assertJson([
                'already_reacted' => false,
                'counts' => ['like' => 0, 'merry' => 2, 'love' => 0],
            ]);

        $this->assertDatabaseCount('christmas_reactions', 2);
    }

    public function test_invalid_reaction_type_is_rejected(): void
    {
        $this->postJson('/reactions', [
            'reaction_type' => 'grinch',
            'visitor_token' => $this->visitorToken(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reaction_type');

        $this->assertDatabaseCount('christmas_reactions', 0);
    }

    public function test_visitor_token_is_required_and_must_be_a_uuid(): void
    {
        $this->postJson('/reactions', ['reaction_type' => 'like'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('visitor_token');

        $this->postJson('/reactions', [
            'reaction_type' => 'like',
            'visitor_token' => '12345',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('visitor_token');

        $this->assertDatabaseCount('christmas_reactions', 0);
    }

    public function test_reactions_are_throttled_per_visitor_token(): void
    {
        $visitor = $this->visitorToken();

        // One visitor may only ever create three reactions; repeated requests still
        // count against the limiter, so the 13th request in a minute is blocked.
        for ($attempt = 1; $attempt <= 12; $attempt++) {
            $response = $this->postJson('/reactions', [
                'reaction_type' => 'like',
                'visitor_token' => $visitor,
            ]);

            $this->assertContains($response->status(), [200, 201]);
        }

        $this->postJson('/reactions', [
            'reaction_type' => 'like',
            'visitor_token' => $visitor,
        ])->assertStatus(429);

        $this->assertDatabaseCount('christmas_reactions', 1);
    }
}
