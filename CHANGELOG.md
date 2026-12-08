# Changelog

## 2.0.0 - 2026-12-08

This release expands typed REST API coverage, adds Flow API support, and unifies API routing.

### Breaking changes

- Update imports and type hints for the two existing models that moved:
  - `CleverReach\SDK\Model\GroupModel` → `CleverReach\SDK\Model\Groups\GroupModel`
  - `CleverReach\SDK\Model\ReceiverModel` → `CleverReach\SDK\Model\Receivers\ReceiverModel`
  `CleverReach\SDK\Model\AbstractModel` keeps its namespace.
- If you implement `ApiRequestorInterface`, add `requestScalar()` alongside `request()`.
- REST v3, Flow, and webhook requests now share one `baseUri`. Remove `/v3/` from custom base URIs and include the API prefix in raw request paths, for example `v3/groups` instead of `groups`. Paths must be relative; absolute URLs are rejected.

### Added

- Expanded typed group and receiver operations, including group creation, bulk receiver updates, deletions, lookups, filtering, and blacklist management.
- Typed services to list, create, update, and delete global attributes, segments, and dynamic content.
- Fetch forms, list them by group, create them from templates, and send form emails. Create and trigger abandoned-cart automations.
- Flow API support to list, fetch, create, and delete flows, retrieve their embed code, and send double opt-in confirmation emails.
- Fetch group statistics, count receivers by tag, and retrieve mailing reports.
- Fetch payment plans, active receiver counts, and client users. Ping and validate the API and retrieve current account details.
- Use `webhookEvents()` to register and delete event webhooks under `/hooks/`, and `syncSettings()` to update OAuth synchronization settings.
- Typed request and response models and model collections for the new services.
- Use `requestScalar()` to call endpoints returning a single JSON value, such as a count or ping string. `request()` still returns arrays.

### Fixed

- Check OAuth token revocation responses and delete locally stored tokens only after a successful HTTP response.
- Handle boolean responses for deletion, synchronization settings, and debug validation.

### Documentation

- Correct installation and OAuth examples, and clarify persistent token storage and file-storage precautions.

## 1.1.0 - 2026-08-04

### Added

- OAuth 2.0 authorization code flow, including state validation, token exchange, refresh, and revocation.
- Configurable token storage with in-memory and file-based implementations.
- Token provider support in `CleverReachClient`, with one refresh and retry on HTTP 401 when a provider is configured.

## 1.0.0 - 2026-06-08

### Added

- Initial release with static API token authentication and raw REST API requests.
- Typed services to list and fetch groups, list receivers in a group, and look up receivers by ID or email address.
