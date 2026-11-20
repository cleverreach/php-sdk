<?php

declare(strict_types=1);

namespace CleverReach\SDK\Model\Flows;

use CleverReach\SDK\Model\AbstractModel;

final class FlowEmbedModel extends AbstractModel
{
    public function __construct(
        public readonly ?string $form,
        public readonly ?string $script,
        public readonly ?string $styles
    ) {
    }

    public static function fromArray(array $data): static {
        return new self($data['form'] ?? null, $data['script'] ?? null, $data['styles'] ?? null);
    }
}
