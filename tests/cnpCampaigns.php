<?php
// Checks the method, path and query the customer CNP campaign list sends, and that a missing group fails before
// anything is sent. Run from sdks/php: php tests/cnpCampaigns.php
require __DIR__ . '/../src/Exceptions/SignalHouseException.php';
require __DIR__ . '/../src/Exceptions/ValidationException.php';
require __DIR__ . '/../src/HttpClient.php';
require __DIR__ . '/../src/Domains/Campaigns.php';

use SignalHouse\SDK\Domains\Campaigns;
use SignalHouse\SDK\Exceptions\ValidationException;

/** Records each request instead of sending it, with the real query serialization and validation inherited. */
class CnpCampaignsSpyClient extends \SignalHouse\SDK\HttpClient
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

$client = new CnpCampaignsSpyClient();
$campaigns = new Campaigns($client, $client, false);

$campaigns->getGroupCNPCampaigns('G0000001', 2, 50);
[$url, $options] = end($client->calls);
check($url === '/campaign/cnp/group/G0000001?page=2&limit=50' && $options['method'] === 'GET', "getGroupCNPCampaigns: {$url}");
check(!isset($options['body']), 'getGroupCNPCampaigns is a GET without a body');

$campaigns->getGroupCNPCampaigns('G/1');
check(end($client->calls)[0] === '/campaign/cnp/group/G%2F1', 'getGroupCNPCampaigns without paging');

$sent = count($client->calls);
try {
    $campaigns->getGroupCNPCampaigns('');
    throw new RuntimeException('groupId: no ValidationException');
} catch (ValidationException $error) {
    check($error->getMessage() === 'Missing required parameter: groupId', "groupId: {$error->getMessage()}");
}
check(count($client->calls) === $sent, 'a missing group sends nothing');

echo "CNP campaigns PHP contracts passed\n";
