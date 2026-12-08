<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Model\Automation\AbandonedCartAutomationRequest;
use CleverReach\SDK\Model\Automation\AbandonedCartTriggerRequest;
use CleverReach\SDK\Model\Automation\AutomationModel;

final class AutomationService extends AbstractService
{
    public function createAbandonedCart(AbandonedCartAutomationRequest $automation): AutomationModel {
        $response = $this->requestor->request(
            'POST',
            'v3/automation/createfromtemplate/abandonedcart',
            [],
            $automation->toArray()
        );

        return AutomationModel::fromArray($this->firstRow($response));
    }

    public function triggerAbandonedCart(AbandonedCartTriggerRequest $trigger): int {
        return $this->requireInteger($this->requestor->requestScalar('POST', 'v3/trigger/abandonedcart', [], $trigger->toArray()));
    }
}
