<?php

namespace SignalHouse\SDK\Domains\Voice;

use SignalHouse\SDK\Exceptions\ValidationException;
use SignalHouse\SDK\HttpClient;

/**
 * Voice Webhooks — the endpoints the Voice service sends call, recording and
 * conference events to. Events cover every call on the account, however the
 * number is routed (softphone, forwarding, call flows, programmable call
 * control). Each delivery is signed exactly like the messaging API's webhooks
 * (X-SignalHouse-Signature-V1: HMAC-SHA256 over "<timestamp>.<raw body>", keyed
 * with the endpoint's signing secret), so the same verifier checks it. Calls the
 * Voice service mounted under /voice. Accessed via $sdk->voice->webhooks.
 *
 * endpointData (camelCase keys):
 *  - 'name' => string: a label, 1–255 characters.
 *  - 'url' => string: where to send events, a public http(s) URL.
 *  - 'failoverUrl' => ?string: tried when url doesn't accept an event; a
 *    delivery there counts as delivered. Optional.
 *  - 'eventTypes' => string[]: the events to send, e.g. ['call.completed',
 *    'call.missed', 'recording.ready']. Call events: call.ringing,
 *    call.answered, call.completed, call.failed, call.busy, call.no_answer,
 *    call.canceled, call.missed. Also gather.ended, recording.ready,
 *    recording.completed, transcription.completed, conference.created,
 *    conference.participant.joined, conference.participant.left,
 *    conference.ended.
 *  - 'timeoutSeconds' => ?int: seconds to wait for a response (1–60, default
 *    30; at most 10 are used per attempt). Optional.
 * An update also takes 'enabled' => bool (false stops deliveries without
 * deleting the endpoint), and 'failoverUrl' => null removes the failover URL.
 *
 * Each endpoint is returned as: id, name, url, failoverUrl, eventTypes, enabled,
 * timeoutSeconds, createdAt, updatedAt.
 *
 * Routes are mounted under /voice/api/v1/webhooks on the Voice service.
 */
class Webhooks
{
    private HttpClient $client;
    private bool $enableAdmin;

    public function __construct(HttpClient $client, bool $enableAdmin)
    {
        $this->client = $client;
        $this->enableAdmin = $enableAdmin;
    }

    /**
     * Register an endpoint. The response includes its signing secret, shown only
     * here and on rotateEndpointSecret(). Roles: api, admin, developer.
     *
     * Returns data: id, name, url, failoverUrl, eventTypes, enabled,
     * timeoutSeconds, signingSecret, createdAt, updatedAt (201).
     *
     * @param array $endpointData name, url, failoverUrl?, eventTypes, timeoutSeconds? (see class docblock).
     * @param array $options Additional request options
     * @return array The response; data is the endpoint with its signing secret
     * @throws ValidationException If endpointData is missing
     * POST /voice/api/v1/webhooks/endpoints
     */
    public function createEndpoint(array $endpointData, array $options = []): array
    {
        $this->client->require(['endpointData' => $endpointData]);
        return $this->client->request('/voice/api/v1/webhooks/endpoints', array_merge([
            'method' => 'POST',
            'body' => $endpointData,
        ], $options));
    }

    /**
     * List the account's endpoints (without signing secrets). Each also has
     * deliveryCount. Roles: api, admin, developer, billing, user.
     *
     * @param array $options Additional request options
     * @return array The response; data is the list of endpoints
     * GET /voice/api/v1/webhooks/endpoints
     */
    public function listEndpoints(array $options = []): array
    {
        return $this->client->request('/voice/api/v1/webhooks/endpoints', array_merge([
            'method' => 'GET',
        ], $options));
    }

    /**
     * Get one endpoint and its 20 most recent delivery attempts (without its
     * signing secret). data.deliveries holds id, eventId, attempt,
     * responseStatus, deliveredAt. Roles: api, admin, developer, billing, user.
     *
     * @param string $id The endpoint ID
     * @param array $options Additional request options
     * @return array The response; data is the endpoint
     * @throws ValidationException If id is missing
     * GET /voice/api/v1/webhooks/endpoints/:id
     */
    public function getEndpoint(string $id, array $options = []): array
    {
        $this->client->require(['id' => $id]);
        $safeId = rawurlencode($id);
        return $this->client->request("/voice/api/v1/webhooks/endpoints/{$safeId}", array_merge([
            'method' => 'GET',
        ], $options));
    }

