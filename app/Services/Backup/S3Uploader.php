<?php

namespace App\Services\Backup;

use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Minimalen S3 PUT (AWS Signature V4, path-style). Brez AWS SDK, da ostane paket majhen.
 * Deluje tudi s S3-združljivimi storitvami (Backblaze B2, Wasabi, Hetzner ...).
 */
class S3Uploader
{
    public function __construct(private array $config) {}

    public function put(string $localPath, string $key): void
    {
        $endpoint = rtrim($this->config['endpoint'], '/');
        $host = parse_url($endpoint, PHP_URL_HOST);
        $path = '/'.$this->config['bucket'].'/'.implode('/', array_map('rawurlencode', explode('/', ltrim($key, '/'))));

        $body = file_get_contents($localPath);
        $hash = hash('sha256', $body);
        $now = gmdate('Ymd\THis\Z');
        $date = substr($now, 0, 8);
        $region = $this->config['region'];
        $scope = "{$date}/{$region}/s3/aws4_request";

        $canonical = implode("\n", [
            'PUT', $path, '',
            "host:{$host}", "x-amz-content-sha256:{$hash}", "x-amz-date:{$now}", '',
            'host;x-amz-content-sha256;x-amz-date', $hash,
        ]);
        $toSign = implode("\n", ['AWS4-HMAC-SHA256', $now, $scope, hash('sha256', $canonical)]);

        $k = hash_hmac('sha256', $date, 'AWS4'.$this->config['secret'], true);
        $k = hash_hmac('sha256', $region, $k, true);
        $k = hash_hmac('sha256', 's3', $k, true);
        $k = hash_hmac('sha256', 'aws4_request', $k, true);
        $signature = hash_hmac('sha256', $toSign, $k);

        $response = Http::timeout(120)
            ->withHeaders([
                'x-amz-content-sha256' => $hash,
                'x-amz-date' => $now,
                'Authorization' => "AWS4-HMAC-SHA256 Credential={$this->config['key']}/{$scope}, SignedHeaders=host;x-amz-content-sha256;x-amz-date, Signature={$signature}",
            ])
            ->withBody($body, 'application/zip')
            ->put($endpoint.$path);

        if (! $response->successful()) {
            throw new RuntimeException('S3 nalaganje ni uspelo: HTTP '.$response->status().' '.mb_substr($response->body(), 0, 300));
        }
    }
}
