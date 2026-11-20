<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Model\Reports\ReportModel;

final class ReportsService extends AbstractService
{
    public function get(int|string $mailingId): ReportModel {
        $response = $this->requestor->request('GET', "v3/reports/{$mailingId}");

        return ReportModel::fromArray($this->firstRow($response));
    }
}
