<?php
// Request-contract coverage for the users domain list filters and filter options.
// Run from sdks/php: php tests/users.php
require __DIR__ . '/../src/Exceptions/SignalHouseException.php';
require __DIR__ . '/../src/Exceptions/ValidationException.php';
require __DIR__ . '/../src/HttpClient.php';
require __DIR__ . '/../src/Domains/Users.php';

use SignalHouse\SDK\Domains\Users;

/** Capture serialized requests without sending them; inherits the real query serialization. */
class UsersSpyClient extends \SignalHouse\SDK\HttpClient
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

$client = new UsersSpyClient();
$users = new Users($client, true);
$filters = ['groupIds' => ['G1', 'G2'], 'subgroupIds' => ['S1'], 'status' => ['active', 'inactive']];
$expected = '?groupIds=G1&groupIds=G2&subgroupIds=S1&status=active&status=inactive';

$users->admin->getUsers($filters);
[$url, $options] = end($client->calls);
check($url === "/user{$expected}" && $options['method'] === 'GET', "admin getUsers: {$url}");

$users->getUsers($filters);
check(end($client->calls)[0] === "/user{$expected}", 'getUsers');

$users->admin->getUsers(['email' => 'a@b.co']);
check(end($client->calls)[0] === '/user?email=a%40b.co', 'admin getUsers without filters is unchanged');

$users->admin->getUserFilterOptions(['search' => 'acme', 'limit' => 50]);
[$url, $options] = end($client->calls);
check($url === '/user/filter-options?search=acme&limit=50' && $options['method'] === 'GET', "getUserFilterOptions: {$url}");

$users->admin->getUserFilterOptions();
check(end($client->calls)[0] === '/user/filter-options', 'getUserFilterOptions without params');

echo "Users PHP contracts passed (getUsers filters, getUserFilterOptions)\n";
