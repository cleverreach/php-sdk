<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Collection\ModelCollection;
use CleverReach\SDK\Model\Segments\SegmentModel;
use CleverReach\SDK\Model\Segments\SegmentRequest;

final class SegmentsService extends AbstractService
{
    /** @return ModelCollection<SegmentModel> */
    public function all(int $groupId): ModelCollection {
        $response = $this->requestor->request('GET', "v3/groups/{$groupId}/filters");

        return $this->collection($response, SegmentModel::class);
    }

    public function create(int $groupId, SegmentRequest $segment): SegmentModel {
        $response = $this->requestor->request('POST', "v3/groups/{$groupId}/filters", [], $segment->toArray());

        return SegmentModel::fromArray($this->firstRow($response));
    }

    public function update(int $groupId, int|string $segmentId, SegmentRequest $segment): SegmentModel {
        $response = $this->requestor->request(
            'PUT',
            "v3/groups/{$groupId}/filters/{$segmentId}",
            [],
            $segment->toArray()
        );

        return SegmentModel::fromArray($this->firstRow($response));
    }

    public function delete(int $groupId, int|string $segmentId): void {
        $this->requireSuccess(
            $this->requestor->requestScalar('DELETE', "v3/groups/{$groupId}/filters/{$segmentId}"),
            'Expected a successful response when deleting a CleverReach segment.'
        );
    }
}
