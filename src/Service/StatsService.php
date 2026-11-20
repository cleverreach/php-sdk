<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Model\Stats\GroupStatsModel;

final class StatsService extends AbstractService
{
    public function group(int $groupId): GroupStatsModel {
        $response = $this->requestor->request('GET', "v3/groups/{$groupId}/stats");

        return GroupStatsModel::fromArray($this->firstRow($response));
    }

    public function countByTag(string $tag, ?int $groupId = null): int {
        $response = $this->requestor->requestScalar('GET', 'v3/tags/count', [
            'tag' => $tag,
            'group_id' => $groupId,
        ]);

        return $this->requireInteger($response);
    }
}
