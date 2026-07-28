# Device Module

## 1. Purpose

The Device module is the new device center skeleton for:

- device identity
- gateway ownership
- binding scope
- capability registry
- unified state snapshots
- device config and logs
- legacy device table compatibility reads

The earlier device command chain remains in this module and is now treated as one downstream capability of the broader device center.

## 2. Core Entities

- `Domain/Entities/Device.php`
  - Canonical device identity record.
  - Holds `device_type_code`, `protocol_profile_code`, parent gateway relation, and high-level status.

- `Domain/Entities/DeviceGateway.php`
  - Canonical gateway record.
  - Represents K500, MQTT bridge, camera cloud platform, cupboard controller, or future gateway carriers.

- `Domain/Entities/DeviceBinding.php`
  - Scope attachment record.
  - Supports store binding, room binding, and public area binding.

- `Domain/Entities/DeviceCapability.php`
  - Declares what a device can do or report.

- `Domain/Entities/DeviceState.php`
  - Unified latest state snapshot for user, merchant, and admin surfaces.

- `Domain/Entities/DeviceConfig.php`
  - Device config placeholder owned by the new device center.

- `Domain/Entities/DeviceLog.php`
  - Append-only device log placeholder.

## 3. Key Enums

- `DeviceKind`
  - Gateway, room device, public device, monitor, storage device, storage slot.

- `DeviceType`
  - High-level family such as gateway, lighting, monitoring, power, storage, and access control.

- `DeviceTypeCode`
  - Readable concrete device type code such as `door_lock`, `gateway_k500`, `camera_monitor`, `cupboard_door`.

- `GatewayType` / `GatewayTypeCode`
  - Broad gateway family and readable gateway code.

- `ProtocolProfileCode`
  - Protocol profile for instruction/state compatibility such as `k500_relay`, `low_device_box`, `hikvision_ezviz`.

- `DeviceStatus`, `OnlineStatus`, `HealthStatus`, `SwitchStatus`, `StateConfidence`
  - Shared status language for all surfaces.

## 4. Repository Layer

New device center repositories are intentionally in-memory placeholders for C52:

- `DeviceRepositoryInterface`
- `DeviceGatewayRepositoryInterface`
- `DeviceBindingRepositoryInterface`
- `DeviceCapabilityRepositoryInterface`
- `DeviceStateRepositoryInterface`
- `DeviceConfigRepositoryInterface`
- `DeviceLogRepositoryInterface`

Current basic implementations live under `Infrastructure/Repositories/`:

- `InMemoryDeviceRepository`
- `InMemoryDeviceGatewayRepository`
- `InMemoryDeviceBindingRepository`
- `InMemoryDeviceCapabilityRepository`
- `InMemoryDeviceStateRepository`
- `InMemoryDeviceConfigRepository`
- `InMemoryDeviceLogRepository`

This keeps future code off the old controller and old tables while still leaving room to swap in Eloquent persistence later.

## 5. Application Services

- `DeviceRegistryService`
  - New truth write entry for device and gateway registration.

- `DeviceBindingService`
  - Owns store, room, and public area bindings.
  - Also exposes `carport_ids` split support for legacy room fan-out.

- `DeviceCatalogService`
  - Canonical device read entry.
  - Filters by store, room, device type, and gateway.
  - Prefers new truth and falls back to legacy adapter only when needed.

- `DeviceQueryService`
  - Thin read facade for query-oriented callers.

- `DeviceStateService`
  - Unified state read/write entry for user, merchant, and admin surfaces.

- `DeviceConfigService`
  - Config placeholder owned by the new device center.

- `DeviceLogService`
  - Append-only log placeholder owned by the new device center.

## 6. Projection and Compatibility

- `Application/Projectors/DeviceStateProjector.php`
  - Reserved projection entry for `device_receipts`, `heartbeat`, and `callback`.
  - Idempotent by `projection_key`.

- `Application/Adapters/LegacyDeviceReadAdapter.php`
  - Reads old rows and maps them into unified `DeviceDTO`.
  - Covers:
    - `hy_store_device`
    - `hy_store_monitor`
    - `hy_store_control`
    - `hy_store_jiankong`
    - `hy_store_cupboard_device`
    - `hy_store_cupboard_door`

Compatibility rules already encoded in the adapter:

- `type` / `sub_type` -> `device_type_code`
- `lock_type` -> `protocol_profile_code`
- `k500_device_id` or `gateway_device_id` -> parent gateway relation
- `carport_ids` -> multiple `device_bindings`

## 7. Source Priority

The new device center read rule is:

1. read from new truth repositories first
2. if no matching new truth device exists, use `LegacyDeviceReadAdapter`

This is the transition contract for future device development. New work should not keep depending on old device controllers or old table reads directly.

## 8. Existing Command Chain

The device command center skeleton is now also in place for C53:

- `Application/Services/DeviceCommandApplicationService.php`
  - Unified business ingress for device command acceptance, validation, idempotency, persistence, and dispatch.

- `Application/Services/CommandDispatcher.php`
  - Routes normalized command context into the correct protocol adapter.

- `Application/Support/AdapterResolver.php`
  - Resolves adapters by `protocol_profile_code`, `protocol_type`, `control_path_code`, then device shape fallback.

- `Application/Support/ProtocolPayloadBuilder.php`
  - Builds transport payloads centrally so business code no longer hand-assembles MQTT topics, JSON, or vendor request bodies.

- `Application/Adapters/LegacyDeviceCommandCompatAdapter.php`
  - Converts legacy `/api/device/**`, `/api/alliance/**`, and cleaning control payloads into unified command requests.

- `Application/Adapters/*Adapter.php`
  - Skeleton adapters for K500, legacy coordinator, door access, aircon companion, cupboard, and monitor control paths.

- `Application/Services/DeviceCommandLogService.php`
  - Unified command log append entry.

The following pre-existing files stay valid and remain part of the module:

- `Application/Services/DeviceCommandService.php`
- `Domain/Contracts/DeviceCommandRepositoryInterface.php`
- `Domain/Contracts/DeviceCommandLogRepositoryInterface.php`
- `Domain/StateMachines/DeviceCommandStateMachine.php`
- `Infrastructure/Gateways/*`

The command chain should be treated as a downstream action layer hanging off the device center model, not as the device center itself.
