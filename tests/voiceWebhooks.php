<?php
// Request-contract coverage for $sdk->voice->webhooks.
// Run from sdks/php after composer install: php tests/voiceWebhooks.php
require __DIR__ . '/../vendor/autoload.php';

use SignalHouse\SDK\Domains\Voice\Webhooks;
use SignalHouse\SDK\Exceptions\ValidationException;
use SignalHouse\SDK\HttpClient;
use SignalHouse\SDK\SignalHouseSDK;

/** Capture serialized requests without sending them; inherits the real query and validation rules. */
class VoiceWebhooksSpyClient extends HttpClient
{
    public array $calls = [];
    public function __construct() {}
    public function request(string $url, array $options = []): array
    {
        $this->calls[] = [$url, $options];
        return ['success' => true, 'data' => []];
    }
}

function check($condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}

function throwsValidation(callable $call): bool
{
    try {
        $call();
    } catch (ValidationException $error) {
        return true;
    }
    return false;
}

$id = '11111111-1111-4111-8111-111111111111';
$base = '/voice/api/v1/webhooks';

$sdk = new SignalHouseSDK(apiKey: 'x', baseUrl: 'https://example.invalid');
check($sdk->voice->webhooks instanceof Webhooks, 'reachable as $sdk->voice->webhooks');

// ---- Endpoints ----------------------------------------------------------------

$client = new VoiceWebhooksSpyClient();
$webhooks = new Webhooks($client, false);
$endpoint = ['name' => 'Call log', 'url' => 'https://hooks.example.com/voice', 'eventTypes' => ['call.completed', 'call.missed']];

$webhooks->createEndpoint($endpoint);
$webhooks->listEndpoints();
$webhooks->getEndpoint($id);
$webhooks->updateEndpoint($id, ['enabled' => false]);
$webhooks->rotateEndpointSecret($id);
$webhooks->deleteEndpoint($id, ['token' => 't', 'idempotencyKey' => 'k1']);

[$create, $list, $get, $update, $rotate, $delete] = $client->calls;

check($create[0] === "$base/endpoints" && $create[1]['method'] === 'POST' && $create[1]['body'] === $endpoint, 'create posts the endpoint');
check($list[0] === "$base/endpoints" && $list[1]['method'] === 'GET', 'list path');
check($get[0] === "$base/endpoints/$id" && $get[1]['method'] === 'GET', 'get');
check($update[0] === "$base/endpoints/$id" && $update[1]['method'] === 'PUT' && $update[1]['body'] === ['enabled' => false], 'update puts the changes');
check($rotate[0] === "$base/endpoints/$id/rotate-secret" && $rotate[1]['method'] === 'POST', 'rotate-secret path');
check(json_encode($rotate[1]['body']) === '{}', 'rotate-secret sends {}');
check($delete[0] === "$base/endpoints/$id" && $delete[1]['method'] === 'DELETE', 'delete');
check($delete[1]['token'] === 't' && $delete[1]['idempotencyKey'] === 'k1', 'per-call token and idempotency key pass through');

check(throwsValidation(fn() => $webhooks->getEndpoint('')), 'get requires an id');
check(throwsValidation(fn() => $webhooks->updateEndpoint('', ['enabled' => false])), 'update requires an id');
check(throwsValidation(fn() => $webhooks->deleteEndpoint('')), 'delete requires an id');
check(throwsValidation(fn() => $webhooks->rotateEndpointSecret('')), 'rotate requires an id');
check(count($client->calls) === 6, 'a missing parameter sends nothing');

// endpointData is a typed array parameter, so leaving it out fails before any request.
$typed = false;
try {
    $webhooks->createEndpoint(null);
} catch (TypeError $error) {
    $typed = true;
}
check($typed, 'create requires endpointData');

$encoded = new VoiceWebhooksSpyClient();
(new Webhooks($encoded, false))->getEndpoint('a/b');
check($encoded->calls[0][0] === "$base/endpoints/a%2Fb", 'endpoint ids are URL-encoded');

// ---- Deliveries ---------------------------------------------------------------

$client = new VoiceWebhooksSpyClient();
$webhooks = new Webhooks($client, false);

$webhooks->listDeliveries();
$webhooks->listDeliveries(['endpointId' => $id, 'eventId' => 'evt-1', 'page' => 2, 'limit' => 50]);
$webhooks->listDeliveries(['endpointId' => '', 'eventId' => '', 'limit' => 5]);

[$unfiltered, $filtered, $blank] = $client->calls;

check($unfiltered[0] === "$base/deliveries" && $unfiltered[1]['method'] === 'GET', 'listDeliveries without filters sends no query: ' . $unfiltered[0]);
check($filtered[0] === "$base/deliveries?endpoint_id=$id&event_id=evt-1&page=2&limit=50" && $filtered[1]['method'] === 'GET', 'listDeliveries sends snake_case filters: ' . $filtered[0]);
check($blank[0] === "$base/deliveries?limit=5", 'listDeliveries skips blank ids: ' . $blank[0]);

echo "voice webhooks: ok\n";
