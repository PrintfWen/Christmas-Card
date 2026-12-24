<?php

namespace Tests\Feature;

use App\Http\Controllers\GreetingController;
use App\Models\ChristmasMessage;
use App\Models\ChristmasReaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class ChristmasCardTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Pull the configuration object handed to the Alpine component and decode it
     * the same way the browser does through Js::from().
     *
     * @return array<string, mixed>
     */
    private function cardConfig(string $html): array
    {
        $this->assertMatchesRegularExpression(
            '/x-data="christmasCard\(JSON\.parse\(\'(.*?)\'\)\)"/s',
            $html,
        );

        preg_match('/x-data="christmasCard\(JSON\.parse\(\'(.*?)\'\)\)"/s', $html, $matches);

        // Js::from() emits a single-quoted JS string literal around the JSON, with
        // backslash, slash, quote and unicode escapes. Undo that layer first.
        $json = (string) preg_replace_callback(
            '/\\\\(u[0-9a-fA-F]{4}|.)/s',
            static fn (array $match): string => $match[1][0] === 'u'
                ? mb_chr((int) hexdec(substr($match[1], 1)), 'UTF-8')
                : match ($match[1]) {
                    'n' => "\n",
                    'r' => "\r",
                    't' => "\t",
                    default => $match[1],
                },
            $matches[1],
        );

        return json_decode($json, true, flags: JSON_THROW_ON_ERROR);
    }

    public function test_card_renders_the_required_copy_and_controls(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewIs('christmas-card');

        // Signature, headline and helper copy.
        $response->assertSee("print('wen')", false);
        $response->assertSee('aria-label="Merry Christmas!"', false);
        $response->assertSee('Send a greeting');
        $response->assertSee('Send My Greeting');
        $response->assertSee(GreetingController::CONFIRMATION);

        // The supporting paragraph is wrapped with emphasis spans, so compare its
        // rendered text rather than the raw markup.
        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/<p class="deck">(.*?)<\/p>/s', $html);
        preg_match('/<p class="deck">(.*?)<\/p>/s', $html, $deck);

        $deckText = trim((string) preg_replace('/\s+/u', ' ', strip_tags($deck[1])));

        $this->assertSame(
            'Pahingi naman ng Graham Cake at Salad niyo.',
            $deckText,
        );

        // Reaction prompt and labels.
        $response->assertSee('Did this make you smile?');
        $response->assertSee('Leave a little Christmas love!');
        $response->assertSee('❤️', false);
        $response->assertSee('🎄', false);
        $response->assertSee('✨', false);
        $response->assertSee('Merry Christmas!');
        $response->assertSee('Love it!');

        // Jingle Bells track, with no autoplay attribute and no autoplay call in the markup.
        $response->assertSee('Jingle Bells');
        $response->assertSee('audio/jingle-bells.mp3', false);
        $response->assertDontSee('autoplay', false);
    }

    public function test_card_shows_reaction_totals_from_the_database(): void
    {
        ChristmasReaction::factory()->count(2)->create(['reaction_type' => ChristmasReaction::TYPE_LIKE]);
        ChristmasReaction::factory()->create(['reaction_type' => ChristmasReaction::TYPE_MERRY]);
        ChristmasReaction::factory()->create(['reaction_type' => ChristmasReaction::TYPE_LOVE]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertViewHas('reactionCounts', [
            'like' => 2,
            'merry' => 1,
            'love' => 1,
        ]);
        $response->assertSee('Like — 2 reactions');
        $response->assertSee('Merry Christmas — 1 reaction');
        $response->assertSee('Love it — 1 reaction');
    }

    public function test_card_provides_an_encrypted_form_timestamp_and_endpoints(): void
    {
        $response = $this->get('/');

        $response->assertOk();

        $config = $this->cardConfig((string) $response->getContent());

        $this->assertSame(['like' => 0, 'merry' => 0, 'love' => 0], $config['counts']);
        $this->assertSame(GreetingController::CONFIRMATION, $config['confirmation']);
        $this->assertSame([
            'state' => route('reactions.index'),
            'reactions' => route('reactions.store'),
            'greetings' => route('greetings.store'),
        ], $config['endpoints']);

        // The timestamp is encrypted: the browser never sees the raw start time.
        $startedAt = (string) $config['startedAt'];
        $this->assertNotSame('', $startedAt);
        $this->assertMatchesRegularExpression('/^\d+$/', Crypt::decryptString($startedAt));
    }

    public function test_stored_greetings_are_never_rendered_publicly_on_the_card(): void
    {
        $message = 'Private note for Wen — <script>alert("xss")</script>';

        ChristmasMessage::factory()->create([
            'visitor_name' => 'Secret Santa',
            'message' => $message,
            'is_approved' => true,
        ]);

        $response = $this->get('/');

        $response->assertOk();
        $response->assertDontSee('Secret Santa');
        $response->assertDontSee('Private note for Wen', false);
        $response->assertDontSee('alert("xss")', false);
    }
}
