<?php

declare(strict_types=1);

namespace CleverReach\SDK\Model\Flows;

use CleverReach\SDK\Exception\CleverReachException;
use CleverReach\SDK\Model\AbstractModel;

final class FlowModel extends AbstractModel
{
    public function __construct(
        public readonly int|string $id,
        public readonly ?string $clientId = null,
        public readonly ?string $name = null,
        public readonly ?string $description = null,
        public readonly ?string $playbook = null,
        public readonly ?string $lastUpdate = null,
        public readonly ?int $status = null,
        public readonly ?string $language = null,
        public readonly mixed $setup = null,
        public readonly mixed $settings = null
    ) {
    }

    public static function fromArray(array $data): static {
        $id = $data['id'] ?? null;
        if (!is_int($id) && (!is_string($id) || $id === '')) {
            throw new CleverReachException('Expected a flow ID in the CleverReach API response.');
        }

        return new self(
            id: $id,
            clientId: $data['client_id'] ?? null,
            name: $data['name'] ?? null,
            description: $data['description'] ?? null,
            playbook: $data['playbook'] ?? null,
            lastUpdate: $data['last_update'] ?? null,
            status: $data['status'] ?? null,
            language: $data['language'] ?? null,
            setup: $data['setup'] ?? null,
            settings: $data['settings'] ?? null
        );
    }
}
