# Room To Order Failure Compensation

## Covered failure paths

1. Payment callback amount mismatch:
   - Payment transaction stays `PENDING`
   - Order stays `PENDING_PAYMENT`
   - Room stays `IDLE`
   - No device command is created

2. Paid order cancelled before use:
   - Order moves to `CANCELLED`
   - Booking lock is released with `release_reason=order_cancel`
   - Room hold moves from `WAIT_USE` back to `IDLE`

3. Duplicate payment callback:
   - Payment callback idempotency returns replay response
   - Order payment state is not applied twice
   - Room `WAIT_USE` projection and logs are not duplicated

4. Device start command send failure / ack failure / timeout:
   - Device command is marked `FAILED` or `TIMEOUT`
   - Order start is compensated from `IN_USE` back to `WAIT_USE`
   - Room state is compensated from `IN_USE` back to `WAIT_USE`
   - Compensation is skipped when the command is not an order-start open-door command

5. Duplicate device receipt:
   - Duplicate receipt is deduplicated before business processing
   - Device receipt table does not duplicate records
   - Command status is not rewritten twice

6. Duplicate complete order:
   - Second complete request is rejected by the order state machine
   - Settlement snapshot count remains stable
   - Room `WAIT_CLEAN` transition is not duplicated

## Compensation notes

- Payment failures are handled as non-mutating failures. The system logs callback failure and leaves the order waiting for a valid payment result.
- Cancellation cleanup is done in `Order\Application\Services\OrderApplicationService`, so booking lock release and room hold release happen in the same business facade used by the API.
- Device start compensation is centralized in `OrderStartFailureCompensationService`. It only rolls back order-start commands that came from `OrderStarted`.
- Room rollback for device start failures uses `room_use_start_rolled_back`, which brings the room from `IN_USE` back to `WAIT_USE`.
- If room state tables are unavailable in older tests, `OrderRoomStateCoordinator` still skips gracefully instead of breaking unrelated scenarios.
