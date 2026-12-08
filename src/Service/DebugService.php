<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Exception\CleverReachException;
use CleverReach\SDK\Model\Debug\AccountModel;
use CleverReach\SDK\Model\Debug\DebugValidationModel;

final class DebugService extends AbstractService
{
    public function ping(): string {
        $response = $this->requestor->requestScalar('GET', 'v3/debug/ping');
        if (!is_string($response)) {
            throw new CleverReachException('Expected a string response from CleverReach API.');
        }

        return $response;
    }

    public function whoami(): AccountModel {
        return AccountModel::fromArray($this->firstRow($this->requestor->request('GET', 'v3/debug/whoami')));
    }

    public function validate(): DebugValidationModel {
        $response = $this->requestor->requestScalar('GET', 'v3/debug/validate');
        if (is_bool($response)) {
            return new DebugValidationModel($response);
        }

        if ($response === 'true') {
            return new DebugValidationModel(true);
        }

        if (!is_array($response) || $response === []) {
            throw new CleverReachException('Unexpected response format from CleverReach API.');
        }

        return DebugValidationModel::fromArray($this->firstRow($response));
    }
}
