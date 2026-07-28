# Room To Order Minimum E2E

## Scope

This document records the minimum end-to-end happy path that connects:

- Room
- Booking
- Order
- Payment
- Device
- Billing

The flow is intentionally test-first and uses only fake external adapters:

- `FakePaymentGateway`
- `FakeMqttClient`

## Sequence

1. Admin creates a room through `POST /api/admin/rooms`.
2. User queries room availability through `GET /api/user/rooms/{roomId}/available-slots`.
3. User creates a booking hold through `POST /api/user/bookings/lock`.
4. User creates an order through `POST /api/user/orders`.
   - `Order\Application\Services\OrderApplicationService::createOrder()`
   - `OrderCenter\Application\Services\OrderApplicationService::createBookingOrder()`
   - billing preview snapshot is generated during order creation when billing tables and rules are available.
5. User creates a payment transaction through `POST /api/user/orders/{orderNo}/pay`.
   - `Payment\Application\Services\OrderPaymentService::createOrderPayment()`
   - testing environment resolves `PaymentGateway` to `FakePaymentGateway`.
6. System simulates payment success through `POST /api/callback/wechat/pay`.
   - `Payment\Application\Services\PaymentCallbackService::handleWechatPayCallback()`
   - calls `Order\Application\Services\OrderApplicationService::markPaid()`
   - dispatches `OrderPaid`
   - `Room\Application\Listeners\SyncRoomStateWhenOrderPaidListener` moves room state to `WAIT_USE`.
7. System starts the order through `Order\Application\Services\OrderApplicationService::startOrder()`.
   - dispatches `OrderStarted`
   - `Device\Application\Listeners\DispatchOrderStartedDeviceCommandsListener` creates the open-door command
   - `Room\Application\Listeners\SyncRoomStateWhenOrderStartedListener` moves room state to `IN_USE`
   - `Device\Application\Services\DeviceCommandService` resolves the active room binding and dispatches through `MqttDeviceGateway`
   - testing binds `MqttDeviceGateway` to `FakeMqttClient`, so no real device is used.
8. System simulates device acknowledgement through `POST /api/callback/devices/receipts/k500`.
   - `Device\Application\Services\DeviceAckIngress::ingest()`
   - `Device\Application\Services\DeviceAckHandler::handle()`
   - command status moves from `SENT` to `ACKED`.
9. System confirms finish through `Order\Application\Services\OrderApplicationService::confirmFinish()`.
10. System completes the order through `Order\Application\Services\OrderApplicationService::completeOrder()`.
    - settlement billing snapshot is generated
    - dispatches `OrderCompleted`
    - `Room\Application\Listeners\SyncRoomStateWhenOrderCompletedListener` moves room state to `WAIT_CLEAN`.

## Final Assertions

The end-to-end regression verifies:

- order status reaches `COMPLETED`
- room state reaches `WAIT_CLEAN`
- payment transaction reaches `SUCCEEDED`
- device command is created and reaches `ACKED`
- billing preview and settlement snapshots both exist
- Fake MQTT publish payload contains the target device and order information

