<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Log;
use Monolog\Formatter\JsonFormatter;

abstract class TestCase extends BaseTestCase
{
    /** @var list<string> */
    private array $capturedLogPaths = [];

    protected function tearDown(): void
    {
        foreach ($this->capturedLogPaths as $path) {
            Log::forgetChannel(pathinfo($path, PATHINFO_FILENAME));
            @unlink($path);
        }

        parent::tearDown();
    }

    /** Arahkan channel log ke file sementara agar bisa diperiksa. */
    protected function captureLog(string $channel): string
    {
        $path = storage_path("logs/test-{$channel}.log");
        @unlink($path);

        config(["logging.channels.{$channel}" => [
            'driver' => 'single',
            'path' => $path,
            'formatter' => JsonFormatter::class,
        ]]);
        Log::forgetChannel($channel);

        $this->capturedLogPaths[] = $path;

        return $path;
    }

    /**
     * Baca file log JSON menjadi array, satu elemen per baris.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function logLines(string $path): array
    {
        if (! is_file($path)) {
            return [];
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        return array_map(fn (string $line): array => json_decode($line, true) ?? [], $lines);
    }
}
