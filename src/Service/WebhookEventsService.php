<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Model\WebhookEvents\WebhookEventModel;
use CleverReach\SDK\Model\WebhookEvents\WebhookEventRequest;

final class WebhookEventsService extends AbstractService
{
    public function register(WebhookEventRequest $event): WebhookEventModel {
        $response = $this->requestor->request('POST', 'hooks/eventhook', [], $event->toArray());

        return WebhookEventModel::fromArray($this->firstRow($response));
    }

    public function delete(string $condition, string $type): void {
        if (in_array($type, ['', '.', '..'], true)) {
            throw new \InvalidArgumentException('Webhook type must be a non-empty path segment other than "." or "..".');
        }

        $this->requestor->request('DELETE', 'hooks/eventhook/'.rawurlencode($type), ['condition' => $condition]);
    }
}
