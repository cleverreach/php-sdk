<?php

declare(strict_types=1);

namespace CleverReach\SDK\Service;

use CleverReach\SDK\Collection\ModelCollection;
use CleverReach\SDK\Enum\SortOrder;
use CleverReach\SDK\Exception\CleverReachException;
use CleverReach\SDK\Model\Flows\FlowEmbedModel;
use CleverReach\SDK\Model\Flows\FlowModel;
use CleverReach\SDK\Model\Flows\FlowRequest;
use CleverReach\SDK\Model\Flows\FlowSendRequest;

final class FlowsService extends AbstractService
{
    /**
     * @param null|'name'|'playbook'|'lastupdate' $order
     * @return ModelCollection<FlowModel>
     */
    public function all(?string $playbook = null, ?string $order = null, ?SortOrder $direction = null): ModelCollection {
        $response = $this->requestor->request('GET', 'flow/flow', [
            'playbook' => $playbook,
            'order' => $order,
            'dir' => $direction === null ? null : strtolower($direction->value),
        ]);

        return $this->collection($response, FlowModel::class);
    }

    public function get(int|string $id): FlowModel {
        return FlowModel::fromArray($this->firstRow($this->requestor->request('GET', $this->flowPath($id))));
    }

    public function embedded(int|string $id): FlowEmbedModel {
        $response = $this->requestor->request('GET', $this->flowPath($id).'/embedded');

        return FlowEmbedModel::fromArray($this->firstRow($response));
    }

    public function create(FlowRequest $flow): FlowModel {
        $response = $this->requestor->request('POST', 'flow/flow', [], $flow->toArray());

        return FlowModel::fromArray($this->firstRow($response));
    }

    public function delete(int|string $id): bool {
        $response = $this->requestor->requestScalar('DELETE', $this->flowPath($id));
        if (!is_bool($response)) {
            throw new CleverReachException('Expected a boolean response when deleting a CleverReach flow.');
        }

        return $response;
    }

    public function send(int|string $id, FlowSendRequest $request): string {
        $response = $this->requestor->requestScalar('POST', $this->flowPath($id).'/send', [], $request->toArray());
        if (!is_string($response)) {
            throw new CleverReachException('Expected a string response when sending a CleverReach flow confirmation email.');
        }

        return $response;
    }

    private function flowPath(int|string $id): string {
        $id = (string)$id;
        if (in_array($id, ['', '.', '..'], true)) {
            throw new \InvalidArgumentException('Flow ID must be a non-empty path segment other than "." or "..".');
        }

        return 'flow/flow/'.rawurlencode($id);
    }
}
