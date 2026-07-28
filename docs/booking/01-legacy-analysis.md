# Booking Legacy Analysis

## Goal

This note fixes the legacy evidence set for C32 so the new `Booking` module keeps the same reservation truth while splitting responsibilities more cleanly.

## Legacy Sources Reviewed

- `superEggshell-server/application/api/controller/Prebook.php`
- `superEggshell-server/application/api/service/PrebookService.php`
- `superEggshell-server/application/common/controller/Prebook.php`
- `superEggshell-server/application/queuejob/PrebookNewOrderJob.php`
- `superEggshell-server/application/command/Prebook2Order.php`

## Legacy Reservation Truth

The old reservation flow is mainly stored in:

- `hy_prebook`
- `hy_prebook_sub`

Observed legacy status semantics:

- `0`: cancelled
- `1`: pending payment
- `2`: wait use / reserved
- `3`: started / in use
- `4`: completed

For slot conflict checks, the old code treats these records as occupied:

- `hy_prebook.status in (2, 3)`
- `hy_prebook_sub.status in (2, 3)`

That occupancy rule is the most important behavioral truth that must survive the move into `booking_locks` and `TimeSlotService`.

## Legacy Responsibility Problems

`PrebookService` currently mixes several concerns in one place:

- reservation creation
- slot availability checks
- temporary occupancy and conflict judgment
- pricing and package price lookup
- payment-related branching
- reservation extension and reschedule logic
- reservation-to-order transfer preparation

`common/controller/Prebook.php` further mixes:

- transfer orchestration
- order-side follow-up handling
- cross-boundary status updates

`PrebookNewOrderJob.php` and `Prebook2Order.php` show that due reservations are eventually transferred to order flow asynchronously, but the boundary is not explicit enough in the old system.

## New Boundary Decisions For C32

The new module skeleton separates that mixed legacy logic into clearer carriers:

- `BookingCenter`: reservation lifecycle orchestration only
- `TimeSlotService`: slot query, occupancy truth, hold/release
- `BookingOrderService`: reservation-to-order transfer boundary
- `BookingPaymentService`: booking-side payment/refund coordination boundary
- `BookingRenewService`: renewal preview and create entry
- `BookingRescheduleService`: reschedule preview and commit entry
- `BookingShareService`: share visitor facade
- `BookingQueryService`: read-model queries only

## Explicit Migration Notes

- Slot truth must move away from direct scattered checks on `hy_prebook` and `hy_prebook_sub`.
- Price calculation must not stay inside slot-truth code.
- Reservation-to-order transfer must become an explicit application service boundary.
- Device commands must not be triggered directly by `BookingCenter`.
- The mapper must preserve enough legacy fields to support later backfill and audit.
