"use strict";
const utils_orderStatus = require("../../utils/orderStatus.js");
function readString(value) {
  return typeof value === "string" && value.trim() !== "" ? value : null;
}
function readFiniteNumber(value) {
  return typeof value === "number" && Number.isFinite(value) ? value : null;
}
function readId(value) {
  const stringValue = readString(value);
  if (stringValue) {
    return stringValue;
  }
  return readFiniteNumber(value);
}
function readDecimal(value) {
  const stringValue = readString(value);
  if (stringValue) {
    return stringValue;
  }
  const numberValue = readFiniteNumber(value);
  return numberValue === null ? null : numberValue.toFixed(2);
}
function readObject(value) {
  return typeof value === "object" && value !== null ? value : null;
}
function readNestedString(resource, nestedKey, keys) {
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
function readNestedId(resource, nestedKey, keys) {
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
function readNestedDecimal(resource, nestedKey, keys) {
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
function readName(resource, directKeys, nestedKey) {
  for (const directKey of directKeys) {
    const directValue = readString(resource[directKey]);
    if (directValue) {
      return directValue;
    }
  }
  if (!nestedKey) {
    return null;
  }
  return readNestedString(resource, nestedKey, ["name", "title"]);
}
function attachLegacyMerchantOrderCompat(order) {
  const orderNo = readString(order.order_no);
  const legacyOrderId = readId(order.legacy_order_id) ?? readId(order.legacyOrderId) ?? readId(order.order_game_id) ?? readId(order.orderGameId);
  const statusText = readString(order.status_text) ?? readString(order.display_status) ?? utils_orderStatus.getOrderStatusText(readString(order.status));
  const roomName = readName(order, ["room_name", "carport_name"], "room");
  const storeName = readName(order, ["store_name"], "store");
  const memberId = readId(order.member_id) ?? readNestedId(order, "member", ["id", "member_id"]);
  const nickname = readString(order.member_nickname) ?? readNestedString(order, "member", ["nickname", "name"]) ?? readString(order.nickname);
  const mobile = readString(order.member_mobile) ?? readNestedString(order, "member", ["mobile", "phone"]) ?? readString(order.mobile);
  const headimg = readString(order.headimg) ?? readNestedString(order, "member", ["avatar_url", "headimg", "headimgurl"]) ?? readString(order.avatar_url);
  const outTradeNo = readString(order.out_trade_no) ?? readNestedString(order, "latest_payment", ["transaction_no", "out_trade_no"]) ?? readNestedString(order, "payment", ["transaction_no", "out_trade_no"]);
  const createTime = readString(order.created_at) ?? readString(order.create_time);
  const time = readString(order.display_time) ?? readString(order.started_at) ?? readString(order.start_at) ?? readString(order.expected_end_at);
  const totalMoney = readDecimal(order.total_money) ?? readDecimal(order.original_price) ?? readNestedDecimal(order, "amounts", ["original_price", "payable_amount", "total_amount"]);
  const paymentAmount = readDecimal(order.payment_amount) ?? readDecimal(order.actual_payment) ?? readNestedDecimal(order, "amounts", ["actual_paid", "payment_amount", "paid_amount"]);
  const refundAmount = readDecimal(order.refund_amount) ?? readDecimal(order.refund_money) ?? readNestedDecimal(order, "amounts", ["refund_total", "refund_amount"]);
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
      memberId,
      nickname,
      mobile,
      headimg,
      outTradeNo,
      createTime,
      time,
      totalMoney,
      paymentAmount,
      refundAmount
    },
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
    available_actions: utils_orderStatus.normalizeAvailableActions(order.available_actions)
  };
}
function attachLegacyMerchantBoardRoomCompat(item) {
  const room = readObject(item.room) || item;
  const roomId = readId(room.id) ?? readId(item.room_id);
  const roomName = readName(room, ["name", "room_name", "carport_name"]);
  const roomStatus = readString(room.status) ?? readString(item.status);
  const statusText = readString(room.status_text) ?? readString(item.status_text) ?? utils_orderStatus.getRoomStatusText(roomStatus);
  const categoryName = readString(room.category_name) ?? readString(item.category_name) ?? readNestedString(room, "category", ["name"]);
  const currentOrder = readObject(item.current_order);
  const nextReservation = readObject(item.next_reservation);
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
      reservationNo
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
    available_actions: utils_orderStatus.normalizeAvailableActions(item.available_actions)
  };
}
exports.attachLegacyMerchantBoardRoomCompat = attachLegacyMerchantBoardRoomCompat;
exports.attachLegacyMerchantOrderCompat = attachLegacyMerchantOrderCompat;
