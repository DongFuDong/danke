# RoomCenter Master Data

## Scope

D1-01 defines only room master data:

- `room_types`
- `rooms`
- `room_tags`
- `room_tag_relations`

It deliberately does not store:

- pricing
- device bindings
- runtime room state
- current orders

## Room Field Boundary

Display fields:

- `name`
- `code`
- `display_meta`
- `sort`

Business judgement fields:

- `store_id`
- `room_type_id`
- `capacity`
- `status`
- `enabled_flag`
- `decision_meta`

Runtime truth stays outside `rooms`:

- room state -> `room_status_projections`
- room state history -> `room_state_logs`
- current order -> order / projection layer

## Runtime State Boundary

Runtime room state must change only through:

- `RoomStateService`
- `RoomStateMachine`
- `room_state_logs`

Business code must not complete a room-state workflow by writing `rooms.status` directly.
