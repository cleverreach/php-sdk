<?php

declare(strict_types=1);

namespace CleverReach\SDK\Model\Flows;

use CleverReach\SDK\Model\RequestModelInterface;

final class FlowSendRequest implements RequestModelInterface
{
    /** @param array<string, mixed>|string|null $doiData */
    public function __construct(
        public readonly string $receiverId,
        public readonly array|string|null $doiData = null
    ) {
    }

    public function toArray(): array {
        $data = ['receiver_id' => $this->receiverId];
        if ($this->doiData !== null) {
            $data['doidata'] = is_array($this->doiData) ? (object)$this->doiData : $this->doiData;
        }

        return $data;
    }
}
