<?php

declare(strict_types=1);

namespace CleverReach\Tests;

use CleverReach\SDK\Auth\TokenProviderInterface;
use CleverReach\SDK\CleverReachClient;
use CleverReach\SDK\Model\WebhookEvents\WebhookEventRequest;
use CleverReach\SDK\Service\GroupsService;
use CleverReach\SDK\Service\ReceiversService;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

/**
 * @internal
 */
#[CoversClass(CleverReachClient::class)]
final class CleverReachClientTest extends TestCase
{
    public function testRequestAcceptsSeparateQueryAndJsonPayload(): void {
        $httpClient = $this->createMock(ClientInterface::class);
        $requestFactory = $this->createMock(RequestFactoryInterface::class);
        $streamFactory = $this->createMock(StreamFactoryInterface::class);
        $request = $this->createMock(RequestInterface::class);
        $jsonStream = $this->createMock(StreamInterface::class);
        $response = $this->createMock(ResponseInterface::class);
        $responseBody = $this->createMock(StreamInterface::class);

        $requestFactory
            ->expects(self::once())
            ->method('createRequest')
            ->with('POST', 'https://rest.cleverreach.com/v3/groups/42/receivers')
            ->willReturn($request)
        ;

        $request->method('withHeader')->willReturnSelf();
        $request->method('withBody')->with($jsonStream)->willReturnSelf();

        $streamFactory
            ->expects(self::once())
            ->method('createStream')
            ->with('{"email":"dev@example.com"}')
            ->willReturn($jsonStream)
        ;

        $httpClient
            ->expects(self::once())
            ->method('sendRequest')
            ->with($request)
            ->willReturn($response)
        ;

        $response->method('getStatusCode')->willReturn(200);
        $response->method('getBody')->willReturn($responseBody);
        $responseBody->method('__toString')->willReturn('{"ok":true}');

        $client = new CleverReachClient(
            'token',
            'https://rest.cleverreach.com/v3/',
            $httpClient,
            $requestFactory,
            $streamFactory
        );

        $result = $client->request('POST', 'groups/42/receivers', [], ['email' => 'dev@example.com']);

        self::assertSame(['ok' => true], $result);
    }

    public function testServiceAccessorsReturnCorrectServiceInstances(): void {
        $httpClient = $this->createMock(ClientInterface::class);
        $requestFactory = $this->createMock(RequestFactoryInterface::class);
        $streamFactory = $this->createMock(StreamFactoryInterface::class);

        $client = new CleverReachClient(
            'token',
            'https://rest.cleverreach.com/v3/',
            $httpClient,
            $requestFactory,
            $streamFactory
        );

        $groupsFirst = $client->groups();
        self::assertInstanceOf(GroupsService::class, $groupsFirst);
        // Assert we cache the instance
        self::assertSame($groupsFirst, $client->groups());

        $receiversFirst = $client->receivers();
        self::assertInstanceOf(ReceiversService::class, $receiversFirst);
        // Assert we cache the instance
        self::assertSame($receiversFirst, $client->receivers());
    }

    public function testWebhooksUseAFixedBaseUriAndShareTheTokenProvider(): void {
        $httpClient = $this->createMock(ClientInterface::class);
        $factory = new Psr17Factory();
        $client = new CleverReachClient('initial_token', 'https://api.example.test/v3/', $httpClient, $factory, $factory);
        $webhooks = $client->webhookEvents();
        $sent = [];
        $httpClient->expects(self::exactly(3))
            ->method('sendRequest')
            ->willReturnCallback(static function (RequestInterface $request) use (&$sent): ResponseInterface {
                $sent[] = [$request->getMethod(), (string) $request->getUri(), $request->getHeaderLine('Authorization')];

                return new Response(200, [], '{"call_token":"registered"}');
            })
        ;

        $provider = $this->createStub(TokenProviderInterface::class);
        $provider->method('getAccessToken')->willReturn('oauth_token');
        $client->setTokenProvider($provider);

        $client->request('GET', '/groups');
        $webhooks->register(new WebhookEventRequest('https://example.test/hook', 'automation', '21', 'token'));
        $webhooks->delete('21', 'order/created');

        self::assertSame([
            ['GET', 'https://api.example.test/v3/groups', 'Bearer oauth_token'],
            ['POST', 'https://rest.cleverreach.com/hooks/eventhook', 'Bearer oauth_token'],
            ['DELETE', 'https://rest.cleverreach.com/hooks/eventhook/order%2Fcreated?condition=21', 'Bearer oauth_token'],
        ], $sent);
    }
}
