<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Model\SyncSettings\SyncSettingsRequest;

final class SyncSettingsService extends AbstractService
{
    public function update(SyncSettingsRequest $settings): void {
        $this->requireSuccess(
            $this->requestor->requestScalar('POST', 'v3/oauth/settings', [], $settings->toArray()),
            'CleverReach did not confirm the sync settings update.'
        );
    }
}
