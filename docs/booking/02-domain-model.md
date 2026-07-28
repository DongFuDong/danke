# Booking Domain Model

## Module Shape

`Booking` is the reservation center for the new system. It owns reservation lifecycle orchestration, slot occupancy coordination, and the reservation-side transfer boundary into order flow.

## Core Domain Objects

### Booking

Primary reservation aggregate draft.

Planned responsibility:

- reservation identity
- member, store, and room references
- start/end time snapshot
- reservation status
- payment and price snapshots
- legacy trace fields for migration

### BookingLock

Represents slot occupancy truth and short-lived hold records.

Planned responsibility:

- room + time range occupancy
- hold token / lock token
- lock state and expiration
- reservation association

### BookingStateLog

Append-only reservation state transition trace.

Planned responsibility:

- from status / to status
- operator or trigger source
- reason and context snapshot
- created-at audit trail

### BookingEvent

Cross-boundary event draft for reservation lifecycle milestones.

Planned responsibility:

- reservation created
- reservation paid
- reservation started
- reservation cancelled
- reservation transferred to order

## Application Service Boundary

### BookingCenter

Owns orchestration only:

- create reservation
- cancel reservation
- start reservation
- expose slot query entry

It must delegate instead of directly performing payment, device, or pricing logic.

### BookingQueryService

Read side only:

- reservation list
- reservation detail
- query-oriented aggregation

### TimeSlotService

Slot truth only:

- query available slots
- assert availability
- hold slots
- confirm slots
- release slots

Pricing is intentionally left outside this service.

### BookingOrderService

Transfer boundary only:

- instant reservation transfer
- due reservation transfer
- explicit delegation to `OrderCenter`

### BookingPaymentService

Payment coordination boundary only:

- create payment intent
- request cancel refund
- react to payment success

### BookingRenewService / BookingRescheduleService / BookingShareService

Focused user-facing reservation flows:

- renewal preview and create
- reschedule preview and commit
- share visitor query and link operations

## Repository Contracts

The skeleton keeps repository contracts intentionally light:

- `BookingRepository`
- `BookingLockRepository`
- `BookingEventRepository`

These interfaces reserve storage boundaries without committing the module to a persistence implementation during C32.
