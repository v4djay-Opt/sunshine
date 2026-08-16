<?php

namespace Tests\Unit;

use App\Exceptions\MetaApiException;
use App\Models\MetaAdAccount;
use App\Services\Meta\GraphMetaMarketingClient;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GraphMetaMarketingClientTest extends TestCase
{
    public function test_client_retries_rate_limits_and_follows_cursor_pagination(): void
    {
        config([
            'services.meta.base_url' => 'https://graph.facebook.test',
            'services.meta.graph_version' => 'v25.0',
            'services.meta.access_token' => 'secret-test-token',
            'services.meta.maximum_attempts' => 2,
            'services.meta.retry_base_milliseconds' => 0,
            'services.meta.maximum_pages' => 10,
            'services.meta.page_size' => 100,
        ]);
        Http::fakeSequence()
            ->push([
                'error' => [
                    'message' => 'Rate limited',
                    'code' => 4,
                    'is_transient' => true,
                ],
            ], 429)
            ->push([
                'data' => [['id' => 'campaign_1', 'name' => 'First']],
                'paging' => [
                    'cursors' => ['after' => 'cursor-1'],
                    'next' => 'https://graph.facebook.test/next',
                ],
            ])
            ->push([
                'data' => [['id' => 'campaign_2', 'name' => 'Second']],
                'paging' => [],
            ]);

        $account = new MetaAdAccount(['meta_ad_account_id' => '12345']);
        $campaigns = iterator_to_array((new GraphMetaMarketingClient)->campaigns($account));

        $this->assertCount(2, $campaigns);
        $this->assertSame('campaign_1', $campaigns[0]['id']);
        $this->assertSame('campaign_2', $campaigns[1]['id']);
        Http::assertSentCount(3);

        $requests = Http::recorded();
        $this->assertSame('cursor-1', $requests[2][0]->data()['after']);
        $this->assertSame(
            'Bearer secret-test-token',
            $requests[0][0]->header('Authorization')[0],
        );
        $this->assertStringContainsString('/v25.0/act_12345/campaigns', $requests[0][0]->url());
    }

    public function test_client_fails_before_request_when_access_token_is_missing(): void
    {
        config(['services.meta.access_token' => null]);
        Http::fake();

        $this->expectException(MetaApiException::class);
        $this->expectExceptionMessage('Meta access token is not configured.');

        iterator_to_array((new GraphMetaMarketingClient)->campaigns(
            new MetaAdAccount(['meta_ad_account_id' => 'act_12345']),
        ));

        Http::assertNothingSent();
    }
}
