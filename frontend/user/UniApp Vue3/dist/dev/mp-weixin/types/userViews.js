"use strict";
const utils_orderStatus = require("../utils/orderStatus.js");
function readRecord(value) {
  return typeof value === "object" && value !== null ? value : {};
}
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
function readNullableString(...values) {
  const value = readString(...values);
  return value === "" ? null : value;
}
function isDefaultRoomCategory(value) {
  return ["默认房型", "默认类型", "默认房间类型", "default", "default room type"].includes(value.trim().toLowerCase());
}
function readNumber(...values) {
  for (const value of values) {
    if (typeof value === "number" && Number.isFinite(value)) {
      return value;
    }
    if (typeof value === "string" && value.trim() !== "") {
      const parsed = Number(value);
      if (Number.isFinite(parsed)) {
        return parsed;
      }
    }
  }
  return 0;
}
function normalizeStatus(value) {
  return value.trim().toUpperCase();
}
function getStoreStatusText(status) {
  const map = {
    OPEN: "营业中",
    PAUSED: "暂停营业",
    CLOSED: "已关店",
    STOPPED: "已停用",
    MAINTENANCE_UPGRADE: "维护中"
  };
  return map[normalizeStatus(status || "")] || "状态待确认";
}
function getPaymentMethodText(method) {
  const map = {
    WECHAT: "微信支付",
    BALANCE: "余额支付",
    CASH: "现金支付",
    MIXED: "组合支付"
  };
  return map[normalizeStatus(method || "")] || method || "支付方式待确认";
}
function formatAmount(amount) {
  return `¥${amount.toFixed(2)}`;
}
function formatDateTime(value, fallback = "待确认") {
  if (!value) {
    return fallback;
  }
  return value.replace("T", " ").replace(/\.\d+Z?$/, "").replace(/Z$/, "").slice(0, 16);
}
function formatTimeRange(startAt, endAt) {
  if (!startAt && !endAt) {
    return "待确认";
  }
  if (startAt && endAt) {
    return `${formatDateTime(startAt)} - ${formatDateTime(endAt)}`;
  }
  return formatDateTime(startAt || endAt || "");
}
function readSummaryAmount(amountInfo) {
  if (!amountInfo) {
    return 0;
  }
  return readNumber(
    amountInfo.summary_amount,
    amountInfo.paid_amount,
    amountInfo.final_amount,
    amountInfo.payable_amount,
    amountInfo.channel_paid_amount
  );
}
function getCouponStatusText(status) {
  const map = {
    ACTIVE: "可使用",
    USED: "已使用",
    EXPIRED: "已过期",
    DISABLED: "不可用"
  };
  return map[normalizeStatus(status || "")] || "待确认";
}
function getFlowDirectionText(direction) {
  const map = {
    IN: "收入",
    OUT: "支出",
    CREDIT: "增加",
    DEBIT: "扣减"
  };
  return map[normalizeStatus(direction || "")] || "变动";
}
function getRechargeOrderStatusText(status) {
  const map = {
    PENDING: "待支付",
    PAID: "已完成",
    CANCELLED: "已取消",
    FAILED: "已失败"
  };
  return map[normalizeStatus(status || "")] || "待确认";
}
function toStoreCard(record) {
  var _a;
  const status = readString(record.effectiveStatus, record.businessStatus, record.manualStatus);
  const tags = Array.isArray(record.authList) ? record.authList.filter(Boolean).map(String) : [];
  return {
    id: readString(record.id, record.storeId, record.store_id),
    title: readString(record.storeName, record.store_name, "未命名门店"),
    address: readString(record.address, "暂无地址"),
    distanceText: readString(record.distanceText, record.distance ? `${record.distance}m` : "", "距离待确认"),
    cover: readString(record.cover, (_a = record.pics) == null ? void 0 : _a[0], ""),
    businessStatus: status,
    businessStatusText: getStoreStatusText(status),
    authTags: tags.length > 0 ? tags : ["可预约", "包间娱乐"]
  };
}
function toRoomCard(record) {
  const room = record;
  const status = readString(room.roomState, room.room_state);
  const currentPrice = readNumber(room.currentPrice);
  const categoryName = readString(room.categoryName, room.category_name, room.cateName, room.cate_name);
  const subtitle = isDefaultRoomCategory(categoryName) ? "" : categoryName;
  return {
    id: readString(room.id, room.roomId, room.room_id),
    title: readString(room.roomName, room.room_name, room.carportName, room.carport_name, "未命名房间"),
    subtitle,
    features: Array.isArray(room.features) ? room.features.filter(Boolean).map(String) : [],
    priceText: currentPrice > 0 ? `${formatAmount(currentPrice)} 起` : "价格待确认",
    status,
    statusText: utils_orderStatus.getRoomStatusText(status),
    cover: readString(room.cover, "")
  };
}
function toTimeSlot(slot) {
  const status = readString(slot.status, "available");
  return {
    value: readString(slot.value, slot.display),
    label: readString(slot.display, slot.value, formatDateTime(slot.startAt || slot.start_at)),
    startAt: readString(slot.startAt, slot.start_at),
    endAt: readString(slot.endAt, slot.end_at),
    status,
    statusText: utils_orderStatus.getBookingStatusText(status),
    clickable: Boolean(slot.clickable),
    nextDay: Boolean(slot.nextDay),
    reason: readString(slot.reason, "")
  };
}
function toPriceTrialResult(preview) {
  const totalAmount = readNumber(preview.totalAmount, preview.total_amount);
  const payableAmount = readNumber(preview.actualPayment, preview.actual_payment, totalAmount);
  const durationMinutes = readNumber(preview.durationMinutes, preview.duration_minutes);
  const status = readString(preview.status, "AVAILABLE");
  return {
    title: readString(preview.ruleName, "价格试算"),
    totalAmount,
    payableAmount,
    depositAmount: readNumber(preview.depositAmount, preview.deposit_amount),
    durationMinutes,
    status,
    statusText: readString(preview.statusText, preview.status_text, utils_orderStatus.getBookingStatusText(status)),
    summaryText: `${formatAmount(payableAmount)} / ${durationMinutes || 0} 分钟`
  };
}
function toOrderSummaryView(record) {
  const amountInfo = readRecord(record.amounts);
  const storeName = readString(record.store_name, record.storeName);
  const roomName = readString(record.room_name, record.roomName, record.carportName);
  const status = readString(record.status);
  const amount = readNumber(
    amountInfo.paid_amount,
    amountInfo.final_amount,
    amountInfo.summary_amount,
    amountInfo.payable_amount
  );
  return {
    orderNo: readString(record.order_no, record.orderNo),
    title: roomName || "订单房间待确认",
    subtitle: storeName || "门店待确认",
    timeText: formatTimeRange(readNullableString(record.started_at, record.created_at), readNullableString(record.completed_at)),
    amountText: formatAmount(amount),
    status,
    statusText: readString(record.status_text, record.statusText, utils_orderStatus.getOrderStatusText(status)),
    availableActions: Array.isArray(record.available_actions) ? record.available_actions.filter((item) => typeof item === "string") : []
  };
}
function toOrderTimelineItem(entry, index) {
  const rawTitle = readString(entry.title, entry.status_text, entry.status, "状态变更");
  const titleMap = {
    create_order: "创建订单",
    create_booking_order: "创建预约订单",
    mark_paid: "支付完成",
    start_order: "开始使用",
    confirm_finish: "确认结束",
    complete_order: "订单完成",
    cancel_order: "订单取消",
    request_refund: "申请退款",
    refund_order: "退款完成",
    rollback_start_failure: "开始失败已回退",
    PENDING_PAYMENT: "待支付",
    PAID: "已支付",
    WAIT_USE: "待到店",
    IN_USE: "使用中",
    WAIT_FINAL_PAYMENT: "待尾款",
    COMPLETED: "已完成",
    CANCELLED: "已取消",
    REFUNDING: "退款中",
    REFUNDED: "已退款"
  };
  const normalizedRawTitle = normalizeStatus(rawTitle);
  return {
    key: readString(entry.key, index + 1),
    title: titleMap[rawTitle] || titleMap[normalizedRawTitle] || rawTitle,
    occurredAt: formatDateTime(readNullableString(entry.occurred_at), "时间待确认")
  };
}
function toOrderDetailView(record) {
  const basicInfo = readRecord(record.basic_info);
  const firstItem = Array.isArray(record.items) && record.items.length > 0 ? readRecord(record.items[0]) : {};
  const amountInfo = record.amount_info || {};
  const storeName = readString(basicInfo.store_name, basicInfo.storeName, record.store_name, record.storeName);
  const roomName = readString(
    basicInfo.room_name,
    basicInfo.roomName,
    basicInfo.carport_name,
    basicInfo.carportName,
    record.room_name,
    record.roomName
  );
  const startAt = readNullableString(
    basicInfo.start_at,
    basicInfo.startAt,
    firstItem.start_at,
    firstItem.startAt,
    basicInfo.started_at,
    basicInfo.startedAt
  );
  const endAt = readNullableString(
    basicInfo.end_at,
    basicInfo.endAt,
    firstItem.end_at,
    firstItem.endAt,
    basicInfo.completed_at,
    basicInfo.completedAt
  );
  const status = readString(record.status);
  const timeline = Array.isArray(record.status_timeline) ? record.status_timeline.map(toOrderTimelineItem) : [];
  return {
    orderNo: readString(record.order_no),
    title: [storeName, roomName].filter(Boolean).join(" / ") || "订单详情",
    storeId: readString(basicInfo.store_id, basicInfo.storeId, record.store_id, record.storeId),
    roomId: readString(basicInfo.room_id, basicInfo.roomId, basicInfo.carport_id, basicInfo.carportId, record.room_id, record.roomId),
    storeName: storeName || "门店待确认",
    roomName: roomName || "房间待确认",
    status,
    statusText: readString(record.status_text, utils_orderStatus.getOrderStatusText(status)),
    summaryAmount: formatAmount(readSummaryAmount(amountInfo)),
    startAt,
    endAt,
    bookingTimeText: formatTimeRange(startAt, endAt),
    paymentMethodText: getPaymentMethodText(readNullableString(basicInfo.payment_method, basicInfo.paymentMethod)),
    timeline,
    availableActions: Array.isArray(record.available_actions) ? record.available_actions.filter((item) => typeof item === "string") : []
  };
}
function toMemberAssetCard(profile, options = {}) {
  var _a, _b;
  return {
    nickname: readString(profile == null ? void 0 : profile.nickname, "未登录用户"),
    avatar: readString(profile == null ? void 0 : profile.avatarUrl, profile == null ? void 0 : profile.avatar, profile == null ? void 0 : profile.headimg),
    couponCount: readNumber(profile == null ? void 0 : profile.couponNum, profile == null ? void 0 : profile.coupon_num),
    points: readNumber(profile == null ? void 0 : profile.points, profile == null ? void 0 : profile.integral),
    balanceText: formatAmount(readNumber(options.balance, profile == null ? void 0 : profile.balance)),
    levelName: readString((_a = profile == null ? void 0 : profile.l) == null ? void 0 : _a.levelName, (_b = profile == null ? void 0 : profile.l) == null ? void 0 : _b.level_name, "普通会员"),
    memberCardCount: readNumber(options.memberCardCount)
  };
}
function toCouponCard(record) {
  const status = readString(record.status, "UNKNOWN");
  return {
    id: readString(record.id, record.memberCardId, record.member_card_id),
    title: readString(record.cardName, record.card_name, "未命名权益"),
    type: readString(record.benefitType, "benefit"),
    expireText: readString(record.endStr, record.end_str, "有效期待确认"),
    freeTimeText: `${readNumber(record.freeTime, record.free_time)} 分钟`,
    status,
    statusText: getCouponStatusText(status),
    storeName: readString(record.storeName, record.store_name, "全平台")
  };
}
function toBalanceFlowItem(record) {
  const amount = readNumber(record.amount, record.hxMoney);
  const direction = readString(record.direction, "UNKNOWN");
  return {
    id: readString(record.id, record.transactionNo),
    title: readString(record.storeName, record.store_name, record.transactionType, "余额变动"),
    subtitle: readString(record.remark, record.storeAddress, record.store_address, "暂无备注"),
    amountText: `${normalizeStatus(direction) === "OUT" ? "-" : "+"}${formatAmount(Math.abs(amount))}`,
    direction,
    directionText: getFlowDirectionText(direction),
    createdAtText: formatDateTime(readNullableString(record.createTime, record.created_at))
  };
}
function toPointsFlowItem(record) {
  const points = readNumber(record.points);
  const direction = readString(record.direction, "UNKNOWN");
  const normalizedDirection = normalizeStatus(direction);
  return {
    id: readString(record.id, record.transactionNo),
    title: readString(record.transactionType, "积分变动"),
    subtitle: readString(record.remark, "暂无备注"),
    pointsText: `${normalizedDirection === "OUT" || normalizedDirection === "DEBIT" ? "-" : "+"}${points}`,
    direction,
    directionText: getFlowDirectionText(direction),
    createdAtText: formatDateTime(readNullableString(record.createTime))
  };
}
function toRechargePlanCard(record) {
  const bonusAmount = readNumber(record.saleMoney);
  return {
    id: readString(record.id),
    title: readString(record.title, "储值方案"),
    amountText: formatAmount(readNumber(record.money)),
    bonusText: bonusAmount > 0 ? `赠送 ${formatAmount(bonusAmount)}` : "无赠送"
  };
}
function toRechargeOrderCard(record) {
  const giftAmount = readNumber(record.giftAmount);
  return {
    id: readString(record.id, record.rechargeOrderNo),
    orderNo: readString(record.rechargeOrderNo, "待确认"),
    amountText: formatAmount(readNumber(record.payableAmount)),
    bonusText: giftAmount > 0 ? `赠送 ${formatAmount(giftAmount)}` : "无赠送",
    status: readString(record.status, "UNKNOWN"),
    statusText: getRechargeOrderStatusText(readString(record.status))
  };
}
exports.formatAmount = formatAmount;
exports.formatDateTime = formatDateTime;
exports.toBalanceFlowItem = toBalanceFlowItem;
exports.toCouponCard = toCouponCard;
exports.toMemberAssetCard = toMemberAssetCard;
exports.toOrderDetailView = toOrderDetailView;
exports.toOrderSummaryView = toOrderSummaryView;
exports.toPointsFlowItem = toPointsFlowItem;
exports.toPriceTrialResult = toPriceTrialResult;
exports.toRechargeOrderCard = toRechargeOrderCard;
exports.toRechargePlanCard = toRechargePlanCard;
exports.toRoomCard = toRoomCard;
exports.toStoreCard = toStoreCard;
exports.toTimeSlot = toTimeSlot;
