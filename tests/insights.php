<?php
// Request-contract coverage for the insights namespace.
// Run from sdks/php: php tests/insights.php
require __DIR__ . '/../src/Exceptions/SignalHouseException.php';
require __DIR__ . '/../src/Exceptions/ValidationException.php';
require __DIR__ . '/../src/HttpClient.php';
require __DIR__ . '/../src/Domains/Insights.php';

use SignalHouse\SDK\Domains\Insights;
use SignalHouse\SDK\Exceptions\ValidationException;

/** Capture serialized requests without sending them; inherits the real query and validation helpers. */
class InsightsSpyClient extends \SignalHouse\SDK\HttpClient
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

function throws(string $class, callable $call): bool
{
    try {
        $call();
    } catch (\Throwable $error) {
        return $error instanceof $class;
    }
    return false;
}

$client = new InsightsSpyClient();
$insights = new Insights($client, false);

$insights->getInsightReport(['groupId' => 'G0000001', 'level' => 'campaign', 'id' => 'CABC123', 'windowDays' => 30], ['token' => 'session']);
[$url, $options] = end($client->calls);
check($url === '/insights?groupId=G0000001&level=campaign&id=CABC123&windowDays=30', 'getInsightReport url');
check($options['method'] === 'GET' && $options['token'] === 'session', 'getInsightReport options');
$insights->getInsightReport(['groupId' => 'G0000001', 'level' => 'account']);
check(end($client->calls)[0] === '/insights?groupId=G0000001&level=account', 'getInsightReport leaves out what is not given');
$insights->getInsightReport(['groupId' => 'G0000001', 'level' => 'account', 'windowDays' => 7, 'startDate' => '2026-12-01', 'endDate' => '2026-12-07', 'dateBounds' => 'day']);
check(end($client->calls)[0] === '/insights?groupId=G0000001&level=account&windowDays=7&startDate=2026-12-01&endDate=2026-12-07&dateBounds=day', 'getInsightReport sends the dates and dateBounds');
$count = count($client->calls);
check(throws(ValidationException::class, fn () => $insights->getInsightReport(['groupId' => 'G0000001'])), 'getInsightReport requires level');
check(count($client->calls) === $count, 'getInsightReport sends nothing without level');

$insights->getReplyInsights([
    'groupId' => 'G0000001',
    'startDate' => '2026-12-01',
    'endDate' => '2026-12-07',
    'dateBounds' => 'exact',
    'subgroupId' => 'S0000001',
    'brandId' => 'BABC123',
    'campaignId' => ['CABC123', 'CDEF456'],
    'phoneNumber' => '+15555550100',
    'carrier' => ['AT&T Wireless', 'Carrier, Inc.'],
    'channel' => ['tenDLC', 'tollFree'],
    'region' => 'US',
], ['token' => 'session']);
[$url, $options] = end($client->calls);
check($url === '/insights/replies?groupId=G0000001&startDate=2026-12-01&endDate=2026-12-07&dateBounds=exact'
    . '&subgroupId=S0000001&brandId=BABC123&campaignId=CABC123&campaignId=CDEF456&phoneNumber=%2B15555550100'
    . '&carrier=AT%26T+Wireless&carrier=Carrier%2C+Inc.&channel=tenDLC&channel=tollFree&region=US', 'getReplyInsights url');
check($options['method'] === 'GET' && $options['token'] === 'session', 'getReplyInsights options');

$insights->getMessageInsight(['groupId' => 'G0000001', 'id' => '6750f1c2a1b2c3d4e5f60718']);
[$url, $options] = end($client->calls);
check($url === '/insights/message?groupId=G0000001&id=6750f1c2a1b2c3d4e5f60718' && $options['method'] === 'GET', 'getMessageInsight');
$count = count($client->calls);
check(throws(ValidationException::class, fn () => $insights->getMessageInsight(['groupId' => 'G0000001', 'id' => ''])), 'getMessageInsight requires id');
check(count($client->calls) === $count, 'getMessageInsight sends nothing without id');

$insights->getVoiceInsights([
    'groupId' => 'G0000001',
    'startDate' => '2026-12-08',
    'endDate' => '2026-12-14',
    'previousStartDate' => '2026-12-01',
    'previousEndDate' => '2026-12-07',
    'direction' => 'OUTBOUND',
    'callSource' => 'AI_VOICE',
    'subgroupId' => 'S0000001',
    'number' => '+15555550100',
    'carrier' => 'AT&T Wireless',
], ['token' => 'session']);
[$url, $options] = end($client->calls);
check($url === '/insights/voice?groupId=G0000001&startDate=2026-12-08&endDate=2026-12-14&previousStartDate=2026-12-01'
    . '&previousEndDate=2026-12-07&direction=OUTBOUND&callSource=AI_VOICE&subgroupId=S0000001'
    . '&number=%2B15555550100&carrier=AT%26T+Wireless', 'getVoiceInsights url');
check($options['method'] === 'GET' && $options['token'] === 'session', 'getVoiceInsights options');

echo "Insights PHP contracts passed (getInsightReport, getReplyInsights, getMessageInsight, getVoiceInsights, validation)\n";
