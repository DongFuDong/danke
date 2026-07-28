"use strict";
function readString(...values) {
  for (const value of values) {
    if (typeof value === "string" && value.trim() !== "") {
      return value.trim();
    }
    if (typeof value === "number" && Number.isFinite(value)) {
      return String(value);
    }
  }
  return "";
}
function readFromDetail(detail) {
  if (!detail) {
    return "";
  }
  return readString(
    detail.reservation.orderId,
    detail.reservation.order_id,
    detail.reservation.gameOrderId,
    detail.reservation.game_order_id
  );
}
function resolveOrderNoFromBookingAction(action) {
  var _a, _b, _c, _d, _e, _f;
  if (!action) {
    return "";
  }
  return readString(
    (_a = action.payment_intent) == null ? void 0 : _a.resource_no,
    (_b = action.payment_intent) == null ? void 0 : _b.order_no,
    (_c = action.reservation) == null ? void 0 : _c.orderId,
    (_d = action.reservation) == null ? void 0 : _d.order_id,
    (_e = action.reservation) == null ? void 0 : _e.gameOrderId,
    (_f = action.reservation) == null ? void 0 : _f.game_order_id,
    readFromDetail(action.detail)
  );
}
exports.resolveOrderNoFromBookingAction = resolveOrderNoFromBookingAction;
