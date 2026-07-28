"use strict";
const utils_orderStatus = require("../utils/orderStatus.js");
const api_orderDisplay = require("../api/orderDisplay.js");
const api_orderPageAdapter = require("../api/orderPageAdapter.js");
const utils_merchantRoutes = require("../utils/merchantRoutes.js");
const utils_formatters = require("../utils/formatters.js");
function getOrderTone(status) {
  const normalized = (status || "").trim().toUpperCase();
  if (["COMPLETED", "PAID", "WAIT_USE"].includes(normalized))
    return "success";
  if (["PENDING_PAYMENT", "WAIT_FINAL_PAYMENT", "REFUNDING"].includes(normalized))
    return "warning";
  if (["CANCELLED", "REFUNDED", "EXCEPTION"].includes(normalized))
    return "danger";
  return "primary";
}
function getRoomTone(status) {
  const normalized = (status || "").trim().toUpperCase();
  if (normalized === "IDLE")
    return "success";
  if (["RESERVED", "WAIT_CLEAN", "CLEANING", "PENDING_CLEANING"].includes(normalized))
    return "warning";
  if (["MAINTENANCE", "RENOVATION", "LOCKED", "DISABLED"].includes(normalized))
    return "danger";
  return "primary";
}
function getDeviceTone(status) {
  const normalized = (status || "").trim().toUpperCase();
  if (["ONLINE", "NORMAL", "OPEN", "ON", "RUNNING", "ACTIVE"].includes(normalized) || normalized.includes("正常") || normalized.includes("在线")) {
    return "success";
  }
  if (["LOCKED", "PENDING", "UNKNOWN"].includes(normalized) || normalized.includes("锁定") || normalized.includes("待") || normalized.includes("未知")) {
    return "warning";
  }
  if (["OFFLINE", "ERROR", "FAULT", "DISABLED", "BROKEN", "EXCEPTION"].includes(normalized) || normalized.includes("离线") || normalized.includes("故障") || normalized.includes("异常") || normalized.includes("禁用")) {
    return "danger";
  }
  return getRoomTone(status);
}
function normalizeActionCodes(actions = []) {
  return actions.map((item) => item.trim().toLowerCase()).filter(Boolean).map((item) => item.replace(/_/g, "-"));
}
function actionEnabled(availableActions, fallback, ...codes) {
  const normalizedActions = normalizeActionCodes(availableActions);
  const matched = codes.some((item) => normalizedActions.includes(item));
  if (matched) {
    return true;
  }
  return fallback;
}
function mapOrderDetailActions(detail) {
  const availableActions = Array.isArray(detail.available_actions) ? detail.available_actions : [];
  const status = (detail.status || "").trim().toUpperCase();
  const basicInfo = detail.basic_info || {};
  const reservationNo = utils_formatters.readStringValue(basicInfo.reservation_no) || utils_formatters.readStringValue(detail.reservation_no);
  const prebookId = utils_formatters.stringifyId(basicInfo.prebook_id ?? detail.prebook_id);
  return [
    { key: "renew", label: "续时", enabled: actionEnabled(availableActions, status === "IN_USE", "renew") },
    { key: "change-room", label: "换房", enabled: actionEnabled(availableActions, status === "IN_USE", "change-room") },
    { key: "finish", label: "结束订单", enabled: actionEnabled(availableActions, status === "IN_USE", "finish") },
    {
      key: "cancel-reservation",
      label: "取消预约",
      enabled: Boolean(reservationNo || prebookId) && actionEnabled(availableActions, ["CREATED", "PENDING_PAYMENT", "PAID", "WAIT_USE"].includes(status), "cancel-reservation")
    },
    {
      key: "view-refunds",
      label: "退款状态",
      enabled: (detail.refund_records || []).length > 0 || ["REFUNDING", "REFUNDED"].includes(status)
    }
  ];
}
function buildRefundSummaryText(refunds = []) {
  if (refunds.length === 0)
    return "暂无退款记录";
  const latestRefund = refunds[0];
  return `${api_orderDisplay.formatOrderMoney(latestRefund.refund_amount)} / ${latestRefund.status_text || api_orderDisplay.getOrderStatusText(latestRefund.status)}`;
}
function buildRenewalTitle(item, index) {
  if (typeof item.status_text === "string" && item.status_text.trim() !== "")
    return item.status_text;
  return index === 0 ? "首次订单" : `续时 ${index}`;
}
function summarizeAuthList(authList) {
  return authList.length > 0 ? `旧权限 ${authList.join(", ")}` : "未配置旧权限";
}
function toDeviceAction(key, label, payload = {}, tone = "primary", actionType = "execute") {
  return { key, label, payload, tone, actionType };
}
function normalizeRoomReminder(record) {
  const useSeconds = utils_formatters.readNumberValue(record.tnUseTimeLong ?? record.tn_use_time_long);
  const totalSeconds = utils_formatters.readNumberValue(record.tnTimeLong ?? record.tn_time_long);
  const useHours = Math.floor(useSeconds / 3600);
  const totalHours = Math.floor(totalSeconds / 3600);
  return `已用 ${useHours} 小时 / 总计 ${totalHours} 小时`;
}
function readBooleanValue(...values) {
  for (const value of values) {
    if (typeof value === "boolean") {
      return value;
    }
    if (typeof value === "number") {
      return value === 1;
    }
    if (typeof value === "string") {
      const normalized = value.trim().toLowerCase();
      if (["1", "true", "yes", "on", "enabled"].includes(normalized)) {
        return true;
      }
      if (["0", "false", "no", "off", "disabled"].includes(normalized)) {
        return false;
      }
    }
  }
  return false;
}
function toCurrentStoreContext(store, visibleStoreCount = 0) {
  return {
    storeId: utils_formatters.stringifyId((store == null ? void 0 : store.storeId) ?? (store == null ? void 0 : store.store_id) ?? (store == null ? void 0 : store.id)),
    storeName: (store == null ? void 0 : store.storeName) || (store == null ? void 0 : store.store_name) || "未选择门店",
    storeStatus: (store == null ? void 0 : store.businessStatus) || (store == null ? void 0 : store.effectiveStatus) || "UNKNOWN",
    visibleStoreCount
  };
}
function toRevenueSummaryCards(totalStoreCount, visibleRoomCount, pendingOrderCount, dashboard) {
  return [
    {
      key: "revenue",
      title: "今日营收",
      value: api_orderDisplay.formatOrderMoney((dashboard == null ? void 0 : dashboard.revenueAmount) || 0),
      subtitle: "当前门店今日营收摘要",
      tone: "primary",
      trend: "实时汇总"
    },
    {
      key: "orders",
      title: "今日订单",
      value: String((dashboard == null ? void 0 : dashboard.orderCount) || pendingOrderCount),
      subtitle: "当前门店今日订单数量",
      tone: "success",
      trend: `${totalStoreCount} 家可见门店`
    },
    {
      key: "rooms",
      title: "使用中房间",
      value: String((dashboard == null ? void 0 : dashboard.inUse) || visibleRoomCount),
      subtitle: "当前正在使用的房间数量",
      tone: "warning",
      trend: `${(dashboard == null ? void 0 : dashboard.total) || visibleRoomCount} 间总房间`
    },
    {
      key: "pending",
      title: "待处理提醒",
      value: String((dashboard == null ? void 0 : dashboard.pendingCount) || pendingOrderCount),
      subtitle: "待支付、待清洁、待跟进提醒",
      tone: ((dashboard == null ? void 0 : dashboard.pendingCount) || pendingOrderCount) > 0 ? "danger" : "success",
      trend: "需要人工关注"
    }
  ];
}
function toWorkbenchOverview(dashboard, totalStoreCount, visibleRoomCount, pendingOrderCount) {
  var _a, _b, _c, _d;
  const cards = toRevenueSummaryCards(totalStoreCount, visibleRoomCount, pendingOrderCount, dashboard);
  return {
    revenueText: ((_a = cards[0]) == null ? void 0 : _a.value) || api_orderDisplay.formatOrderMoney(0),
    orderCountText: ((_b = cards[1]) == null ? void 0 : _b.value) || "0",
    inUseRoomCountText: ((_c = cards[2]) == null ? void 0 : _c.value) || "0",
    pendingCountText: ((_d = cards[3]) == null ? void 0 : _d.value) || "0",
    cards
  };
}
function toBoardRoomCard(item) {
  const roomId = utils_formatters.stringifyId(item.id ?? item.room_id ?? item.carportId);
  const currentOrderNo = item.orderNo || "";
  const availableActions = Array.isArray(item.available_actions) ? item.available_actions : [];
  return {
    id: roomId,
    roomName: item.carportName || item.room_name || "未命名房间",
    categoryName: item.categoryName || "未分类",
    roomState: item.status || "",
    roomStateText: item.statusText || item.status_text || "未知状态",
    roomStateTone: getRoomTone(item.status),
    availableActions,
    currentOrderText: currentOrderNo ? `关联订单 ${currentOrderNo}` : item.reservationNo ? `待开始预约 ${item.reservationNo}` : "暂无在场订单",
    currentOrderNo,
    detailRoute: utils_merchantRoutes.buildBoardDetailRoute(roomId),
    actionFlags: {
      canOpenDoor: actionEnabled(availableActions, Boolean(currentOrderNo), "open-door", "room.open"),
      canLock: actionEnabled(availableActions, false, "lock-room"),
      canUnlock: actionEnabled(availableActions, false, "unlock-room"),
      canQueueCleaning: actionEnabled(availableActions, false, "queue-cleaning"),
      canResume: actionEnabled(availableActions, false, "resume-room"),
      canFinishOrder: actionEnabled(availableActions, Boolean(currentOrderNo), "finish"),
      canRenew: actionEnabled(availableActions, Boolean(currentOrderNo), "renew"),
      canChangeRoom: actionEnabled(availableActions, Boolean(currentOrderNo), "change-room")
    }
  };
}
function toMerchantOrderCard(item) {
  var _a;
  const amountText = api_orderDisplay.formatOrderMoney(item.legacy.paymentAmount || item.legacy.totalMoney || ((_a = item.amounts) == null ? void 0 : _a.payable_amount));
  const status = (item.status || "").trim().toUpperCase();
  const detailRoute = utils_merchantRoutes.buildOrderDetailRoute(item.order_no);
  const paymentStatusText = ["PENDING_PAYMENT", "WAIT_FINAL_PAYMENT"].includes(status) ? "待支付" : ["PAID", "WAIT_USE", "IN_USE", "COMPLETED"].includes(status) ? "已支付" : "未支付";
  const refundStatusText = ["REFUNDING", "REFUNDED"].includes(status) ? api_orderDisplay.getOrderStatusText(status) : item.refundAmount && utils_formatters.readNumberValue(item.refundAmount) > 0 ? "已发生退款" : "无退款";
  const raw = item;
  const reservationNo = utils_formatters.readStringValue(raw.reservation_no, "");
  const prebookId = utils_formatters.stringifyId(raw.prebook_id ?? raw.prebookId);
  const availableActions = Array.isArray(item.available_actions) ? item.available_actions : [];
  const canCancelReservation = Boolean(prebookId || reservationNo) && actionEnabled(availableActions, ["CREATED", "PENDING_PAYMENT", "PAID", "WAIT_USE"].includes(status), "cancel-reservation");
  return {
    orderNo: item.order_no,
    orderId: utils_formatters.stringifyId(item.orderId ?? item.orders_id ?? item.order_no),
    reservationNo,
    prebookId,
    orderTypeText: api_orderDisplay.getOrderTypeText(item.order_type),
    statusText: item.statusText || item.status_text || "未知状态",
    statusTone: getOrderTone(item.status),
    roomName: item.carportName || item.room_name || "-",
    storeName: item.storeName || item.store_name || "-",
    amountText,
    createdAt: item.createTime || item.created_at || "-",
    paymentStatusText,
    refundStatusText,
    detailRoute,
    availableActions,
    canCancelReservation,
    canRenew: actionEnabled(availableActions, status === "IN_USE", "renew"),
    canChangeRoom: actionEnabled(availableActions, status === "IN_USE", "change-room"),
    canFinish: actionEnabled(availableActions, status === "IN_USE", "finish")
  };
}
function toMerchantOrderDetailView(detail) {
  var _a, _b;
  const state = api_orderPageAdapter.createMerchantOrderDetailPageState(detail);
  const basicInfoRecord = detail.basic_info || {};
  const orderStatusTone = getOrderTone(detail.status);
  const paymentStatusText = typeof basicInfoRecord.payment_status_text === "string" && basicInfoRecord.payment_status_text.trim() !== "" ? basicInfoRecord.payment_status_text : ["PENDING_PAYMENT", "WAIT_FINAL_PAYMENT"].includes((detail.status || "").trim().toUpperCase()) ? "待支付" : "已支付";
  const refundStatusText = ((_a = state.refunds[0]) == null ? void 0 : _a.status_text) || (((_b = state.refunds[0]) == null ? void 0 : _b.status) ? api_orderDisplay.getOrderStatusText(state.refunds[0].status) : "") || "暂无退款";
  return {
    orderNo: state.orderNo,
    statusText: state.statusText,
    statusTone: orderStatusTone,
    orderTypeText: state.orderTypeText,
    paymentMethodText: state.paymentMethodText,
    basicInfo: [
      { label: "门店", value: utils_formatters.readStringValue(basicInfoRecord.store_name, "-") },
      { label: "房间", value: utils_formatters.readStringValue(basicInfoRecord.room_name, "-") },
      { label: "创建时间", value: utils_formatters.readStringValue(basicInfoRecord.created_at, "-") },
      { label: "开始时间", value: utils_formatters.readStringValue(basicInfoRecord.started_at, "-") }
    ],
    amountCards: state.amountCards,
    paymentStatusText,
    refundStatusText,
    refundSummaryText: buildRefundSummaryText(state.refunds),
    timeline: state.timeline,
    renewals: state.renewals.map((item, index) => {
      var _a2, _b2, _c;
      return {
        key: item.renewal_no || `renewal_${index}`,
        title: buildRenewalTitle(item, index),
        timeRange: `${utils_formatters.readStringValue(item.start_at, "-")} - ${utils_formatters.readStringValue(item.end_at, "-")}`,
        amountText: api_orderDisplay.formatOrderMoney(((_a2 = item.amounts) == null ? void 0 : _a2.paid_amount) || ((_b2 = item.amounts) == null ? void 0 : _b2.payable_amount) || ((_c = item.amounts) == null ? void 0 : _c.summary_amount)),
        statusText: item.status_text || api_orderDisplay.getOrderStatusText(item.status)
      };
    }),
    refunds: state.refunds.map((item, index) => ({
      key: item.refund_no || `refund_${index}`,
      amountText: api_orderDisplay.formatOrderMoney(item.refund_amount),
      statusText: item.status_text || api_orderDisplay.getOrderStatusText(item.status),
      requestedAt: utils_formatters.readStringValue(item.requested_at, "-"),
      reason: utils_formatters.readStringValue(item.reason, "-")
    })),
    actions: mapOrderDetailActions(detail)
  };
}
function toWalletFlowItem(item) {
  return {
    id: utils_formatters.stringifyId(item.id),
    amountText: api_orderDisplay.formatOrderMoney(item.amount),
    typeText: typeof item.type === "string" && item.type.trim() !== "" ? item.type : "账变",
    remark: typeof item.remark === "string" ? item.remark : "",
    createdAt: typeof item.createdAt === "string" ? item.createdAt : typeof item.created_at === "string" ? item.created_at : "-"
  };
}
function toStoreProfileView(store) {
  return {
    storeId: utils_formatters.stringifyId(store.storeId ?? store.store_id ?? store.id),
    storeName: store.storeName || store.store_name || "未命名门店",
    businessStatusText: store.businessStatus || store.effectiveStatus || "UNKNOWN",
    address: store.address || "-",
    contactPhone: store.contactPhone || "-",
    imageUrls: Array.isArray(store.images) ? store.images.map((item) => item.url).filter(Boolean) : [],
    authSummaryText: summarizeAuthList(store.authList || [])
  };
}
function toStoreRoomListItem(room) {
  return {
    roomId: utils_formatters.stringifyId(room.roomId ?? room.room_id ?? room.id),
    roomName: room.roomName || room.room_name || "未命名房间",
    categoryName: room.categoryName || room.cateName || "未分类",
    roomStateText: room.roomStateText || room.room_state_text || utils_orderStatus.getRoomStatusText(room.roomState),
    featureSummary: utils_formatters.summarizeList(room.featureNames || [], "无房间标签"),
    availableActions: room.availableActions || []
  };
}
function formatDurationLabel(minutes) {
  const numeric = utils_formatters.readNumberValue(minutes);
  return numeric > 0 ? `${numeric} 分钟` : "按门店配置";
}
function buildDepositText(amount) {
  const numeric = utils_formatters.readNumberValue(amount);
  return numeric > 0 ? `押金 ${api_orderDisplay.formatOrderMoney(numeric)}` : "押金 免收";
}
function buildMinimumChargeText(amount) {
  const numeric = utils_formatters.readNumberValue(amount);
  return numeric > 0 ? `低消 ${api_orderDisplay.formatOrderMoney(numeric)}` : "低消 无";
}
function buildTimeRangeText(start, end) {
  const startText = utils_formatters.readStringValue(start);
  const endText = utils_formatters.readStringValue(end);
  if (startText && endText) {
    return `${startText} - ${endText}`;
  }
  return "全时段";
}
function buildSegmentCadenceText(segment) {
  const minimumDurationSeconds = utils_formatters.readNumberValue(segment.minimumChargeDurationSeconds);
  if (minimumDurationSeconds >= 60) {
    return `${Math.floor(minimumDurationSeconds / 60)} 分钟起计`;
  }
  const secondInterval = utils_formatters.readNumberValue(segment.secondInterval);
  if (secondInterval >= 60) {
    return `${Math.floor(secondInterval / 60)} 分钟计费`;
  }
  if (secondInterval > 0) {
    return `${secondInterval} 秒计费`;
  }
  return "按时段计费";
}
function resolveRoomCategory(categories, categoryId) {
  const normalizedId = utils_formatters.stringifyId(categoryId);
  if (!normalizedId) {
    return {
      categoryId: "",
      categoryName: "未绑定房型"
    };
  }
  const matched = categories.find(
    (item) => utils_formatters.stringifyId(item.categoryId ?? item.category_id ?? item.id) === normalizedId
  );
  return {
    categoryId: normalizedId,
    categoryName: (matched == null ? void 0 : matched.categoryName) || (matched == null ? void 0 : matched.category_name) || (matched == null ? void 0 : matched.cateName) || (matched == null ? void 0 : matched.cate_name) || "未绑定房型"
  };
}
function toPriceRuleSegmentItem(segment, index) {
  return {
    key: utils_formatters.stringifyId(segment.id) || `segment_row_${index}`,
    timeRangeText: buildTimeRangeText(segment.start, segment.end),
    priceText: api_orderDisplay.formatOrderMoney(segment.price),
    depositText: buildDepositText(segment.depositAmount),
    minimumChargeText: buildMinimumChargeText(segment.minimumChargeAmount),
    cadenceText: buildSegmentCadenceText(segment)
  };
}
function toPriceRuleSummaryCards(plans) {
  return plans.map((item, index) => ({
    key: utils_formatters.stringifyId(item.id) || `plan_${index}`,
    kind: "package",
    kindText: "套餐价",
    title: item.title || `套餐 ${index + 1}`,
    amountText: api_orderDisplay.formatOrderMoney(item.price),
    durationText: `时长 ${formatDurationLabel(item.durationMinutes)}`,
    subtitle: "门店套餐价格摘要",
    categoryId: "",
    categoryName: "全店通用",
    segmentCount: 0,
    depositText: "",
    minimumChargeText: "",
    badgeTexts: [
      `套餐时长 ${formatDurationLabel(item.durationMinutes)}`,
      utils_formatters.readNumberValue(item.giftMinutes) > 0 ? `赠送 ${item.giftMinutes} 分钟` : "不含赠送时长"
    ],
    segments: []
  }));
}
function toSegmentRuleSummaryCards(rules, categories = []) {
  return rules.map((rule, index) => {
    const firstSegment = rule.segments[0];
    const category = resolveRoomCategory(categories, rule.categoryId);
    const segments = rule.segments.map((item, segmentIndex) => toPriceRuleSegmentItem(item, segmentIndex));
    const depositText = buildDepositText(rule.depositAmount ?? (firstSegment == null ? void 0 : firstSegment.depositAmount));
    const minimumChargeText = buildMinimumChargeText(rule.minimumChargeAmount ?? (firstSegment == null ? void 0 : firstSegment.minimumChargeAmount));
    return {
      key: utils_formatters.stringifyId(rule.id ?? rule.ruleId) || `segment_${index}`,
      kind: "segment",
      kindText: "分时规则",
      title: rule.ruleName || `分时规则 ${index + 1}`,
      amountText: api_orderDisplay.formatOrderMoney(rule.currentPrice ?? (firstSegment == null ? void 0 : firstSegment.price) ?? 0),
      durationText: firstSegment ? `首段 ${buildTimeRangeText(firstSegment.start, firstSegment.end)}` : "全时段规则",
      subtitle: rule.segments.length > 0 ? `覆盖 ${rule.segments.length} 个计费时段` : "门店分时价格摘要",
      categoryId: category.categoryId,
      categoryName: category.categoryName,
      segmentCount: rule.segments.length,
      depositText,
      minimumChargeText,
      badgeTexts: [
        category.categoryName,
        `${rule.segments.length} 个时段`,
        firstSegment ? buildSegmentCadenceText(firstSegment) : "按时段计费"
      ],
      segments
    };
  });
}
function toDeviceBindingCards(items) {
  return items.map((item, index) => {
    const deviceId = utils_formatters.stringifyId(item.id ?? item.device_id ?? item.deviceId) || `device_${index}`;
    const roomId = utils_formatters.stringifyId(item.carport_id ?? item.room_id);
    const roomName = utils_formatters.readStringValue(item.carport_name || item.room_name, "未绑定房间");
    return {
      id: deviceId,
      name: utils_formatters.readStringValue(item.device_name || item.name, `设备 ${index + 1}`),
      roomId,
      roomName,
      deviceTypeText: utils_formatters.readStringValue(item.type_name || item.device_type_name || item.type || item.deviceType, "设备"),
      bindScopeText: roomId ? `房间 ${roomName}` : "门店级设备",
      statusText: utils_formatters.readStringValue(item.status_text || item.status, "状态未知"),
      statusTone: getDeviceTone(utils_formatters.readStringValue(item.status || item.status_text)),
      detailText: utils_formatters.readStringValue(item.remark || item.sn || item.device_no, "暂无补充信息"),
      actions: [
        toDeviceAction("turn-device", "切换状态", { device_id: deviceId }),
        toDeviceAction("open-door", "开门", { device_id: deviceId }, "success"),
        toDeviceAction("monitor-view", "查看监控", { id: deviceId, room_id: roomId }, "primary", "navigate")
      ]
    };
  });
}
function toDeviceDebugRoomCards(rooms, deviceCards) {
  const deviceCountMap = /* @__PURE__ */ new Map();
  deviceCards.forEach((item) => {
    if (!item.roomId) {
      return;
    }
    deviceCountMap.set(item.roomId, (deviceCountMap.get(item.roomId) || 0) + 1);
  });
  return rooms.map((room) => {
    const roomId = utils_formatters.stringifyId(room.roomId ?? room.room_id ?? room.id);
    const currentOrderRecord = room.currentOrder || {};
    const nextReservationRecord = room.nextReservation || {};
    const currentOrderNo = utils_formatters.readStringValue(currentOrderRecord.order_no ?? currentOrderRecord.orderNo, "");
    const reservationNo = utils_formatters.readStringValue(
      nextReservationRecord.reservation_no ?? nextReservationRecord.reservationNo ?? nextReservationRecord.prebook_no ?? nextReservationRecord.prebookNo,
      ""
    );
    const deviceCount = deviceCountMap.get(roomId) || 0;
    const lastOrderEndAt = utils_formatters.toDateTimeText(room.lastOrderEndAt, "-");
    return {
      roomId,
      roomName: room.roomName || room.room_name || room.carportName || room.carport_name || "未命名房间",
      categoryName: room.categoryName || room.category_name || room.cateName || room.cate_name || "未分类",
      roomStateText: room.roomStateText || room.room_state_text || utils_orderStatus.getRoomStatusText(room.roomState || room.room_state),
      roomStateTone: getRoomTone(room.roomState || room.room_state),
      deviceCount,
      deviceCountText: deviceCount > 0 ? `已绑定 ${deviceCount} 台设备` : "暂未发现已绑定设备",
      orderText: currentOrderNo ? `关联订单 ${currentOrderNo}` : reservationNo ? `待开始预约 ${reservationNo}` : "暂无在场订单",
      lastOrderEndAt,
      debugRoute: utils_merchantRoutes.buildRoomDebugRoute(roomId)
    };
  }).sort((left, right) => {
    if (right.deviceCount !== left.deviceCount) {
      return right.deviceCount - left.deviceCount;
    }
    return left.roomName.localeCompare(right.roomName, "zh-CN");
  });
}
function toDeviceStatusCards(devices, statusItems, roomId) {
  const statusMap = /* @__PURE__ */ new Map();
  const statusByTypeMap = /* @__PURE__ */ new Map();
  statusItems.forEach((item) => {
    statusMap.set(utils_formatters.stringifyId(item.id ?? item.device_id ?? item.deviceId), item);
    const typeKey = utils_formatters.stringifyId(item.type ?? item.device_type ?? item.deviceType);
    if (typeKey && !statusByTypeMap.has(typeKey)) {
      statusByTypeMap.set(typeKey, item);
    }
  });
  return devices.map((item, index) => {
    const deviceId = utils_formatters.stringifyId(item.id ?? item.device_id ?? item.deviceId) || `room_device_${index}`;
    const deviceTypeKey = utils_formatters.stringifyId(item.type ?? item.device_type ?? item.deviceType);
    const statusRecord = statusMap.get(deviceId) || (deviceTypeKey ? statusByTypeMap.get(deviceTypeKey) : void 0) || {};
    const roomName = utils_formatters.readStringValue(item.carport_name || item.room_name, "当前房间");
    const statusText = utils_formatters.readStringValue(statusRecord.status_text || statusRecord.status || item.status_text || item.status, "未知状态");
    return {
      id: deviceId,
      roomId,
      roomName,
      deviceTypeText: utils_formatters.readStringValue(item.type_name || item.type || item.deviceType, "设备"),
      statusText,
      statusTone: getDeviceTone(utils_formatters.readStringValue(statusRecord.status || statusText || item.status)),
      operatorHint: utils_formatters.readStringValue(item.device_name || item.name, "可调试设备"),
      actions: [
        toDeviceAction("turn-device-by-room", "房间控制", { device_id: deviceId, carport_id: roomId }),
        toDeviceAction("projector-command", "投影遥控", { carport_id: roomId }, "warning", "navigate"),
        {
          ...toDeviceAction("room-debug", "调试详情", { carport_id: roomId, device_id: deviceId }, "primary", "navigate"),
          route: utils_merchantRoutes.buildRoomDebugRoute(roomId, deviceId)
        }
      ]
    };
  });
}
function toMonitorStreamView(item, fallbackId) {
  const roomId = utils_formatters.stringifyId(item.room_id ?? item.carport_id);
  return {
    id: utils_formatters.stringifyId(item.id ?? item.monitor_id ?? item.device_id) || fallbackId,
    title: utils_formatters.readStringValue(item.name || item.device_name, "监控画面"),
    roomName: utils_formatters.readStringValue(item.room_name || item.carport_name, "未绑定房间"),
    streamUrl: utils_formatters.readStringValue(item.playUrl || item.play_url || item.url, ""),
    accessToken: utils_formatters.readStringValue(item.accessToken || item.access_token, ""),
    deviceSerial: utils_formatters.readStringValue(item.deviceSerial || item.device_serial, ""),
    channelNo: utils_formatters.stringifyId(item.channelNo ?? item.channel_no),
    providerText: utils_formatters.readStringValue(item.provider || item.vendor || "EZVIZ", "EZVIZ"),
    statusText: roomId ? `关联房间 ${roomId}` : "未绑定房间"
  };
}
function toStatisticCharts(daily, summary, roomSummary, orders) {
  const revenue = utils_formatters.readNumberValue(daily.total_money ?? daily.totalMoney ?? summary.total_money ?? summary.totalMoney);
  const withdraw = utils_formatters.readNumberValue(daily.total_withdraw_money ?? daily.totalWithdrawMoney);
  const roomItems = Array.isArray(roomSummary.items) ? roomSummary.items : Array.isArray(roomSummary.rooms) ? roomSummary.rooms : [];
  const topRooms = roomItems.slice(0, 5).map((item, index) => ({
    label: utils_formatters.readStringValue(item.room_name || item.carport_name || item.store_name, `房间 ${index + 1}`),
    value: utils_formatters.readNumberValue(item.amount || item.total || item.money || item.order_count),
    valueText: String(item.amount || item.total || item.money || item.order_count || 0)
  }));
  return [
    {
      key: "daily-revenue",
      title: "日营收",
      unit: "元",
      summaryText: `今日营收 ${api_orderDisplay.formatOrderMoney(revenue)}，提现 ${api_orderDisplay.formatOrderMoney(withdraw)}`,
      points: [
        { label: "营收", value: revenue, valueText: api_orderDisplay.formatOrderMoney(revenue) },
        { label: "提现", value: withdraw, valueText: api_orderDisplay.formatOrderMoney(withdraw) }
      ]
    },
    {
      key: "order-status",
      title: "订单状态",
      unit: "单",
      summaryText: `统计 ${orders.length} 笔最新订单`,
      points: orders.slice(0, 6).map((item, index) => ({
        label: utils_formatters.readStringValue(item.order_no, `订单 ${index + 1}`).slice(-6),
        value: 1,
        valueText: utils_formatters.readStringValue(item.status_text || item.status, "未知")
      }))
    },
    {
      key: "room-ranking",
      title: "房间排行",
      unit: "次",
      summaryText: `展示 ${topRooms.length} 个房间的统计排行`,
      points: topRooms
    }
  ];
}
function toCleaningTaskCards(items) {
  return items.map((item, index) => {
    const roomId = utils_formatters.stringifyId(item.id ?? item.room_id ?? item.carport_id);
    const status = utils_formatters.readStringValue(item.status || item.status_text).trim().toUpperCase();
    const lightOn = readBooleanValue(item.light_on, item.lightOn, item.is_light_open, item.isLightOpen);
    const doorOpen = readBooleanValue(item.door_open, item.doorOpen, item.is_door_open, item.isDoorOpen, item.is_open);
    const canStartCleaning = ["WAIT_CLEAN", "PENDING_CLEANING", "PENDING", "6"].includes(status) || status.includes("待清洁");
    const canFinishCleaning = ["CLEANING", "IN_CLEANING", "5"].includes(status) || status.includes("清洁");
    return {
      id: roomId || `cleaning_${index}`,
      roomId,
      roomName: utils_formatters.readStringValue(item.carportName || item.carport_name || item.room_name, `房间 ${index + 1}`),
      roomStatus: status,
      roomStatusText: utils_formatters.readStringValue(item.status_text || item.room_state_text || item.status, "待清洁"),
      categoryName: utils_formatters.readStringValue(item.category_name || item.carport_cate_name || item.cate_name, "未分类"),
      durationText: normalizeRoomReminder(item),
      reminderText: utils_formatters.readStringValue(item.remark || item.status_text, "待处理清洁任务"),
      statusText: utils_formatters.readStringValue(item.status_text || item.status, "待清洁"),
      statusTone: getRoomTone(utils_formatters.readStringValue(item.status || item.status_text)),
      lastActionAt: utils_formatters.toDateTimeText(item.updated_at || item.update_time || item.created_at, "-"),
      lightOn,
      doorOpen,
      deviceActions: [
        toDeviceAction("toggle-light", lightOn ? "关灯" : "开灯", { carport_id: roomId, type: 2, is_open: lightOn ? 0 : 1 }),
        toDeviceAction("toggle-door", doorOpen ? "关门" : "开门", { carport_id: roomId, type: 4, is_open: doorOpen ? 0 : 1 }, "success")
      ],
      taskActions: [
        {
          ...toDeviceAction("start-cleaning", "开始清洁", { carport_id: roomId }, "primary"),
          disabled: !canStartCleaning
        },
        {
          ...toDeviceAction("finish-cleaning", "完成清洁", { carport_id: roomId }, "success"),
          disabled: !canFinishCleaning
        }
      ]
    };
  });
}
function toEmployeeAccountCards(items) {
  return items.map((item, index) => ({
    id: utils_formatters.stringifyId(item.id ?? item.user_id ?? item.cleaning_id) || `staff_${index}`,
    name: utils_formatters.readStringValue(item.nickname || item.name, `员工 ${index + 1}`),
    accountName: utils_formatters.readStringValue(item.userName || item.username || item.user_name || item.account || item.mobile, "-"),
    mobile: utils_formatters.readStringValue(item.mobile || item.phone, "-"),
    roleText: utils_formatters.readStringValue(item.role_name || item.position_name, "员工"),
    permissionSummary: utils_formatters.readStringValue(item.remark || item.desc, "权限由角色模型控制"),
    statusText: utils_formatters.readStringValue(item.status_text || item.status, "在职")
  }));
}
function toVisitorCards(items) {
  return items.map((item, index) => ({
    id: utils_formatters.stringifyId(item.id ?? item.visitor_id) || `visitor_${index}`,
    name: utils_formatters.readStringValue(item.nickname || item.name, `访客 ${index + 1}`),
    mobile: utils_formatters.readStringValue(item.mobile || item.phone, "-"),
    note: utils_formatters.readStringValue(item.note || item.remark, "暂无备注"),
    adminStatusText: readBooleanValue(item.is_admin, item.isAdmin) ? "管理员访客" : "普通访客",
    isAdmin: readBooleanValue(item.is_admin, item.isAdmin),
    isBlacklist: readBooleanValue(item.is_blacklist, item.isBlacklist, item.blacklist, item.is_black),
    isVisitPrompt: readBooleanValue(item.is_visit_prompt, item.isVisitPrompt, item.remind_enabled),
    recognitionPhoto: utils_formatters.readStringValue(item.recognition_photo || item.recognitionPhoto || item.headimg, ""),
    doorName: utils_formatters.readStringValue(item.door_name || item.doorName, "-"),
    lastVisitAt: utils_formatters.toDateTimeText(item.created_at || item.last_visit_at || item.update_time, "-")
  }));
}
function toVisitorLogItems(items) {
  return items.map((item, index) => ({
    key: utils_formatters.stringifyId(item.id ?? item.log_id ?? item.visitor_log_id) || `visitor_log_${index}`,
    occurredAt: utils_formatters.toDateTimeText(item.create_time || item.created_at || item.visit_time || item.updated_at, "-"),
    doorName: utils_formatters.readStringValue(item.door_name || item.doorName, "-"),
    visitorName: utils_formatters.readStringValue(item.name || item.nickname || item.visitor_name || item.visitorName, `访客记录 ${index + 1}`),
    note: utils_formatters.readStringValue(item.remark || item.note || item.desc, "无备注"),
    isAdmin: readBooleanValue(item.is_admin, item.isAdmin),
    isBlacklist: readBooleanValue(item.is_blacklist, item.isBlacklist, item.blacklist, item.is_black),
    isVisitPrompt: readBooleanValue(item.is_visit_prompt, item.isVisitPrompt, item.remind_enabled),
    recognitionPhoto: utils_formatters.readStringValue(item.recognition_photo || item.recognitionPhoto || item.headimg, "")
  }));
}
function toReminderSettingCards(items) {
  return items.map((item, index) => {
    const enabled = item.remind_enabled === void 0 ? true : readBooleanValue(item.remind_enabled, item.is_visit_prompt, item.isVisitPrompt);
    const usedSeconds = utils_formatters.readNumberValue(item.tnUseTimeLong ?? item.tn_use_time_long);
    const thresholdSeconds = utils_formatters.readNumberValue(item.tnTimeLong ?? item.tn_time_long);
    const usedHours = Math.floor(usedSeconds / 3600);
    const thresholdHours = Math.floor(thresholdSeconds / 3600);
    const roomTypeCode = utils_formatters.readStringValue(item.type ?? item.room_type, "");
    const roomTypeText = roomTypeCode === "2" ? "棋牌桌台" : roomTypeCode === "1" ? "台球桌台" : "桌台";
    const roomName = utils_formatters.readStringValue(item.room_name || item.carport_name || item.carportName, "");
    const contactText = utils_formatters.readStringValue(item.mobile || item.phone, "");
    const customSummary = utils_formatters.readStringValue(item.remark || item.note || item.desc, "");
    const summary = customSummary || [roomName ? `房间 ${roomName}` : "", contactText ? `联系方式 ${contactText}` : ""].filter(Boolean).join(" / ") || "当前提醒配置已同步";
    const remindFlag = readBooleanValue(item.tn_remind_flag, item.remind_flag);
    const needsAttention = thresholdHours > 0 && usedHours >= thresholdHours;
    return {
      key: utils_formatters.stringifyId(item.id ?? item.store_id ?? item.carport_id) || `reminder_${index}`,
      storeId: utils_formatters.stringifyId(item.store_id ?? item.id ?? item.carport_id),
      storeName: utils_formatters.readStringValue(item.store_name || item.storeName || item.name || item.carport_name, `门店 ${index + 1}`),
      roomId: utils_formatters.stringifyId(item.id ?? item.carport_id),
      roomName: roomName || `桌台 ${index + 1}`,
      roomTypeCode,
      roomTypeText,
      enabled,
      enabledText: enabled ? "已启用" : "已停用",
      needsAttention,
      remindFlag,
      usedHours,
      thresholdHours,
      usedHoursText: `${usedHours} 小时`,
      thresholdHoursText: `${thresholdHours} 小时`,
      summary,
      updatedAt: utils_formatters.toDateTimeText(item.updated_at || item.update_time || item.created_at, "-")
    };
  });
}
exports.toBoardRoomCard = toBoardRoomCard;
exports.toCleaningTaskCards = toCleaningTaskCards;
exports.toCurrentStoreContext = toCurrentStoreContext;
exports.toDeviceBindingCards = toDeviceBindingCards;
exports.toDeviceDebugRoomCards = toDeviceDebugRoomCards;
exports.toDeviceStatusCards = toDeviceStatusCards;
exports.toEmployeeAccountCards = toEmployeeAccountCards;
exports.toMerchantOrderCard = toMerchantOrderCard;
exports.toMerchantOrderDetailView = toMerchantOrderDetailView;
exports.toMonitorStreamView = toMonitorStreamView;
exports.toPriceRuleSummaryCards = toPriceRuleSummaryCards;
exports.toReminderSettingCards = toReminderSettingCards;
exports.toRevenueSummaryCards = toRevenueSummaryCards;
exports.toSegmentRuleSummaryCards = toSegmentRuleSummaryCards;
exports.toStatisticCharts = toStatisticCharts;
exports.toStoreProfileView = toStoreProfileView;
exports.toStoreRoomListItem = toStoreRoomListItem;
exports.toVisitorCards = toVisitorCards;
exports.toVisitorLogItems = toVisitorLogItems;
exports.toWalletFlowItem = toWalletFlowItem;
exports.toWorkbenchOverview = toWorkbenchOverview;
