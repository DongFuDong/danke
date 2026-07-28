import { getOrderStatusText, getRoomStatusText, normalizeAvailableActions } from '../../utils/orderStatus';

export interface LegacyMerchantOrderCompat {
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
  memberId?: string | number | null;
  nickname?: string | null;
  mobile?: string | null;
  headimg?: string | null;
  outTradeNo?: string | null;
  createTime?: string | null;
  time?: string | null;
  totalMoney?: string | null;
  paymentAmount?: string | null;
  refundAmount?: string | null;
}

export type CompatibleMerchantOrder<T extends Record<string, unknown>> = T & {
  legacy: LegacyMerchantOrderCompat;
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
  memberId?: string | number | null;
  nickname?: string | null;
  mobile?: string | null;
  headimg?: string | null;
  outTradeNo?: string | null;
  createTime?: string | null;
  time?: string | null;
  totalMoney?: string | null;
  paymentAmount?: string | null;
  refundAmount?: string | null;
  available_actions: string[];
};

export interface LegacyMerchantBoardRoomCompat {
  id?: string | number | null;
  carportId?: string | number | null;
  carportName?: string | null;
  status?: string | null;
  statusText: string;
  categoryName?: string | null;
  orderNo?: string | null;
  orderId?: string | number | null;
  reservationNo?: string | null;
}

export type CompatibleMerchantBoardRoom<T extends Record<string, unknown>> = T & {
  legacy: LegacyMerchantBoardRoomCompat;
  id?: string | number | null;
  room_id?: string | number | null;
  carportId?: string | number | null;
  room_name?: string | null;
  carportName?: string | null;
  status?: string | null;
  status_text: string;
  statusText: string;
  categoryName?: string | null;
  orderNo?: string | null;
  orderId?: string | number | null;
  reservationNo?: string | null;
  available_actions: string[];
};

function readString(value: unknown): string | null {
  return typeof value === 'string' && value.trim() !== '' ? value : null;
}

function readFiniteNumber(value: unknown): number | null {
  return typeof value === 'number' && Number.isFinite(value) ? value : null;
}

function readId(value: unknown): string | number | null {
  const stringValue = readString(value);

  if (stringValue) {
    return stringValue;
  }

  return readFiniteNumber(value);
}

function readDecimal(value: unknown): string | null {
  const stringValue = readString(value);

  if (stringValue) {
    return stringValue;
  }

  const numberValue = readFiniteNumber(value);
  return numberValue === null ? null : numberValue.toFixed(2);
}

function readObject(value: unknown): Record<string, unknown> | null {
  return typeof value === 'object' && value !== null ? (value as Record<string, unknown>) : null;
}

function readNestedString(resource: Record<string, unknown>, nestedKey: string, keys: string[]): string | null {
  const nested = readObject(resource[nestedKey]);

  if (!nested) {
    return null;
  }

  for (const key of keys) {
    const value = readString(nested[key]);

    if (value) {
      return value;
    }
  }

  return null;
}

function readNestedId(resource: Record<string, unknown>, nestedKey: string, keys: string[]): string | number | null {
  const nested = readObject(resource[nestedKey]);

  if (!nested) {
    return null;
  }

  for (const key of keys) {
    const value = readId(nested[key]);

    if (value !== null) {
      return value;
    }
  }

  return null;
}

function readNestedDecimal(resource: Record<string, unknown>, nestedKey: string, keys: string[]): string | null {
  const nested = readObject(resource[nestedKey]);

  if (!nested) {
    return null;
  }

  for (const key of keys) {
    const value = readDecimal(nested[key]);

    if (value) {
      return value;
    }
  }

  return null;
}

function readName(resource: Record<string, unknown>, directKeys: string[], nestedKey?: string): string | null {
  for (const directKey of directKeys) {
    const directValue = readString(resource[directKey]);

    if (directValue) {
      return directValue;
    }
  }

  if (!nestedKey) {
    return null;
  }

  return readNestedString(resource, nestedKey, ['name', 'title']);
}

