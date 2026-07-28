import { getBookingStatusText, getOrderStatusText, normalizeAvailableActions } from '../../utils/orderStatus';

export interface LegacyOrderCompat {
  id?: string | number | null;
  oid?: string;
  orderId?: string | number | null;
  orderGameId?: string | number | null;
  orders_id?: string | number | null;
  status_text: string;
  statusText: string;
  room_name?: string | null;
  carportName?: string | null;
  store_name?: string | null;
  storeName?: string | null;
  actualPayment?: string | null;
}

export interface LegacyBookingCompat {
  reservationId?: string | number | null;
  prebookId?: string | number | null;
  prebook_id?: string | number | null;
  status_text: string;
  statusText: string;
  room_name?: string | null;
  carportName?: string | null;
  store_name?: string | null;
  storeName?: string | null;
}

export type CompatibleOrder<T extends Record<string, unknown>> = T & {
  legacy: LegacyOrderCompat;
  oid?: string;
  orderId?: string | number | null;
  orderGameId?: string | number | null;
  orders_id?: string | number | null;
  status_text: string;
  statusText: string;
  room_name?: string | null;
  carportName?: string | null;
  store_name?: string | null;
  storeName?: string | null;
  actualPayment?: string | null;
  available_actions: string[];
};

export type CompatibleBooking<T extends Record<string, unknown>> = T & {
  legacy: LegacyBookingCompat;
  reservationId?: string | number | null;
  prebookId?: string | number | null;
  prebook_id?: string | number | null;
  status_text: string;
  statusText: string;
  room_name?: string | null;
  carportName?: string | null;
  store_name?: string | null;
  storeName?: string | null;
  available_actions: string[];
};

function readString(value: unknown): string | null {
  return typeof value === 'string' && value.trim() !== '' ? value : null;
}

function readLegacyId(value: unknown): string | number | null {
  if (typeof value === 'string' && value.trim() !== '') {
    return value;
  }

  if (typeof value === 'number' && Number.isFinite(value)) {
    return value;
  }

  return null;
}

function readAmount(resource: Record<string, unknown>, directField: string, nestedField?: string): string | null {
  const directValue = resource[directField];

  if (typeof directValue === 'string' && directValue.trim() !== '') {
    return directValue;
  }

  if (typeof directValue === 'number' && Number.isFinite(directValue)) {
    return directValue.toFixed(2);
  }

  if (!nestedField) {
    return null;
  }

  const nestedValue = resource[nestedField];

  if (typeof nestedValue === 'object' && nestedValue !== null) {
    const amount = (nestedValue as Record<string, unknown>).actual_paid;

    if (typeof amount === 'string' && amount.trim() !== '') {
      return amount;
    }

    if (typeof amount === 'number' && Number.isFinite(amount)) {
      return amount.toFixed(2);
    }
  }

  return null;
}

function readName(resource: Record<string, unknown>, directField: string, nestedField: string): string | null {
  const directValue = readString(resource[directField]);

  if (directValue) {
    return directValue;
  }

  const nestedValue = resource[nestedField];

  if (typeof nestedValue === 'object' && nestedValue !== null && 'name' in nestedValue) {
    return readString((nestedValue as { name?: unknown }).name);
  }

  return null;
}

export function attachLegacyOrderCompat<T extends Record<string, unknown>>(order: T): CompatibleOrder<T> {
  const orderNo = readString(order.order_no);
  const legacyOrderId =
    readLegacyId(order.legacy_order_id) ??
    readLegacyId(order.legacyOrderId) ??
    readLegacyId(order.order_game_id) ??
    readLegacyId(order.orderGameId);
  const statusText = readString(order.status_text) || getOrderStatusText(readString(order.status));
  const roomName = readName(order, 'room_name', 'room');
  const storeName = readName(order, 'store_name', 'store');
  const actualPayment =
    readAmount(order, 'actual_payment', 'amounts') ??
    readAmount(order, 'payment_amount', 'amounts') ??
    readAmount(order, 'paid_amount', 'amounts');

  return {
    ...order,
    legacy: {
      id: legacyOrderId ?? orderNo ?? null,
      oid: orderNo || undefined,
      orderId: legacyOrderId ?? orderNo ?? null,
      orderGameId: legacyOrderId,
      orders_id: legacyOrderId ?? orderNo ?? null,
      status_text: statusText,
      statusText,
      room_name: roomName,
      carportName: roomName,
      store_name: storeName,
      storeName,
      actualPayment,
    },
    oid: orderNo || undefined,
    orderId: legacyOrderId ?? orderNo ?? null,
    orderGameId: legacyOrderId,
    orders_id: legacyOrderId ?? orderNo ?? null,
    status_text: statusText,
    statusText,
    room_name: roomName,
    carportName: roomName,
    store_name: storeName,
    storeName,
    actualPayment,
    available_actions: normalizeAvailableActions(order.available_actions),
  };
}

export function attachLegacyBookingCompat<T extends Record<string, unknown>>(booking: T): CompatibleBooking<T> {
  const reservationNo = readString(booking.reservation_no);
  const legacyBookingId =
    readLegacyId(booking.legacy_booking_id) ??
    readLegacyId(booking.legacyBookingId) ??
    readLegacyId(booking.prebook_id) ??
    readLegacyId(booking.prebookId);
  const statusText = readString(booking.status_text) || getBookingStatusText(readString(booking.status));
  const roomName = readName(booking, 'room_name', 'room');
  const storeName = readName(booking, 'store_name', 'store');

  return {
    ...booking,
    legacy: {
      reservationId: legacyBookingId ?? reservationNo ?? null,
      prebookId: legacyBookingId,
      prebook_id: legacyBookingId,
      status_text: statusText,
      statusText,
      room_name: roomName,
      carportName: roomName,
      store_name: storeName,
      storeName,
    },
    reservationId: legacyBookingId ?? reservationNo ?? null,
    prebookId: legacyBookingId,
    prebook_id: legacyBookingId,
    status_text: statusText,
    statusText,
    room_name: roomName,
    carportName: roomName,
    store_name: storeName,
    storeName,
    available_actions: normalizeAvailableActions(booking.available_actions),
  };
}
