# Changelog

## Unreleased (2.0.0)

### Breaking changes

- Models now live in feature-specific namespaces. Update imports and type hints when upgrading:
  - `CleverReach\SDK\Model\GroupModel` → `CleverReach\SDK\Model\Groups\GroupModel`
  - `CleverReach\SDK\Model\ReceiverModel` → `CleverReach\SDK\Model\Receivers\ReceiverModel`
- `CleverReach\SDK\Model\AbstractModel` remains in its existing namespace.
- Custom implementations of `ApiRequestorInterface` must also implement `requestScalar()`. The separate `ScalarApiRequestorInterface` has been removed.

### Added

- Typed services for attributes, segments, dynamic content, forms, abandoned-cart automations, webhooks, statistics, client information, API diagnostics, OAuth synchronization settings, and mailing reports.
- Group creation and receiver operations for bulk upserts, individual and bulk deletion, group-scoped lookups, email filtering, and blacklist management.
- Added `CleverReachClient::requestScalar()` so endpoints that return a single value, such as a receiver count or a ping string, can be called directly. `request()` still requires a JSON object or array when the response has a body.

### Changed

- Typed count, ping, and abandoned-cart trigger methods reject unexpected response values instead of silently casting them.

## 1.1.0 - 2026-08-04

### Added

- OAuth 2.0 authorization code flow, including state validation, token exchange, refresh, and revocation.
- Configurable token storage with in-memory and file-based implementations.
- Token provider support in `CleverReachClient`, with one refresh and retry on HTTP 401 when a provider is configured.

## 1.0.0 - 2026-06-08

### Added

- Initial release with static API token authentication and raw REST API requests.
- Typed services to list and fetch groups, list receivers in a group, and look up receivers by ID or email address.
