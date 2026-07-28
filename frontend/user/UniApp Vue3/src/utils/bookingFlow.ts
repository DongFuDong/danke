import type { BookingActionResponse, BookingDetailEnvelope } from '@/api';

function readString(...values: unknown[]): string {
  for (const value of values) {
    if (typeof value === 'string' && value.trim() !== '') {
      return value.trim();
    }

    if (typeof value === 'number' && Number.isFinite(value)) {
      return String(value);
    }
  }

  return '';
}

function readFromDetail(detail: BookingDetailEnvelope | null | undefined): string {
  if (!detail) {
    return '';
  }

  return readString(
    detail.reservation.orderId,
    detail.reservation.order_id,
    detail.reservation.gameOrderId,
    detail.reservation.game_order_id,
  );
}

export function resolveOrderNoFromBookingAction(action: BookingActionResponse | null | undefined): string {
  if (!action) {
    return '';
  }

  return readString(
    action.payment_intent?.resource_no,
    action.payment_intent?.order_no,
    action.reservation?.orderId,
    action.reservation?.order_id,
    action.reservation?.gameOrderId,
    action.reservation?.game_order_id,
    readFromDetail(action.detail),
  );
}
