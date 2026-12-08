<?php

declare(strict_types=1);

namespace CleverReach\SDK\Model\Flows;

use CleverReach\SDK\Model\RequestModelInterface;

final class FlowRequest implements RequestModelInterface
{
    /** @param array<string, mixed>|string|null $setup */
    public function __construct(
        public readonly string $name,
        public readonly string $playbook,
        public readonly ?string $description = null,
        public readonly array|string|null $setup = null
    ) {
    }

    public function toArray(): array {
        $data = ['name' => $this->name, 'playbook' => $this->playbook];
        if ($this->description !== null) {
            $data['description'] = $this->description;
        }
        if ($this->setup !== null) {
            $data['setup'] = is_array($this->setup) ? (object)$this->setup : $this->setup;
        }

        return $data;
    }
}
