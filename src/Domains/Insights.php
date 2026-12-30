<?php

namespace SignalHouse\SDK\Domains;

use SignalHouse\SDK\Exceptions\ValidationException;
use SignalHouse\SDK\HttpClient;

/**
 * AI Insights reads under /insights: reports, what replies were about, and the AI read of one message.
 *
 * Rates in every response are percentages, unrounded. responseRate is replies per 100 sends, so it goes above 100
 * when replies outnumber sends. Text with emphasis is {text, highlights}, each
 * highlight a {start, end} range counted in Unicode code points (end exclusive), so slice it with
 * mb_substr($text, $start, $end - $start, 'UTF-8'). The routes return 404 until AI Insights is enabled on the API.
 */
class Insights
{
    private HttpClient $client;
    private bool $enableAdmin;

    public function __construct(HttpClient $client, bool $enableAdmin)
    {
        $this->client = $client;
        $this->enableAdmin = $enableAdmin;
    }

    /**
     * Get the AI Insights report for one campaign, brand, subgroup or the whole account, over 1, 7 or 30 days: the last
     * ones, or your own dates with startDate and endDate. status is ready with figures, collecting while the scope has
     * too little traffic or history, and disabled when AI Insights are off for the group. Without startDate and
     * endDate, figures come from the hourly report (UTC days); generatedAt says when they were computed. With them,
     * figures are read for your own dates and kept for 1 minute; if they are not read within 3 seconds, the server is
     * too busy to read them, or the read fails, the hourly report comes back instead, with its own window and UTC trend
     * days. With no hourly report yet, a collecting report comes back on your dates.
     *
     * Allowed roles: api, admin, developer, billing, user.
     *
     * @param array $params Requires 'level' ("account", "subgroup", "brand" or "campaign"). Also takes 'groupId'; 'id',
     *     the subgroup, brand or campaign ID (required below the account level, left out for account); and
     *     'windowDays', the period in days: 1, 7 or 30 (omitted: 7; with the dates, the length they must span, give or
     *     take an hour; send 1 or 30 for a range of that length). 'startDate' and 'endDate' (ISO-8601 date or
     *     timestamp; both or neither) put the report on your own dates (a date names a whole UTC day; for your own day,
     *     send timestamps with your UTC offset and 'dateBounds' "exact"): startDate not in the future; endDate
     *     inclusive, no later than the end of today, and in "exact" mode not a midnight (end at 23:59:59.999), its UTC
     *     offset setting the days of the daily trend. 'dateBounds' is "day" (each date widened to its whole UTC day,
     *     the default) or "exact" (each timestamp as sent), only with the dates.
     * @param array $options Additional request options
     * @return array The response from the server; data is the report (level, id, name, registrationType, window,
     *     generatedAt, nextRefreshAt, status, collecting, outlook, confidence, volume, metrics, sentimentSeries, lead,
     *     summary, working, hurting, drivers, recommendations, templates, campaignsToWatch)
     * @throws ValidationException If level is missing
     */
    public function getInsightReport(array $params = [], array $options = []): array
    {
        $this->client->require(['level' => $params['level'] ?? null]);
        $queryString = $this->client->getQueryString([
            'groupId' => $params['groupId'] ?? null,
            'level' => $params['level'],
            'id' => $params['id'] ?? null,
            'windowDays' => $params['windowDays'] ?? null,
            'startDate' => $params['startDate'] ?? null,
            'endDate' => $params['endDate'] ?? null,
            'dateBounds' => $params['dateBounds'] ?? null,
        ]);
        return $this->client->request("/insights{$queryString}", array_merge([
            'method' => 'GET',
        ], $options));
    }

