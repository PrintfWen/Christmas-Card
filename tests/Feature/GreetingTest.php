<?php

namespace Tests\Feature;

use App\Http\Controllers\GreetingController;
use App\Models\ChristmasMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class GreetingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validPayload(array $overrides = []): array
    {
        return [
            'visitor_name' => 'Wen',
            'message' => 'Merry Christmas! May your days be merry and bright.',
            'website' => '',
            'form_started_at' => Crypt::encryptString((string) now()->subSeconds(10)->getTimestamp()),
            ...$overrides,
        ];
    }

    public function test_guest_can_send_a_greeting_and_it_is_stored_unapproved(): void
    {
        $payload = $this->validPayload();

        $this->postJson('/greetings', $payload)
            ->assertCreated()
            ->assertExactJson(['message' => GreetingController::CONFIRMATION]);

        $this->assertDatabaseCount('christmas_messages', 1);
        $this->assertDatabaseHas('christmas_messages', [
            'visitor_name' => 'Wen',
            'message' => $payload['message'],
            'is_approved' => false,
        ]);

        // The greeting is kept privately and never published on the card.
        $this->get('/')->assertDontSee($payload['message'], false);
    }

    public function test_name_is_optional_and_blank_names_are_stored_as_null(): void
    {
        $this->postJson('/greetings', $this->validPayload(['visitor_name' => '   ']))
            ->assertCreated()
            ->assertJson(['message' => GreetingController::CONFIRMATION]);

        $this->assertDatabaseHas('christmas_messages', [
            'visitor_name' => null,
            'message' => 'Merry Christmas! May your days be merry and bright.',
        ]);
    }

    public function test_name_and_message_are_normalized_before_storage(): void
    {
        $this->postJson('/greetings', $this->validPayload([
            'visitor_name' => '  Wen   Ho  ',
            'message' => "  Merry   Christmas,\r\n\r\n\r\n\r\nWen!  ",
        ]))->assertCreated();

        $this->assertDatabaseHas('christmas_messages', [
            'visitor_name' => 'Wen Ho',
            'message' => "Merry Christmas,\n\nWen!",
        ]);
    }

    public function test_is_approved_cannot_be_set_through_the_request(): void
    {
        $this->postJson('/greetings', $this->validPayload(['is_approved' => true]))
            ->assertCreated();

        $message = ChristmasMessage::query()->sole();

        $this->assertFalse($message->is_approved);
    }

    public function test_message_is_required_and_must_be_at_least_two_characters(): void
    {
        $this->postJson('/greetings', $this->validPayload(['message' => '']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message' => 'Write a short Christmas greeting first.']);

        $this->postJson('/greetings', $this->validPayload(['message' => 'a']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message' => 'Your greeting needs at least 2 characters.']);

        $this->postJson('/greetings', $this->validPayload(['message' => '   ']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('message');

        $this->assertDatabaseCount('christmas_messages', 0);
    }

    public function test_message_must_contain_a_letter_or_number(): void
    {
        $this->postJson('/greetings', $this->validPayload(['message' => '!!! 🎄 !!!']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message' => 'Your greeting needs at least one letter or number.']);

        $this->assertDatabaseCount('christmas_messages', 0);
    }

    public function test_message_is_limited_to_280_characters(): void
    {
        $this->postJson('/greetings', $this->validPayload([
            'message' => str_repeat('a', 281),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message' => 'Please keep your greeting under 280 characters.']);

        $this->postJson('/greetings', $this->validPayload([
            'message' => str_repeat('a', 280),
        ]))->assertCreated();

        $this->assertDatabaseCount('christmas_messages', 1);
    }

    public function test_visitor_name_is_limited_to_50_characters(): void
    {
        $this->postJson('/greetings', $this->validPayload([
            'visitor_name' => str_repeat('n', 51),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['visitor_name' => 'Please keep your name under 50 characters.']);

        $this->postJson('/greetings', $this->validPayload([
            'visitor_name' => str_repeat('n', 50),
        ]))->assertCreated();
    }

    public function test_control_characters_are_rejected(): void
    {
        $this->postJson('/greetings', $this->validPayload([
            'message' => "Hello\x00there",
        ]))->assertUnprocessable()->assertJsonValidationErrors('message');

        $this->postJson('/greetings', $this->validPayload([
            'visitor_name' => "Wen\x07",
        ]))->assertUnprocessable()->assertJsonValidationErrors('visitor_name');

        $this->assertDatabaseCount('christmas_messages', 0);
    }

    public function test_links_are_rejected(): void
    {
        $messages = [
            'Come and see https://example.com for cheer!',
            'Visit www.example.com for Christmas magic.',
            'Find us at example.com for more.',
        ];

        foreach ($messages as $message) {
            $this->postJson('/greetings', $this->validPayload(['message' => $message]))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['message' => 'Please send warm words without links.']);
        }

        $this->assertDatabaseCount('christmas_messages', 0);
    }

    public function test_sending_too_fast_is_rejected(): void
    {
        $this->postJson('/greetings', $this->validPayload([
            'form_started_at' => Crypt::encryptString((string) now()->getTimestamp()),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['message' => 'Give it a second to settle, then send your greeting.']);

        $this->assertDatabaseCount('christmas_messages', 0);
    }

    public function test_expired_form_timestamp_is_rejected(): void
    {
        $this->postJson('/greetings', $this->validPayload([
            'form_started_at' => Crypt::encryptString((string) now()->subSeconds(86401)->getTimestamp()),
        ]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'form_started_at' => 'This greeting form has expired. Please refresh the page and try again.',
            ]);

        $this->assertDatabaseCount('christmas_messages', 0);
    }

    public function test_missing_or_tampered_form_timestamp_is_rejected(): void
    {
        $this->postJson('/greetings', $this->validPayload(['form_started_at' => 'not-an-encrypted-token']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('form_started_at');

        $payload = $this->validPayload();
        unset($payload['form_started_at']);

        $this->postJson('/greetings', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('form_started_at');

        $this->assertDatabaseCount('christmas_messages', 0);
    }

    public function test_honeypot_submissions_get_a_fake_success_without_being_stored(): void
    {
        $this->postJson('/greetings', $this->validPayload([
            'website' => 'https://spam.example',
            'message' => 'Buy cheap ornaments at https://spam.example',
        ]))
            ->assertCreated()
            ->assertExactJson(['message' => GreetingController::CONFIRMATION]);

        $this->assertDatabaseCount('christmas_messages', 0);
    }

    public function test_identical_greeting_cannot_be_sent_twice_in_a_row(): void
    {
        $payload = $this->validPayload();

        $this->postJson('/greetings', $payload)->assertCreated();

        $this->postJson('/greetings', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'message' => 'It looks like you just sent that greeting. Thank you — it is safely with us!',
            ]);

        $this->assertDatabaseCount('christmas_messages', 1);

        // A different greeting is accepted immediately.
        $this->postJson('/greetings', $this->validPayload([
            'message' => 'Wishing you a peaceful and happy New Year too!',
        ]))->assertCreated();

        $this->assertDatabaseCount('christmas_messages', 2);
    }

    public function test_duplicate_guard_expires_after_ten_minutes(): void
    {
        $payload = $this->validPayload();

        $this->postJson('/greetings', $payload)->assertCreated();

        $this->travel(11)->minutes();

        $this->postJson('/greetings', $payload)->assertCreated();

        $this->assertDatabaseCount('christmas_messages', 2);
    }

    public function test_greetings_are_throttled_after_five_attempts_per_ten_minutes(): void
    {
        for ($number = 1; $number <= 5; $number++) {
            $this->postJson('/greetings', $this->validPayload([
                'visitor_name' => null,
                'message' => "Merry Christmas number {$number}, with love!",
            ]))->assertCreated();
        }

        $this->postJson('/greetings', $this->validPayload([
            'visitor_name' => null,
            'message' => 'A sixth greeting that should be throttled.',
        ]))->assertStatus(429);

        $this->assertDatabaseCount('christmas_messages', 5);
    }

    public function test_markup_in_a_greeting_is_stored_as_plain_text_and_never_rendered(): void
    {
        $payload = '<script>alert("xss")</script> Merry Christmas & happy holidays!';

        $this->postJson('/greetings', $this->validPayload(['message' => $payload]))
            ->assertCreated();

        $this->assertDatabaseHas('christmas_messages', ['message' => $payload]);

        $response = $this->get('/');
        $response->assertOk();
        $response->assertDontSee('<script>alert("xss")</script>', false);
        $response->assertDontSee('alert("xss")', false);
    }
}
