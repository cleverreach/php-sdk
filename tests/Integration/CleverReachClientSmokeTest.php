<?php

declare(strict_types=1);

namespace CleverReach\Tests\Integration;

use CleverReach\SDK\CleverReachClient;
use CleverReach\SDK\Enum\SortOrder;
use CleverReach\SDK\Exception\CleverReachException;
use CleverReach\SDK\Model\Flows\FlowRequest;
use CleverReach\SDK\Model\Flows\FlowSendRequest;
use Http\Mock\Client as MockHttpClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\RequestInterface;

/**
 * @internal
 */
#[CoversClass(CleverReachClient::class)]
final class CleverReachClientSmokeTest extends TestCase
{
    public function testClientWorksWithConcretePsrImplementations(): void {
        $httpClient = new MockHttpClient();
        $psr17Factory = new Psr17Factory();

        $httpClient->addResponse(new Response(200, ['Content-Type' => 'application/json'], '{"ok":true}'));

        $client = new CleverReachClient(
            apiToken: 'token',
            httpClient: $httpClient,
            requestFactory: $psr17Factory,
            streamFactory: $psr17Factory
        );

        $result = $client->request(
            'POST',
            'v3/groups/42/receivers',
            [],
            ['email' => 'dev@example.com']
        );

        $request = $httpClient->getLastRequest();

        self::assertSame(['ok' => true], $result);
        self::assertNotNull($request);
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://rest.cleverreach.com/v3/groups/42/receivers', (string) $request->getUri());
        self::assertSame('Bearer token', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame('{"email":"dev@example.com"}', (string) $request->getBody());
    }

    public function testFlowRoutesUseTheFlowApiAndPreserveResponseTypes(): void {
        $httpClient = new MockHttpClient();
        $factory = new Psr17Factory();
        $client = new CleverReachClient(apiToken: 'token', httpClient: $httpClient, requestFactory: $factory, streamFactory: $factory);
        $flows = $client->flows();

        foreach ([
            '[{"id":"abc","name":"Newsletter"}]',
            '{"id":"abc","language":"en","settings":{"key":true}}',
            '{"form":"<form></form>","script":"<script></script>","styles":"<style></style>"}',
            '{"id":"new","name":"Newsletter"}',
            '"sent"',
            'false',
            '[{"id":"abc"}]',
            '12',
        ] as $body) {
            $httpClient->addResponse(new Response(200, [], $body));
        }

        $list = $flows->all('subscribe', 'name', SortOrder::Ascending);
        self::assertCount(1, $list);
        self::assertSame('Newsletter', $list->toArray()[0]->name);
        $flow = $flows->get('abc/def');
        self::assertSame('en', $flow->language);
        self::assertSame(['key' => true], $flow->settings);
        $embedded = $flows->embedded('abc');
        self::assertSame('<form></form>', $embedded->form);
        self::assertSame('<script></script>', $embedded->script);
        self::assertSame('<style></style>', $embedded->styles);
        self::assertSame('new', $flows->create(new FlowRequest('Newsletter', 'subscribe', setup: ['groupid' => '42']))->id);
        self::assertSame('sent', $flows->send('abc', new FlowSendRequest('dev@example.com', ['user_agent' => 'test'])));
        self::assertFalse($flows->delete('abc'));
        self::assertSame([['id' => 'abc']], $client->request('GET', 'flow/flow'));
        self::assertSame(12, $client->requestScalar('GET', 'v3/tags/count'));

        self::assertSame([
            ['GET', 'https://rest.cleverreach.com/flow/flow?playbook=subscribe&order=name&dir=asc', ''],
            ['GET', 'https://rest.cleverreach.com/flow/flow/abc%2Fdef', ''],
            ['GET', 'https://rest.cleverreach.com/flow/flow/abc/embedded', ''],
            ['POST', 'https://rest.cleverreach.com/flow/flow', '{"name":"Newsletter","playbook":"subscribe","setup":{"groupid":"42"}}'],
            ['POST', 'https://rest.cleverreach.com/flow/flow/abc/send', '{"receiver_id":"dev@example.com","doidata":{"user_agent":"test"}}'],
            ['DELETE', 'https://rest.cleverreach.com/flow/flow/abc', ''],
            ['GET', 'https://rest.cleverreach.com/flow/flow', ''],
            ['GET', 'https://rest.cleverreach.com/v3/tags/count', ''],
        ], array_map(static function (RequestInterface $request): array {
            self::assertSame('Bearer token', $request->getHeaderLine('Authorization'));

            return [$request->getMethod(), (string) $request->getUri(), (string) $request->getBody()];
        }, $httpClient->getRequests()));
    }

    public function testFlowDeleteRejectsAStringInsteadOfCastingItToBoolean(): void {
        $httpClient = new MockHttpClient();
        $httpClient->addResponse(new Response(200, [], '"false"'));
        $factory = new Psr17Factory();
        $client = new CleverReachClient(apiToken: 'token', httpClient: $httpClient, requestFactory: $factory, streamFactory: $factory);

        $this->expectException(CleverReachException::class);
        $client->flows()->delete('abc');
    }
}
