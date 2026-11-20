<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Model\SyncSettings\SyncSettingsRequest;

final class SyncSettingsService extends AbstractService
{
    public function update(SyncSettingsRequest $settings): void {
        $this->requestor->request('POST', 'v3/oauth/settings', [], $settings->toArray());
    }
}