    /**
     * Get what the replies in a date range were about, with the same filters as getAnalytics: counts, reply
     * sentiment, themes by intent and up to 3 notable items, read live on every request. status is ready from 200
     * scored replies, collecting below that, and disabled when AI Insights are off for the group.
     *
     * Allowed roles: api, admin, developer, billing, user.
     *
     * @param array $params Filter parameters. 'startDate' and 'endDate' (ISO-8601 date or timestamp) are required by
     *     the API, and the range is at most 31 days. 'dateBounds' is "day" (each date widened to its whole UTC day,
     *     the default) or "exact" (each timestamp as sent). 'subgroupId', 'brandId', 'campaignId', 'phoneNumber' and
     *     'channel' (tenDLC, virtualLongCode, alphanumeric, tollFree, shortCode or p2p) each accept a single value, an
     *     array, or a comma-separated string. 'carrier' is a single value or an array; a comma is read as part of the
     *     carrier name. 'region' is as on getAnalytics. 'groupId' is single-valued.
     * @param array $options Additional request options
     * @return array The response from the server; data is the summary (range, generatedAt, status, scope, replies,
     *     responses, optOuts, scoredReplies, sentiment, themes, notable)
     */
    public function getReplyInsights(array $params = [], array $options = []): array
    {
        $queryString = $this->client->getQueryString([
            'groupId' => $params['groupId'] ?? null,
            'startDate' => $params['startDate'] ?? null,
            'endDate' => $params['endDate'] ?? null,
            'dateBounds' => $params['dateBounds'] ?? null,
            'subgroupId' => $params['subgroupId'] ?? null,
            'brandId' => $params['brandId'] ?? null,
            'campaignId' => $params['campaignId'] ?? null,
            'phoneNumber' => $params['phoneNumber'] ?? null,
            'carrier' => $params['carrier'] ?? null,
            'channel' => $params['channel'] ?? null,
            'region' => $params['region'] ?? null,
        ]);
        return $this->client->request("/insights/replies{$queryString}", array_merge([
            'method' => 'GET',
        ], $options));
    }

    /**
     * Get the AI read of one message, made live on every request. A reply gets its intent and, when matched, the
     * message it answered; a sent message gets its template's figures for the last 7 days and the traits that work
     * for or against it. status is ready or disabled.
     *
     * Allowed roles: api, admin, developer, billing, user.
     *
     * @param array $params Requires 'id', the message's _id. Also takes 'groupId'.
     * @param array $options Additional request options
     * @return array The response from the server; data is the read (messageId, direction, status, campaignId,
     *     campaignName, registrationType, intent, inReplyTo, template, traits)
     * @throws ValidationException If id is missing
     */
    public function getMessageInsight(array $params = [], array $options = []): array
    {
        $this->client->require(['id' => $params['id'] ?? null]);
        $queryString = $this->client->getQueryString([
            'groupId' => $params['groupId'] ?? null,
            'id' => $params['id'],
        ]);
        return $this->client->request("/insights/message{$queryString}", array_merge([
            'method' => 'GET',
        ], $options));
    }

    /**
     * Get what needs attention on a group's calls in a period, against the period before it: alerts, worst first, and
     * a short AI summary of them. status is ready, collecting while the period has fewer than minCalls calls, and
     * disabled when voice insights are off for the group.
     *
     * Allowed roles: api, admin, developer, billing, user.
     *
     * @param array $params 'groupId', and 'startDate' and 'endDate' (ISO-8601 date or timestamp, inclusive), which are
     *     required by the API. A timestamp is used as sent; a date names its whole UTC day. 'previousStartDate' and
     *     'previousEndDate' (both or neither) are the period to compare with, before startDate; left out, it is the
     *     same length of time just before. Filters: 'direction' (INBOUND or OUTBOUND), 'callSource' (a comma-separated
     *     list like "AI_VOICE,WEBRTC"), 'subgroupId', 'number' (matches part of either side of the call) and 'carrier'.
     * @param array $options Additional request options
     * @return array The response from the server; data is the read (status, groupId, range, generatedAt, totalCalls,
     *     minCalls, compared, summary, alerts)
     */
    public function getVoiceInsights(array $params = [], array $options = []): array
    {
        $queryString = $this->client->getQueryString([
            'groupId' => $params['groupId'] ?? null,
            'startDate' => $params['startDate'] ?? null,
            'endDate' => $params['endDate'] ?? null,
            'previousStartDate' => $params['previousStartDate'] ?? null,
            'previousEndDate' => $params['previousEndDate'] ?? null,
            'direction' => $params['direction'] ?? null,
            'callSource' => $params['callSource'] ?? null,
            'subgroupId' => $params['subgroupId'] ?? null,
            'number' => $params['number'] ?? null,
            'carrier' => $params['carrier'] ?? null,
        ]);
        return $this->client->request("/insights/voice{$queryString}", array_merge([
            'method' => 'GET',
        ], $options));
    }
}