    /**
     * Change an endpoint. Only the fields given change. Roles: api, admin,
     * developer.
     *
     * @param string $id The endpoint ID
     * @param array $endpointData Any of name, url, failoverUrl (null removes it),
     *                            eventTypes (replaces the list), enabled,
     *                            timeoutSeconds (1–60) (see class docblock).
     * @param array $options Additional request options
     * @return array The response; data is the endpoint
     * @throws ValidationException If id or endpointData is missing
     * PUT /voice/api/v1/webhooks/endpoints/:id
     */
    public function updateEndpoint(string $id, array $endpointData, array $options = []): array
    {
        $this->client->require(['id' => $id, 'endpointData' => $endpointData]);
        $safeId = rawurlencode($id);
        return $this->client->request("/voice/api/v1/webhooks/endpoints/{$safeId}", array_merge([
            'method' => 'PUT',
            'body' => $endpointData,
        ], $options));
    }

    /**
     * Delete an endpoint and its delivery history. Returns data: deleted.
     * Roles: api, admin, developer.
     *
     * @param string $id The endpoint ID
     * @param array $options Additional request options
     * @return array The response
     * @throws ValidationException If id is missing
     * DELETE /voice/api/v1/webhooks/endpoints/:id
     */
    public function deleteEndpoint(string $id, array $options = []): array
    {
        $this->client->require(['id' => $id]);
        $safeId = rawurlencode($id);
        return $this->client->request("/voice/api/v1/webhooks/endpoints/{$safeId}", array_merge([
            'method' => 'DELETE',
        ], $options));
    }

    /**
     * Replace an endpoint's signing secret. The old secret stops working
     * immediately. Returns data: id, name, signingSecret. Roles: api, admin,
     * developer.
     *
     * Sends an empty JSON object. The client always declares JSON and the Voice service
     * rejects a JSON request with no body; (object) [] encodes as {} where [] would not.
     *
     * @param string $id The endpoint ID
     * @param array $options Additional request options
     * @return array The response; data carries the new signing secret
     * @throws ValidationException If id is missing
     * POST /voice/api/v1/webhooks/endpoints/:id/rotate-secret
     */
    public function rotateEndpointSecret(string $id, array $options = []): array
    {
        $this->client->require(['id' => $id]);
        $safeId = rawurlencode($id);
        return $this->client->request("/voice/api/v1/webhooks/endpoints/{$safeId}/rotate-secret", array_merge([
            'method' => 'POST',
            'body' => (object) [],
        ], $options));
    }

    /**
     * List delivery attempts, newest first: the request sent and the response
     * received. Each has id, webhookEndpointId, eventId, attempt, requestHeaders,
     * requestBody, responseStatus, responseBody, deliveredAt, webhookEndpoint; the
     * response also carries page, limit and total. Roles: api, admin, developer,
     * billing, user.
     *
     * Optional filters: endpointId (only deliveries to this endpoint), eventId
     * (only attempts for this event, the meta.event_id of a delivery), page (from
     * 1), limit (1–100, default 20). They are sent as the endpoint_id, event_id,
     * page and limit query parameters.
     *
     * @param array $filters endpointId, eventId, page, limit; all optional.
     * @param array $options Additional request options
     * @return array The response; data is the page of delivery attempts
     * GET /voice/api/v1/webhooks/deliveries
     */
    public function listDeliveries(array $filters = [], array $options = []): array
    {
        $queryString = $this->client->getQueryString([
            'endpoint_id' => ($filters['endpointId'] ?? '') !== '' ? (string) $filters['endpointId'] : null,
            'event_id' => ($filters['eventId'] ?? '') !== '' ? (string) $filters['eventId'] : null,
            'page' => $filters['page'] ?? null,
            'limit' => $filters['limit'] ?? null,
        ]);
        return $this->client->request("/voice/api/v1/webhooks/deliveries{$queryString}", array_merge([
            'method' => 'GET',
        ], $options));
    }
}
