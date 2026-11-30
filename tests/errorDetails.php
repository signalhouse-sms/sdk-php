<?php
// Error responses expose the API body's details field without changing error.
// Run from sdks/php after composer install: php tests/errorDetails.php
require __DIR__ . '/../vendor/autoload.php';

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use SignalHouse\SDK\HttpClient;

function check($condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

/** Send one request through the real HttpClient with Guzzle answering the given status and body. */
function respond(int $status, string $body): array
{
    $http = new HttpClient('https://example.invalid', 'test');
    $handler = HandlerStack::create(new MockHandler([new Response($status, [], $body)]));
    (new ReflectionProperty(HttpClient::class, 'client'))->setValue($http, new Client(['handler' => $handler, 'http_errors' => false]));
    return $http->request('/x', ['method' => 'GET']);
}

$body429 = '{"error":"Connector cap exceeded","details":{"code":"CONNECTOR_CAP_EXCEEDED","cap":"hourly","limit":100,"retryAfterSeconds":1800}}';
$res = respond(429, $body429);
check($res['success'] === false && $res['status'] === 429, '429 envelope');
check($res['error'] === json_decode($body429, true), '429 error is the unchanged body');
check($res['details']['code'] === 'CONNECTOR_CAP_EXCEEDED', '429 details.code');
check($res['details']['retryAfterSeconds'] === 1800, '429 details.retryAfterSeconds');

$res = respond(503, '{"error":"Cap check unavailable","details":{"code":"CONNECTOR_CAP_UNAVAILABLE","retryAfterSeconds":30}}');
check($res['status'] === 503, '503 status');
check($res['details']['code'] === 'CONNECTOR_CAP_UNAVAILABLE', '503 details.code');
check($res['details']['retryAfterSeconds'] === 30, '503 details.retryAfterSeconds');

$res = respond(400, '{"error":"Bad thing"}');
check($res['error'] === ['error' => 'Bad thing'], 'no-details error unchanged');
check(!array_key_exists('details', $res), 'details absent when the body has none');

echo "Error details PHP contract passed\n";
