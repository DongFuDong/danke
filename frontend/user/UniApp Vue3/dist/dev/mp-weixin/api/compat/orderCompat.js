"use strict";
const utils_orderStatus = require("../../utils/orderStatus.js");
function readString(value) {
  return typeof value === "string" && value.trim() !== "" ? value : null;
}
function readLegacyId(value) {
  if (typeof value === "string" && value.trim() !== "") {
    return value;
  }
  if (typeof value === "number" && Number.isFinite(value)) {
    return value;
  }
  return null;
}
function readAmount(resource, directField, nestedField) {
  const directValue = resource[directField];
  if (typeof directValue === "string" && directValue.trim() !== "") {
    return directValue;
  }
  if (typeof directValue === "number" && Number.isFinite(directValue)) {
    return directValue.toFixed(2);
  }
  const nestedValue = resource[nestedField];
  if (typeof nestedValue === "object" && nestedValue !== null) {
    const amount = nestedValue.actual_paid;
    if (typeof amount === "string" && amount.trim() !== "") {
      return amount;
    }
    if (typeof amount === "number" && Number.isFinite(amount)) {
      return amount.toFixed(2);
    }
  }
  return null;
}
function readName(resource, directField, nestedField) {
  const directValue = readString(resource[directField]);
  if (directValue) {
    return directValue;
  }
  const nestedValue = resource[nestedField];
  if (typeof nestedValue === "object" && nestedValue !== null && "name" in nestedValue) {
    return readString(nestedValue.name);
  }
  return null;
}
function attachLegacyOrderCompat(order) {
  const orderNo = readString(order.order_no);
  const legacyOrderId = readLegacyId(order.legacy_order_id) ?? readLegacyId(order.legacyOrderId) ?? readLegacyId(order.order_game_id) ?? readLegacyId(order.orderGameId);
  const statusText = readString(order.status_text) || utils_orderStatus.getOrderStatusText(readString(order.status));
  const roomName = readName(order, "room_name", "room");
  const storeName = readName(order, "store_name", "store");
  const actualPayment = readAmount(order, "actual_payment", "amounts") ?? readAmount(order, "payment_amount", "amounts") ?? readAmount(order, "paid_amount", "amounts");
  return {
    ...order,
    legacy: {
      id: legacyOrderId ?? orderNo ?? null,
      oid: orderNo || void 0,
      orderId: legacyOrderId ?? orderNo ?? null,
      orderGameId: legacyOrderId,
      orders_id: legacyOrderId ?? orderNo ?? null,
      status_text: statusText,
      statusText,
      room_name: roomName,
      carportName: roomName,
      store_name: storeName,
      storeName,
      actualPayment
    },
    oid: orderNo || void 0,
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
    available_actions: utils_orderStatus.normalizeAvailableActions(order.available_actions)
  };
}
function attachLegacyBookingCompat(booking) {
  const reservationNo = readString(booking.reservation_no);
  const legacyBookingId = readLegacyId(booking.legacy_booking_id) ?? readLegacyId(booking.legacyBookingId) ?? readLegacyId(booking.prebook_id) ?? readLegacyId(booking.prebookId);
  const statusText = readString(booking.status_text) || utils_orderStatus.getBookingStatusText(readString(booking.status));
  const roomName = readName(booking, "room_name", "room");
  const storeName = readName(booking, "store_name", "store");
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
      storeName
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
    available_actions: utils_orderStatus.normalizeAvailableActions(booking.available_actions)
  };
}
exports.attachLegacyBookingCompat = attachLegacyBookingCompat;
exports.attachLegacyOrderCompat = attachLegacyOrderCompat;
