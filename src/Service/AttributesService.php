<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Collection\ModelCollection;
use CleverReach\SDK\Model\Attributes\AttributeModel;
use CleverReach\SDK\Model\Attributes\AttributeRequest;

final class AttributesService extends AbstractService
{
    /** @return ModelCollection<AttributeModel> */
    public function all(): ModelCollection {
        return $this->collection($this->requestor->request('GET', 'v3/attributes'), AttributeModel::class);
    }

    public function create(AttributeRequest $field): AttributeModel {
        $response = $this->requestor->request('POST', 'v3/attributes', [], $field->toArray());

        return AttributeModel::fromArray($this->firstRow($response));
    }

    public function update(int|string $id, AttributeRequest $field): AttributeModel {
        $response = $this->requestor->request('PUT', "v3/attributes/{$id}", [], $field->toArray());

        return AttributeModel::fromArray($this->firstRow($response));
    }

    public function delete(int|string $id): void {
        $this->requireSuccess(
            $this->requestor->requestScalar('DELETE', "v3/attributes/{$id}"),
            'CleverReach did not confirm the attribute deletion.'
        );
    }
}
