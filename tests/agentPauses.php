<?php
// Request-contract coverage for the expected subgroup on the agent pause and resume calls.
// Run from sdks/php: php tests/agentPauses.php
require __DIR__ . '/../src/Exceptions/SignalHouseException.php';
require __DIR__ . '/../src/Exceptions/ValidationException.php';
require __DIR__ . '/../src/HttpClient.php';
require __DIR__ . '/../src/Domains/Agents.php';

use SignalHouse\SDK\Domains\Agents;

/** Capture serialized requests without sending them; inherits the real query serialization. */
class AgentPausesSpyClient extends \SignalHouse\SDK\HttpClient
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

$client = new AgentPausesSpyClient();
$agents = new Agents($client, false);
$conversation = ['sms', '14195550100', '19185550111'];
$path = '/agent/pauses/sms/14195550100/19185550111';

$agents->resumeAgentConversation(...$conversation, expectedSubgroupId: 'S0000001');
check(end($client->calls) === ["{$path}?expectedSubgroupId=S0000001", ['method' => 'DELETE']], 'resume sends it in the query');

$agents->resumeAgentConversation('sms', '14195550100', '19185550111', ['token' => 't']);
check(end($client->calls) === [$path, ['method' => 'DELETE', 'token' => 't']], 'resume without it is unchanged');

$agents->resumeAgentConversation(...$conversation, expectedSubgroupId: '');
check(end($client->calls)[0] === "{$path}?expectedSubgroupId=", 'resume sends an empty one, so the API refuses it');

$pauseData = ['reason' => 'human_reply', 'expectedSubgroupId' => 'S0000001'];
$agents->pauseAgentConversation(...$conversation, pauseData: $pauseData);
check(end($client->calls) === [$path, ['method' => 'PUT', 'body' => $pauseData]], 'pause sends it in the body');

$agents->pauseAgentConversation(...$conversation);
[$url, $options] = end($client->calls);
check($url === $path && json_encode($options['body']) === '{}', 'pause without it is unchanged');

echo "Agent pauses PHP contracts passed (pauseAgentConversation, resumeAgentConversation expected subgroup)\n";
