<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Collection\ModelCollection;
use CleverReach\SDK\Model\DynamicContent\DynamicContentModel;
use CleverReach\SDK\Model\DynamicContent\DynamicContentRequest;

final class DynamicContentService extends AbstractService
{
    /** @return ModelCollection<DynamicContentModel> */
    public function all(): ModelCollection {
        return $this->collection($this->requestor->request('GET', 'v3/mycontent'), DynamicContentModel::class);
    }

    public function create(DynamicContentRequest $content): DynamicContentModel {
        $response = $this->requestor->request('POST', 'v3/mycontent', [], $content->toArray());

        return DynamicContentModel::fromArray($this->firstRow($response));
    }

    public function update(int|string $id, DynamicContentRequest $content): DynamicContentModel {
        $response = $this->requestor->request('PUT', "v3/mycontent/{$id}", [], $content->toArray());

        return DynamicContentModel::fromArray($this->firstRow($response));
    }

    public function delete(int|string $id): void {
        $this->requireSuccess(
            $this->requestor->requestScalar('DELETE', "v3/mycontent/{$id}"),
            'Expected a successful response when deleting CleverReach dynamic content.'
        );
    }
}
