"use strict";
const MERCHANT_APP_ROUTES = {
  home: "/pages/home/index",
  board: "/pages/board/index",
  boardDetail: "/pages/board/detail",
  order: "/pages/order/index",
  orderDetail: "/pages/order/detail",
  me: "/pages/me/index",
  login: "/pages/auth/login",
  storeSwitch: "/pages/store/switch",
  storeIndex: "/pages/store/index",
  storeProfile: "/pages/store/profile",
  storeBusiness: "/pages/store/business",
  storeRooms: "/pages/store/rooms",
  storePricing: "/pages/store/pricing",
  wallet: "/pages/wallet/index",
  walletWithdraw: "/pages/wallet/withdraw",
  walletLedger: "/pages/wallet/ledger",
  walletWithdrawRecords: "/pages/wallet/withdraw-records",
  cleaning: "/pages/cleaning/index",
  cleaningDetail: "/pages/cleaning/detail",
  device: "/pages/device/index",
  devicePublic: "/pages/device/public",
  deviceVideo: "/pages/device/video",
  deviceAccess: "/pages/device/access",
  deviceRoomDebug: "/pages/device/room-debug",
  deviceProjectorRemote: "/pages/device/projector-remote",
  deviceMonitorView: "/pages/device/monitor-view",
  statistic: "/pages/statistic/index",
  statisticOrders: "/pages/statistic/orders",
  statisticStoreRanking: "/pages/statistic/store-ranking",
  collabStaff: "/pages/collab/staff",
  collabVisitors: "/pages/collab/visitors",
  collabVisitorDetail: "/pages/collab/visitor-detail",
  collabReminders: "/pages/collab/reminders"
};
function buildBoardDetailRoute(roomId) {
  return `${MERCHANT_APP_ROUTES.boardDetail}?room_id=${encodeURIComponent(roomId)}`;
}
function buildOrderDetailRoute(orderNo) {
  return `${MERCHANT_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo)}`;
}
function buildVisitorDetailRoute(visitorId, mode) {
  const query = new URLSearchParams();
  if (mode) {
    query.set("mode", mode);
  }
  if (visitorId) {
    query.set("visitor_id", visitorId);
  }
  const suffix = query.toString();
  return suffix ? `${MERCHANT_APP_ROUTES.collabVisitorDetail}?${suffix}` : MERCHANT_APP_ROUTES.collabVisitorDetail;
}
function buildRoomDebugRoute(roomId, deviceId) {
  const base = `${MERCHANT_APP_ROUTES.deviceRoomDebug}?room_id=${encodeURIComponent(roomId)}`;
  return deviceId ? `${base}&device_id=${encodeURIComponent(deviceId)}` : base;
}
exports.MERCHANT_APP_ROUTES = MERCHANT_APP_ROUTES;
exports.buildBoardDetailRoute = buildBoardDetailRoute;
exports.buildOrderDetailRoute = buildOrderDetailRoute;
exports.buildRoomDebugRoute = buildRoomDebugRoute;
exports.buildVisitorDetailRoute = buildVisitorDetailRoute;
