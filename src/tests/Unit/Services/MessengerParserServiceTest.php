<?php

namespace Tests\Unit\Services;

use App\Models\Persona;
use App\Services\MessengerParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MessengerParserServiceTest extends TestCase
{
    use RefreshDatabase;

    private MessengerParserService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new MessengerParserService();
    }

    public function test_parse_throws_on_invalid_json(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid Messenger JSON format');

        $this->service->parse('not valid json', $persona);
    }

    public function test_parse_extracts_messages_from_sender(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $json = json_encode([
            'messages' => [
                [
                    'sender_name' => 'John Doe',
                    'content' => 'Hello from John',
                    'timestamp_ms' => 1700000000000,
                ],
                [
                    'sender_name' => 'Other Person',
                    'content' => 'Message from other',
                    'timestamp_ms' => 1700000001000,
                ],
            ]
        ]);

        $result = $this->service->parse($json, $persona);

        $this->assertCount(1, $result);
        $this->assertEquals('Hello from John', $result[0]['text']);
    }

    public function test_parse_filters_out_reactions(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $json = json_encode([
            'messages' => [
                [
                    'sender_name' => 'John Doe',
                    'content' => '❤️ reacted to message',
                    'timestamp_ms' => 1700000000000,
                ],
                [
                    'sender_name' => 'John Doe',
                    'content' => 'Regular message',
                    'timestamp_ms' => 1700000001000,
                ],
            ]
        ]);

        $result = $this->service->parse($json, $persona);

        $this->assertCount(1, $result);
        $this->assertEquals('Regular message', $result[0]['text']);
    }

    public function test_parse_filters_system_messages(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $json = json_encode([
            'messages' => [
                [
                    'sender_name' => 'John Doe',
                    'content' => 'John set the nickname for group',
                    'timestamp_ms' => 1700000000000,
                ],
                [
                    'sender_name' => 'John Doe',
                    'content' => 'John changed the theme',
                    'timestamp_ms' => 1700000001000,
                ],
            ]
        ]);

        $result = $this->service->parse($json, $persona);

        $this->assertEmpty($result);
    }

    public function test_parse_handles_empty_messages(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $json = json_encode(['messages' => []]);

        $result = $this->service->parse($json, $persona);

        $this->assertEmpty($result);
    }

    public function test_parse_sorts_by_timestamp(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $json = json_encode([
            'messages' => [
                [
                    'sender_name' => 'John Doe',
                    'content' => 'Third message',
                    'timestamp_ms' => 1700000003000,
                ],
                [
                    'sender_name' => 'John Doe',
                    'content' => 'First message',
                    'timestamp_ms' => 1700000001000,
                ],
                [
                    'sender_name' => 'John Doe',
                    'content' => 'Second message',
                    'timestamp_ms' => 1700000002000,
                ],
            ]
        ]);

        $result = $this->service->parse($json, $persona);

        $this->assertEquals('First message', $result[0]['text']);
        $this->assertEquals('Second message', $result[1]['text']);
        $this->assertEquals('Third message', $result[2]['text']);
    }

    public function test_parse_adds_platform_metadata(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $json = json_encode([
            'messages' => [
                [
                    'sender_name' => 'John Doe',
                    'content' => 'Test',
                    'timestamp_ms' => 1700000000000,
                ],
            ]
        ]);

        $result = $this->service->parse($json, $persona);

        $this->assertEquals('messenger', $result[0]['platform']);
    }

    public function test_parse_handles_unicode_content(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $json = json_encode([
            'messages' => [
                [
                    'sender_name' => 'John Doe',
                    'content' => 'Hello 😊 ❤️',
                    'timestamp_ms' => 1700000000000,
                ],
            ]
        ]);

        $result = $this->service->parse($json, $persona);

        $this->assertStringContainsString('Hello', $result[0]['text']);
        $this->assertStringContainsString('😊', $result[0]['text']);
    }

    public function test_parse_filters_empty_content(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $json = json_encode([
            'messages' => [
                [
                    'sender_name' => 'John Doe',
                    'content' => '   ',
                    'timestamp_ms' => 1700000000000,
                ],
                [
                    'sender_name' => 'John Doe',
                    'content' => 'Valid message',
                    'timestamp_ms' => 1700000001000,
                ],
            ]
        ]);

        $result = $this->service->parse($json, $persona);

        $this->assertCount(1, $result);
    }
}