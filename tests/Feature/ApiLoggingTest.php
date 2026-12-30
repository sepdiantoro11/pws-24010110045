<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ApiLoggingTest extends TestCase
{
    use RefreshDatabase;

    private string $logBasePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->logBasePath = storage_path('logs/api-test-'.uniqid().'.log');
        config(['logging.channels.api.path' => $this->logBasePath]);
        Log::forgetChannel('api');
    }

    protected function tearDown(): void
    {
        Log::forgetChannel('api');

        foreach (glob(str_replace('.log', '*.log', $this->logBasePath)) ?: [] as $file) {
            File::delete($file);
        }

        parent::tearDown();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function readLogEntries(): array
    {
        $files = glob(str_replace('.log', '*.log', $this->logBasePath)) ?: [];
        if ($files === []) {
            return [];
        }

        $lines = array_filter(explode("\n", trim((string) file_get_contents($files[0]))));

        return array_map(fn (string $line): array => json_decode($line, true) ?? [], $lines);
    }

    public function test_api_request_is_logged_as_json_with_request_id_and_redacted_secrets(): void
    {
        User::factory()->create([
            'email' => 'loguser@example.com',
            'password' => 'secret123',
            'role' => 'admin',
        ]);

        $loginResponse = $this->postJson('/api/auth/login', [
            'email' => 'loguser@example.com',
            'password' => 'secret123',
        ]);

        $loginResponse->assertOk();
        $requestId = $loginResponse->headers->get('X-Request-Id');
        $this->assertNotEmpty($requestId);

        $entries = $this->readLogEntries();
        $this->assertCount(1, $entries);

        $entry = $entries[0];
        $this->assertSame('INFO', $entry['level_name']);
        $this->assertSame('POST /api/auth/login 200', $entry['message']);
        $this->assertSame($requestId, $entry['extra']['request_id'] ?? null);
        $this->assertSame('[REDACTED]', $entry['context']['input']['password'] ?? null);
        $this->assertArrayNotHasKey('response', $entry['context']);
    }

    public function test_client_errors_and_missing_routes_are_logged_as_warning_with_case_insensitive_redaction(): void
    {
        $this->postJson('/api/auth/login', [
            'email' => 'loguser@example.com',
            'Password' => 'rahasia',
        ])->assertUnprocessable();

        $this->getJson('/api/provinces')->assertUnauthorized();
        $this->getJson('/api/endpoint-tidak-ada')->assertNotFound();

        $entries = $this->readLogEntries();
        $this->assertCount(3, $entries);

        $this->assertSame('WARNING', $entries[0]['level_name']);
        $this->assertSame('[REDACTED]', $entries[0]['context']['input']['Password'] ?? null);

        $this->assertSame('WARNING', $entries[1]['level_name']);
        $this->assertNull($entries[1]['context']['user_id']);
        $this->assertSame('Unauthenticated.', $entries[1]['context']['response']['message'] ?? null);

        $this->assertSame('WARNING', $entries[2]['level_name']);
        $this->assertSame('GET /api/endpoint-tidak-ada 404', $entries[2]['message']);
    }

    public function test_web_routes_are_not_logged_to_api_channel(): void
    {
        $this->get('/')->assertOk();

        $this->assertSame([], $this->readLogEntries());
    }
}
