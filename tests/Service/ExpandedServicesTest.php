<?php

declare(strict_types=1);

namespace CleverReach\Tests\Service;

use CleverReach\SDK\CleverReachClient;
use CleverReach\SDK\Exception\CleverReachException;
use CleverReach\SDK\Exception\ResourceNotFoundException;
use CleverReach\SDK\Exception\ValidationException;
use CleverReach\SDK\Http\ApiRequestor;
use CleverReach\SDK\Http\ApiRequestorInterface;
use CleverReach\SDK\Model\Automation\AbandonedCartAutomationRequest;
use CleverReach\SDK\Model\Automation\AbandonedCartRequest;
use CleverReach\SDK\Model\Automation\AbandonedCartTriggerRequest;
use CleverReach\SDK\Model\Attributes\AttributeRequest;
use CleverReach\SDK\Model\Receivers\BlacklistRequest;
use CleverReach\SDK\Model\DynamicContent\DynamicContentRequest;
use CleverReach\SDK\Model\Forms\FormSendRequest;
use CleverReach\SDK\Model\Forms\FormTemplateRequest;
use CleverReach\SDK\Model\Groups\GroupRequest;
use CleverReach\SDK\Model\Receivers\ReceiverRequest;
use CleverReach\SDK\Model\Segments\SegmentRequest;
use CleverReach\SDK\Model\SyncSettings\SyncSettingsRequest;
use CleverReach\SDK\Model\WebhookEvents\WebhookEventRequest;
use CleverReach\SDK\Service\AttributesService;
use CleverReach\SDK\Service\AutomationService;
use CleverReach\SDK\Service\ClientsService;
use CleverReach\SDK\Service\DebugService;
use CleverReach\SDK\Service\DynamicContentService;
use CleverReach\SDK\Service\FormsService;
use CleverReach\SDK\Service\GroupsService;
use CleverReach\SDK\Service\ReceiversService;
use CleverReach\SDK\Service\ReportsService;
use CleverReach\SDK\Service\SegmentsService;
use CleverReach\SDK\Service\StatsService;
use CleverReach\SDK\Service\SyncSettingsService;
use CleverReach\SDK\Service\WebhookEventsService;
use Http\Mock\Client as MockClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class ExpandedServicesTest extends TestCase
{
    /**
     * @param class-string $serviceClass
     * @param array<int, mixed> $arguments
     * @param array<string, mixed> $query
     * @param array<string, mixed>|list<array<string, mixed>>|null $json
     * @param array<string, mixed>|list<array<string, mixed>> $response
     */
    #[DataProvider('endpointProvider')]
    public function testExpandedServiceEndpoints(
        string $serviceClass,
        string $serviceMethod,
        array $arguments,
        string $httpMethod,
        string $uri,
        array $query,
        ?array $json,
        array $response
    ): void {
        $requestor = $this->createMock(ApiRequestorInterface::class);
        $expectedArguments = [$httpMethod, $uri];
        if ($query !== [] || $json !== null) {
            $expectedArguments[] = $query;
        }
        if ($json !== null) {
            $expectedArguments[] = $json;
        }

        $requestor->expects(self::once())
            ->method('request')
            ->with(...$expectedArguments)
            ->willReturn($response);

        $service = new $serviceClass($requestor);
        $service->{$serviceMethod}(...$arguments);

        $this->addToAssertionCount(1);
    }

    /** @return iterable<string, array<int, mixed>> */
    public static function endpointProvider(): iterable {
        yield 'attributes all' => [AttributesService::class, 'all', [], 'GET', 'v3/attributes', [], null, []];
        yield 'attributes create' => [AttributesService::class, 'create', [new AttributeRequest('shop')], 'POST', 'v3/attributes', [], ['name' => 'shop', 'type' => 'text', 'description' => ''], []];
        yield 'attributes update' => [AttributesService::class, 'update', [7, new AttributeRequest('shop')], 'PUT', 'v3/attributes/7', [], ['name' => 'shop', 'type' => 'text', 'description' => ''], []];
        yield 'segments all' => [SegmentsService::class, 'all', [21], 'GET', 'v3/groups/21/filters', [], null, []];
        yield 'segments create' => [SegmentsService::class, 'create', [21, new SegmentRequest('VIP', [])], 'POST', 'v3/groups/21/filters', [], ['name' => 'VIP', 'description' => '', 'rules' => []], []];
        yield 'segments update' => [SegmentsService::class, 'update', [21, 7, new SegmentRequest('VIP', [])], 'PUT', 'v3/groups/21/filters/7', [], ['name' => 'VIP', 'description' => '', 'rules' => []], []];
        yield 'dynamic content all' => [DynamicContentService::class, 'all', [], 'GET', 'v3/mycontent', [], null, []];
        yield 'dynamic content create' => [DynamicContentService::class, 'create', [new DynamicContentRequest('Products', 'https://example.test/products', 'secret')], 'POST', 'v3/mycontent', [], ['name' => 'Products', 'url' => 'https://example.test/products', 'password' => 'secret', 'cors' => true, 'icon' => '', 'type' => 'product'], []];
        yield 'dynamic content update' => [DynamicContentService::class, 'update', [7, new DynamicContentRequest('Products', 'https://example.test/products', 'secret')], 'PUT', 'v3/mycontent/7', [], ['name' => 'Products', 'url' => 'https://example.test/products', 'password' => 'secret', 'cors' => true, 'icon' => '', 'type' => 'product'], []];
        yield 'forms get' => [FormsService::class, 'get', [9], 'GET', 'v3/forms/9', [], null, []];
        yield 'forms by group' => [FormsService::class, 'byGroup', [21], 'GET', 'v3/groups/21/forms', [], null, []];
        yield 'forms create from template' => [FormsService::class, 'createFromTemplate', [21, new FormTemplateRequest('doi', 'DOI')], 'POST', 'v3/forms/21/createfromtemplate/doi', [], ['name' => 'DOI'], []];
        yield 'forms send' => [FormsService::class, 'send', [9, 'doi', new FormSendRequest('a@example.com')], 'POST', 'v3/forms/9/send/doi', [], ['email' => 'a@example.com', 'doidata' => []], []];
        yield 'automation create abandoned cart' => [AutomationService::class, 'createAbandonedCart', [new AbandonedCartAutomationRequest('Cart', 'store', 'JTLShop')], 'POST', 'v3/automation/createfromtemplate/abandonedcart', [], ['name' => 'Cart', 'storeid' => 'store', 'integration' => 'JTLShop', 'settings' => []], []];
        yield 'webhook register' => [WebhookEventsService::class, 'register', [new WebhookEventRequest('https://example.test/hook', 'automation', '21', 'token')], 'POST', 'hooks/eventhook', [], ['url' => 'https://example.test/hook', 'event' => 'automation', 'condition' => '21', 'verify' => 'token'], []];
        yield 'webhook delete encodes the type' => [WebhookEventsService::class, 'delete', ['21', 'order/created'], 'DELETE', 'hooks/eventhook/order%2Fcreated', ['condition' => '21'], null, []];
        yield 'stats group' => [StatsService::class, 'group', [21], 'GET', 'v3/groups/21/stats', [], null, []];
        yield 'clients payment plan' => [ClientsService::class, 'paymentPlan', [7], 'GET', 'v3/clients/7/plan', [], null, []];
        yield 'clients users' => [ClientsService::class, 'users', [7], 'GET', 'v3/clients/7/users', [], null, []];
        yield 'debug whoami' => [DebugService::class, 'whoami', [], 'GET', 'v3/debug/whoami', [], null, []];
        yield 'reports get' => [ReportsService::class, 'get', [9], 'GET', 'v3/reports/9', [], null, []];
        yield 'groups create' => [GroupsService::class, 'create', [new GroupRequest('Newsletter')], 'POST', 'v3/groups', [], ['name' => 'Newsletter', 'backup' => false, 'locked' => false, 'receiver_info' => ''], ['id' => 1, 'name' => 'Newsletter']];
        yield 'receivers upsert plus' => [ReceiversService::class, 'upsertPlus', [21, [new ReceiverRequest('a@example.com')]], 'POST', 'v3/groups/21/receivers/upsertplus', [], [['email' => 'a@example.com']], []];
        yield 'receivers delete batch' => [ReceiversService::class, 'deleteBatch', [['a@example.com']], 'POST', 'v3/receivers/delete', [], ['receivers' => ['a@example.com']], []];
        yield 'receivers blacklist' => [ReceiversService::class, 'blacklist', [new BlacklistRequest('a@example.com', 21)], 'POST', 'v3/blacklist', [], ['email' => 'a@example.com', 'group_id' => 21], []];
        yield 'receivers validate blacklist' => [ReceiversService::class, 'validateBlacklist', [21, ['a@example.com']], 'POST', 'v3/blacklist/validate', [], ['emails' => ['a@example.com'], 'group_id' => 21, 'invert' => true], []];
        yield 'receivers filter by email' => [ReceiversService::class, 'filterByEmail', [21, 'a@example.com'], 'POST', 'v3/receivers/filter', [], ['groups' => [21], 'rules' => [['field' => 'email', 'logic' => 'eq', 'condition' => 'a@example.com']]], []];
        yield 'receivers get from group' => [ReceiversService::class, 'getFromGroup', [21, 7], 'GET', 'v3/groups/21/receivers/7', [], null, ['id' => 7, 'email' => 'a@example.com']];
    }

    /** @param array<int, mixed> $arguments */
    #[DataProvider('deleteEndpointProvider')]
    public function testDeleteEndpointsAcceptJsonTrue(string $serviceClass, string $serviceMethod, array $arguments, string $uri): void {
        $requestor = $this->createMock(ApiRequestorInterface::class);
        $requestor->expects(self::once())
            ->method('requestScalar')
            ->with('DELETE', $uri)
            ->willReturn(true);

        $service = new $serviceClass($requestor);
        $service->{$serviceMethod}(...$arguments);
    }

    /** @param array<int, mixed> $arguments */
    #[DataProvider('deleteEndpointProvider')]
    public function testDeleteEndpointsRejectJsonFalse(string $serviceClass, string $serviceMethod, array $arguments): void {
        $requestor = $this->createStub(ApiRequestorInterface::class);
        $requestor->method('requestScalar')->willReturn(false);

        $this->expectException(CleverReachException::class);
        (new $serviceClass($requestor))->{$serviceMethod}(...$arguments);
    }

    /** @param array<int, mixed> $arguments */
    #[DataProvider('deleteEndpointProvider')]
    public function testDeleteEndpointsHandleHttpResponses(string $serviceClass, string $serviceMethod, array $arguments): void {
        $factory = new Psr17Factory();
        $httpClient = new MockClient($factory);
        $httpClient->addResponse(new Response(200, ['Content-Type' => 'application/json'], 'true'));
        $httpClient->addResponse(new Response(404, ['Content-Type' => 'application/json'], '{"error":"not found"}'));
        $httpClient->addResponse(new Response(403, ['Content-Type' => 'application/json'], '{"error":"invalid scope"}'));
        $service = new $serviceClass(new ApiRequestor('token', 'https://rest.cleverreach.com/', $httpClient, $factory, $factory));

        $service->{$serviceMethod}(...$arguments);
        self::assertSame('DELETE', $httpClient->getLastRequest()->getMethod());

        try {
            $service->{$serviceMethod}(...$arguments);
            self::fail('Expected a 404 response to be reported.');
        } catch (ResourceNotFoundException $exception) {
            self::assertSame(404, $exception->statusCode());
        }

        try {
            $service->{$serviceMethod}(...$arguments);
            self::fail('Expected a 403 response to be reported.');
        } catch (CleverReachException $exception) {
            self::assertSame(403, $exception->statusCode());
            self::assertSame('invalid scope', $exception->getMessage());
        }
    }

    /** @return iterable<string, array<int, mixed>> */
    public static function deleteEndpointProvider(): iterable {
        yield 'segments delete' => [SegmentsService::class, 'delete', [21, 7], 'v3/groups/21/filters/7'];
        yield 'dynamic content delete' => [DynamicContentService::class, 'delete', [7], 'v3/mycontent/7'];
        yield 'receivers delete' => [ReceiversService::class, 'delete', ['a@example.com'], 'v3/receivers/a@example.com'];
        yield 'receivers whitelist' => [ReceiversService::class, 'whitelist', ['a@example.com'], 'v3/blacklist/a@example.com'];
        yield 'attributes delete' => [AttributesService::class, 'delete', [7], 'v3/attributes/7'];
    }

    #[DataProvider('validateResponseProvider')]
    public function testValidateMapsApiResponses(mixed $response, bool $valid): void {
        $requestor = $this->createMock(ApiRequestorInterface::class);
        $requestor->expects(self::once())
            ->method('requestScalar')
            ->with('GET', 'v3/debug/validate')
            ->willReturn($response);

        self::assertSame($valid, (new DebugService($requestor))->validate()->valid);
    }

    /** @return iterable<string, array{mixed, bool}> */
    public static function validateResponseProvider(): iterable {
        yield 'json true' => [true, true];
        yield 'json false' => [false, false];
        yield 'object' => [['valid' => true], true];
        yield 'json string true' => ['true', true];
    }

    #[DataProvider('validateInvalidStringProvider')]
    public function testValidateRejectsOtherStringResponses(string $response): void {
        $requestor = $this->createStub(ApiRequestorInterface::class);
        $requestor->method('requestScalar')->willReturn($response);

        $this->expectException(CleverReachException::class);
        $this->expectExceptionMessage('Unexpected response format from CleverReach API.');
        (new DebugService($requestor))->validate();
    }

    /** @return iterable<string, array{string}> */
    public static function validateInvalidStringProvider(): iterable {
        yield 'arbitrary' => ['yes'];
        yield 'uppercase' => ['TRUE'];
        yield 'undocumented false string' => ['false'];
    }

    #[DataProvider('validateRawBodyProvider')]
    public function testValidateMapsRawHttpBodies(string $body, bool $valid): void {
        $factory = new Psr17Factory();
        $httpClient = new MockClient($factory);
        $httpClient->addResponse(new Response(200, ['Content-Type' => 'application/json'], $body));
        $service = new DebugService(new ApiRequestor('token', 'https://rest.cleverreach.com/', $httpClient, $factory, $factory));

        self::assertSame($valid, $service->validate()->valid);
        self::assertSame('GET', $httpClient->getLastRequest()->getMethod());
        self::assertSame('https://rest.cleverreach.com/v3/debug/validate', (string) $httpClient->getLastRequest()->getUri());
    }

    /** @return iterable<string, array{string, bool}> */
    public static function validateRawBodyProvider(): iterable {
        yield 'json string true' => ['"true"', true];
        yield 'json true' => ['true', true];
        yield 'json false' => ['false', false];
        yield 'object' => ['{"valid":true}', true];
    }

    public function testValidateRejectsAnInvalidRawStringBody(): void {
        $factory = new Psr17Factory();
        $httpClient = new MockClient($factory);
        $httpClient->addResponse(new Response(200, ['Content-Type' => 'application/json'], '"yes"'));
        $service = new DebugService(new ApiRequestor('token', 'https://rest.cleverreach.com/', $httpClient, $factory, $factory));

        $this->expectException(CleverReachException::class);
        $this->expectExceptionMessage('Unexpected response format from CleverReach API.');
        $service->validate();
    }

    public function testValidatePropagatesHttpErrors(): void {
        $factory = new Psr17Factory();
        $httpClient = new MockClient($factory);
        $httpClient->addResponse(new Response(403, ['Content-Type' => 'application/json'], '{"error":"invalid scope"}'));
        $service = new DebugService(new ApiRequestor('token', 'https://rest.cleverreach.com/', $httpClient, $factory, $factory));

        try {
            $service->validate();
            self::fail('Expected a 403 response to be reported.');
        } catch (CleverReachException $exception) {
            self::assertSame(403, $exception->statusCode());
            self::assertSame('invalid scope', $exception->getMessage());
        }
    }

    #[DataProvider('syncSettingsSuccessProvider')]
    public function testSyncSettingsUpdateAcceptsSuccessResponses(mixed $response): void {
        $requestor = $this->createMock(ApiRequestorInterface::class);
        $requestor->expects(self::once())
            ->method('requestScalar')
            ->with('POST', 'v3/oauth/settings', [], ['interval' => 'immediate'])
            ->willReturn($response);

        (new SyncSettingsService($requestor))->update(new SyncSettingsRequest(['interval' => 'immediate']));
    }

    /** @return iterable<string, array{mixed}> */
    public static function syncSettingsSuccessProvider(): iterable {
        yield 'json true' => [true];
        yield 'empty body' => [[]];
        yield 'object' => [['interval' => 'immediate']];
    }

    public function testSyncSettingsUpdateRejectsJsonFalse(): void {
        $requestor = $this->createStub(ApiRequestorInterface::class);
        $requestor->method('requestScalar')->willReturn(false);

        $this->expectException(CleverReachException::class);
        (new SyncSettingsService($requestor))->update(new SyncSettingsRequest(['interval' => 'immediate']));
    }

    public function testSyncSettingsUpdateHandlesHttpResponses(): void {
        $factory = new Psr17Factory();
        $httpClient = new MockClient($factory);
        $httpClient->addResponse(new Response(200, ['Content-Type' => 'application/json'], 'true'));
        $httpClient->addResponse(new Response(400, ['Content-Type' => 'application/json'], '{"error":"invalid interval"}'));
        $httpClient->addResponse(new Response(403, ['Content-Type' => 'application/json'], '{"error":"invalid scope"}'));
        $service = new SyncSettingsService(new ApiRequestor('token', 'https://rest.cleverreach.com/', $httpClient, $factory, $factory));
        $settings = new SyncSettingsRequest(['interval' => 'immediate']);

        $service->update($settings);
        $request = $httpClient->getLastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://rest.cleverreach.com/v3/oauth/settings', (string) $request->getUri());
        self::assertSame('{"interval":"immediate"}', (string) $request->getBody());

        try {
            $service->update($settings);
            self::fail('Expected a 400 response to be reported.');
        } catch (ValidationException $exception) {
            self::assertSame(400, $exception->statusCode());
            self::assertSame('invalid interval', $exception->getMessage());
        }

        try {
            $service->update($settings);
            self::fail('Expected a 403 response to be reported.');
        } catch (CleverReachException $exception) {
            self::assertSame(403, $exception->statusCode());
            self::assertSame('invalid scope', $exception->getMessage());
        }
    }

    public function testScalarEndpointMethods(): void {
        $requestor = $this->createMock(ApiRequestorInterface::class);
        $requestor->expects(self::exactly(4))
            ->method('requestScalar')
            ->willReturnCallback(static function (string $method, string $uri): mixed {
                return match ($uri) {
                    'v3/tags/count' => '17',
                    'v3/debug/ping' => 'pong',
                    'v3/clients/7/activereceivercount' => 23,
                    'v3/trigger/abandonedcart' => 0,
                    default => null,
                };
            });

        self::assertSame(17, (new StatsService($requestor))->countByTag('Subscriber', 21));
        self::assertSame('pong', (new DebugService($requestor))->ping());
        self::assertSame(23, (new ClientsService($requestor))->activeReceiversCount(7));
        $cart = new AbandonedCartRequest('EUR', 'store', 1.0, 0.0, [], 'https://example.test/cart');
        self::assertSame(0, (new AutomationService($requestor))->triggerAbandonedCart(
            new AbandonedCartTriggerRequest($cart, '21', 'a@example.com')
        ));
    }

    public function testCountRejectsAnObjectInsteadOfCastingItToAnInteger(): void {
        $requestor = $this->createStub(ApiRequestorInterface::class);
        $requestor->method('requestScalar')->willReturn(['unexpected' => true]);

        $this->expectException(CleverReachException::class);
        (new StatsService($requestor))->countByTag('Subscriber', 21);
    }

    public function testPingRejectsANonStringResponse(): void {
        $requestor = $this->createStub(ApiRequestorInterface::class);
        $requestor->method('requestScalar')->willReturn(true);

        $this->expectException(CleverReachException::class);
        (new DebugService($requestor))->ping();
    }

    public function testClientProvidesExpandedServices(): void {
        $client = new CleverReachClient(
            'token',
            'https://rest.cleverreach.com/',
            $this->createMock(ClientInterface::class),
            $this->createMock(RequestFactoryInterface::class),
            $this->createMock(StreamFactoryInterface::class)
        );

        $services = [
            'attributes' => AttributesService::class,
            'automation' => AutomationService::class,
            'clients' => ClientsService::class,
            'debug' => DebugService::class,
            'dynamicContent' => DynamicContentService::class,
            'forms' => FormsService::class,
            'reports' => ReportsService::class,
            'segments' => SegmentsService::class,
            'stats' => StatsService::class,
            'syncSettings' => SyncSettingsService::class,
            'webhookEvents' => WebhookEventsService::class,
        ];

        foreach ($services as $method => $class) {
            self::assertInstanceOf($class, $client->{$method}());
            self::assertSame($client->{$method}(), $client->{$method}());
        }
    }
}