export function attachLegacyMerchantOrderCompat<T extends Record<string, unknown>>(order: T): CompatibleMerchantOrder<T> {
  const orderNo = readString(order.order_no);
  const legacyOrderId =
    readId(order.legacy_order_id) ??
    readId(order.legacyOrderId) ??
    readId(order.order_game_id) ??
    readId(order.orderGameId);
  const statusText =
    readString(order.status_text) ??
    readString(order.display_status) ??
    getOrderStatusText(readString(order.status));
  const roomName = readName(order, ['room_name', 'carport_name'], 'room');
  const storeName = readName(order, ['store_name'], 'store');
  const memberId = readId(order.member_id) ?? readNestedId(order, 'member', ['id', 'member_id']);
  const nickname =
    readString(order.member_nickname) ??
    readNestedString(order, 'member', ['nickname', 'name']) ??
    readString(order.nickname);
  const mobile =
    readString(order.member_mobile) ??
    readNestedString(order, 'member', ['mobile', 'phone']) ??
    readString(order.mobile);
  const headimg =
    readString(order.headimg) ??
    readNestedString(order, 'member', ['avatar_url', 'headimg', 'headimgurl']) ??
    readString(order.avatar_url);
  const outTradeNo =
    readString(order.out_trade_no) ??
    readNestedString(order, 'latest_payment', ['transaction_no', 'out_trade_no']) ??
    readNestedString(order, 'payment', ['transaction_no', 'out_trade_no']);
  const createTime = readString(order.created_at) ?? readString(order.create_time);
  const time =
    readString(order.display_time) ??
    readString(order.started_at) ??
    readString(order.start_at) ??
    readString(order.expected_end_at);
  const totalMoney =
    readDecimal(order.total_money) ??
    readDecimal(order.original_price) ??
    readNestedDecimal(order, 'amounts', ['original_price', 'payable_amount', 'total_amount']);
  const paymentAmount =
    readDecimal(order.payment_amount) ??
    readDecimal(order.actual_payment) ??
    readNestedDecimal(order, 'amounts', ['actual_paid', 'payment_amount', 'paid_amount']);
  const refundAmount =
    readDecimal(order.refund_amount) ??
    readDecimal(order.refund_money) ??
    readNestedDecimal(order, 'amounts', ['refund_total', 'refund_amount']);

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
      memberId,
      nickname,
      mobile,
      headimg,
      outTradeNo,
      createTime,
      time,
      totalMoney,
      paymentAmount,
      refundAmount,
    },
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
    memberId,
    nickname,
    mobile,
    headimg,
    outTradeNo,
    createTime,
    time,
    totalMoney,
    paymentAmount,
    refundAmount,
    available_actions: normalizeAvailableActions(order.available_actions),
  };
}

export function attachLegacyMerchantBoardRoomCompat<T extends Record<string, unknown>>(
  item: T,
): CompatibleMerchantBoardRoom<T> {
  const room = readObject(item.room) || item;
  const roomId = readId(room.id) ?? readId((item as Record<string, unknown>).room_id);
  const roomName = readName(room, ['name', 'room_name', 'carport_name']);
  const roomStatus = readString(room.status) ?? readString((item as Record<string, unknown>).status);
  const statusText =
    readString(room.status_text) ??
    readString((item as Record<string, unknown>).status_text) ??
    getRoomStatusText(roomStatus);
  const categoryName =
    readString(room.category_name) ??
    readString((item as Record<string, unknown>).category_name) ??
    readNestedString(room, 'category', ['name']);
  const currentOrder = readObject((item as Record<string, unknown>).current_order);
  const nextReservation = readObject((item as Record<string, unknown>).next_reservation);
  const orderNo = currentOrder ? readString(currentOrder.order_no) : null;
  const orderId = currentOrder ? readId(currentOrder.legacy_order_id) ?? readId(currentOrder.order_no) : null;
  const reservationNo = nextReservation ? readString(nextReservation.reservation_no) : null;

  return {
    ...item,
    legacy: {
      id: roomId,
      carportId: roomId,
      carportName: roomName,
      status: roomStatus,
      statusText,
      categoryName,
      orderNo,
      orderId,
      reservationNo,
    },
    id: roomId,
    room_id: roomId,
    carportId: roomId,
    room_name: roomName,
    carportName: roomName,
    status: roomStatus,
    status_text: statusText,
    statusText,
    categoryName,
    orderNo,
    orderId,
    reservationNo,
    available_actions: normalizeAvailableActions((item as Record<string, unknown>).available_actions),
  };
}
