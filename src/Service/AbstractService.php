<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Collection\ModelCollection;
use CleverReach\SDK\Exception\CleverReachException;
use CleverReach\SDK\Http\ApiRequestorInterface;
use CleverReach\SDK\Model\AbstractModel;

abstract class AbstractService
{
    public function __construct(protected readonly ApiRequestorInterface $requestor) {
    }

    protected function requireInteger(mixed $value): int {
        if (is_int($value)) {
            return $value;
        }

        if (is_string($value)) {
            $integer = filter_var($value, FILTER_VALIDATE_INT);
            if ($integer !== false) {
                return $integer;
            }
        }

        throw new CleverReachException('Expected an integer response from CleverReach API.');
    }

    /**
     * Accepts JSON `true` as well as array/empty bodies, which `request()` accepted before.
     */
    protected function requireSuccess(mixed $response, string $message): void {
        if ($response === true || is_array($response)) {
            return;
        }

        throw new CleverReachException($message);
    }

    /**
     * @param array<string, mixed>|list<array<string, mixed>> $response
     * @return array<string, mixed>
     */
    protected function firstRow(array $response): array {
        return array_is_list($response) ? ($response[0] ?? []) : $response;
    }

    /**
     * @template T of AbstractModel
     * @param array<int|string, mixed> $response
     * @param class-string<T> $modelClass
     * @return ModelCollection<T>
     */
    protected function collection(array $response, string $modelClass): ModelCollection {
        $rows = array_values(array_filter($response, 'is_array'));

        return ModelCollection::fromArrayList($rows, $modelClass);
    }
}
