# Changelog

## 2.0.0 - 2026-11-20

### Breaking changes

- Update imports and type hints for the two existing models that moved:
  - `CleverReach\SDK\Model\GroupModel` → `CleverReach\SDK\Model\Groups\GroupModel`
  - `CleverReach\SDK\Model\ReceiverModel` → `CleverReach\SDK\Model\Receivers\ReceiverModel`
  `CleverReach\SDK\Model\AbstractModel` keeps its namespace.
- If you implement `ApiRequestorInterface`, add `requestScalar()` alongside `request()`.
- Include the API prefix in raw `request()` and `requestScalar()` paths. For example, replace `request('GET', 'groups')` with `request('GET', 'v3/groups')`. Flow endpoints can now be called directly with paths such as `flow/flow`.
- Remove the `/v3/` suffix from custom `baseUri` values. REST v3, Flow, and webhook requests now share that base, including their authentication headers.

### Added

- Create groups, insert or update receivers in bulk, delete individual receivers or batches, look up receivers within a group, filter by email, and manage and validate blacklist entries.
- List, create, and update attributes, segments, and dynamic content. Delete segments and dynamic content.
- Fetch forms, list them by group, create them from templates, and send form emails. Create and trigger abandoned-cart automations.
- List, fetch, create, and delete flows, retrieve their embed code, and send double opt-in confirmation emails.
- Fetch group statistics, count receivers by tag, and retrieve mailing reports.
- Fetch payment plans, active receiver counts, and client users. Ping and validate the API and retrieve current account details.
- Use `webhookEvents()` to register and delete event webhooks under `/hooks/`, and `syncSettings()` to update OAuth synchronization settings.
- Use `requestScalar()` to call endpoints returning a single JSON value, such as a count or ping string. `request()` still returns arrays. Both methods take endpoint paths, not absolute URLs.

## 1.1.0 - 2026-08-04

### Added

- OAuth 2.0 authorization code flow, including state validation, token exchange, refresh, and revocation.
- Configurable token storage with in-memory and file-based implementations.
- Token provider support in `CleverReachClient`, with one refresh and retry on HTTP 401 when a provider is configured.

## 1.0.0 - 2026-06-08

### Added

- Initial release with static API token authentication and raw REST API requests.
- Typed services to list and fetch groups, list receivers in a group, and look up receivers by ID or email address.
