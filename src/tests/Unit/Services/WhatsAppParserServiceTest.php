<?php

namespace Tests\Unit\Services;

use App\Models\Persona;
use App\Services\WhatsAppParserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WhatsAppParserServiceTest extends TestCase
{
    use RefreshDatabase;

    private WhatsAppParserService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WhatsAppParserService();
    }

    public function test_parse_txt_export_extracts_messages(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "12/25/2023, 10:30 AM - John Doe: Hello world
12/25/2023, 10:31 AM - Other Person: Hi there
12/25/2023, 10:32 AM - John Doe: How are you?";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertCount(2, $result);
        $this->assertEquals('Hello world', $result[0]['text']);
    }

    public function test_parse_txt_export_filters_system_messages(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "12/25/2023, 10:30 AM - John Doe: Hello
12/25/2023, 10:31 AM - John Doe: <media omitted>
12/25/2023, 10:32 AM - John Doe: This message was deleted
12/25/2023, 10:33 AM - John Doe: Regular message";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertCount(2, $result);
    }

    public function test_parse_txt_export_filters_encryption_notice(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "Messages and calls are end-to-end encrypted. Nothing to see here.
12/25/2023, 10:30 AM - John Doe: Real message";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertCount(1, $result);
    }

    public function test_parse_txt_export_handles_different_date_formats(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "25.12.2023, 10:30 - John Doe: Dot format
25-12-2023, 10:30 - John Doe: Dash format
12/25/2023, 10:30 AM - John Doe: Slash format";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertCount(3, $result);
    }

    public function test_parse_txt_export_handles_12_and_24_hour_time(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "12/25/2023, 10:30 AM - John Doe: Morning
12/25/2023, 2:30 PM - John Doe: Afternoon
12/25/2023, 14:30 - John Doe: 24 hour";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertCount(3, $result);
    }

    public function test_parse_txt_export_handles_missing_seconds(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "12/25/2023, 10:30 - John Doe: No seconds
12/25/2023, 10:30:45 - John Doe: With seconds";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertCount(2, $result);
    }

    public function test_parse_json_export_extracts_messages(): void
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
                    'from' => 'John Doe',
                    'text' => 'Hello from JSON',
                    'date' => '2023-12-25T10:30:00',
                ],
                [
                    'from' => 'Other Person',
                    'text' => 'Not from persona',
                    'date' => '2023-12-25T10:31:00',
                ],
            ]
        ]);

        $result = $this->service->parseJsonExport($json, $persona);

        $this->assertCount(1, $result);
        $this->assertEquals('Hello from JSON', $result[0]['text']);
    }

    public function test_parse_json_export_filters_media(): void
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
                    'from' => 'John Doe',
                    'text' => 'Regular message',
                    'date' => '2023-12-25T10:30:00',
                ],
                [
                    'from' => 'John Doe',
                    'text' => null,
                    'file' => 'photo.jpg',
                    'date' => '2023-12-25T10:31:00',
                ],
            ]
        ]);

        $result = $this->service->parseJsonExport($json, $persona);

        $this->assertCount(1, $result);
    }

    public function test_parse_json_export_filters_calls(): void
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
                    'from' => 'John Doe',
                    'text' => 'Missed voice call',
                    'date' => '2023-12-25T10:30:00',
                ],
                [
                    'from' => 'John Doe',
                    'text' => 'Regular message',
                    'date' => '2023-12-25T10:31:00',
                ],
            ]
        ]);

        $result = $this->service->parseJsonExport($json, $persona);

        $this->assertCount(1, $result);
    }

    public function test_parse_txt_export_returns_whatsapp_platform(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "12/25/2023, 10:30 AM - John Doe: Test message";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertEquals('whatsapp', $result[0]['platform']);
    }

    public function test_parse_txt_export_filters_group_events(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "12/25/2023, 10:30 AM - John Doe created this group
12/25/2023, 10:31 AM - John Doe added you to the group
12/25/2023, 10:32 AM - John Doe: Regular message";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertCount(1, $result);
    }

    public function test_parse_txt_handles_emojis(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "12/25/2023, 10:30 AM - John Doe: Hello 😊❤️🔥";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertStringContainsString('😊', $result[0]['text']);
    }

    public function test_parse_txt_handles_multiline_messages(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'John Doe',
            'deceased_display_name' => 'John Doe',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $content = "12/25/2023, 10:30 AM - John Doe: Line one
Line two
Line three";

        $result = $this->service->parseTxtExport($content, $persona);

        $this->assertCount(1, $result);
        $this->assertStringContainsString('Line one', $result[0]['text']);
    }
}