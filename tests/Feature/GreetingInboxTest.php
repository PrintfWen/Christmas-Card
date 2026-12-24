<?php

namespace Tests\Feature;

use App\Models\ChristmasMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GreetingInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_greeting_inbox_requires_basic_authentication(): void
    {
        putenv('GREETING_INBOX_USER=inbox');
        putenv('GREETING_INBOX_PASSWORD=secret');
        $_ENV['GREETING_INBOX_USER'] = 'inbox';
        $_ENV['GREETING_INBOX_PASSWORD'] = 'secret';
        $_SERVER['GREETING_INBOX_USER'] = 'inbox';
        $_SERVER['GREETING_INBOX_PASSWORD'] = 'secret';

        $response = $this->get('/greetings');

        $response->assertUnauthorized();
        $response->assertHeader('WWW-Authenticate');
    }

    public function test_authorized_owner_can_read_saved_greetings(): void
    {
        putenv('GREETING_INBOX_USER=inbox');
        putenv('GREETING_INBOX_PASSWORD=secret');
        $_ENV['GREETING_INBOX_USER'] = 'inbox';
        $_ENV['GREETING_INBOX_PASSWORD'] = 'secret';
        $_SERVER['GREETING_INBOX_USER'] = 'inbox';
        $_SERVER['GREETING_INBOX_PASSWORD'] = 'secret';

        ChristmasMessage::query()->create([
            'visitor_name' => 'Maria',
            'message' => 'Merry Christmas!',
        ]);

        $response = $this->call('GET', '/greetings', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Basic '.base64_encode('inbox:secret'),
        ]);

        $response->assertOk();
        $response->assertSee('Maria');
        $response->assertSee('Merry Christmas!');
    }
}
