<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsTest extends TestCase
{
    public function test_register_preflight_allows_the_production_frontend(): void
    {
        $response = $this->call('OPTIONS', '/api/v1/register', [], [], [], [
            'HTTP_ORIGIN' => 'https://sunuhotel.mannakyaw.com',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'content-type,accept',
        ]);

        $response->assertNoContent();
        $this->assertSame(
            'https://sunuhotel.mannakyaw.com',
            $response->headers->get('Access-Control-Allow-Origin'),
        );
        $this->assertSame('POST', $response->headers->get('Access-Control-Allow-Methods'));
    }

    public function test_register_error_responses_still_carry_the_cors_header(): void
    {
        $response = $this->postJson('/api/v1/register', [], [
            'Origin' => 'https://sunuhotel.mannakyaw.com',
        ]);

        // Validation fails on an empty payload, but the browser must still be
        // able to read that 422 payload instead of reporting a CORS failure.
        $response->assertUnprocessable();
        $this->assertSame(
            'https://sunuhotel.mannakyaw.com',
            $response->headers->get('Access-Control-Allow-Origin'),
        );
    }
}
