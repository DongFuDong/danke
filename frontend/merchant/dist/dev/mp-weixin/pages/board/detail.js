"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_h5Query = require("../../utils/h5Query.js");
const stores_merchantSession = require("../../stores/merchantSession.js");
const stores_boardState = require("../../stores/boardState.js");
const stores_merchantOrderState = require("../../stores/merchantOrderState.js");
if (!Math) {
  (PermissionEmptyState + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "detail",
  setup(__props) {
    const sessionStore = stores_merchantSession.useMerchantSessionStore();
    const boardStore = stores_boardState.useBoardStateStore();
    const orderStore = stores_merchantOrderState.useMerchantOrderStateStore();
    const { refreshAfterOrderAction } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const roomId = common_vendor.ref("");
    const renewMinutes = common_vendor.ref("60");
    const targetRoomId = common_vendor.ref("");
    const roomDetailRows = common_vendor.computed(() => {
      const detail = boardStore.selectedRoomDetail;
      if (!detail) {
        return [];
      }
      return [
        { label: "房间名称", value: detail.roomName || detail.carportName || "-" },
        { label: "房型", value: detail.categoryName || detail.cateName || "-" },
        { label: "当前状态", value: detail.roomStateText || detail.room_state_text || "-" },
        { label: "上次结束", value: detail.lastOrderEndAt || "-" }
      ];
    });
    const currentOrderNo = common_vendor.computed(() => {
      const detail = boardStore.selectedRoomDetail;
      if (!(detail == null ? void 0 : detail.currentOrder)) {
        return "";
      }
      return String(detail.currentOrder.order_no || detail.currentOrder.orderNo || "");
    });
    const nextReservationNo = common_vendor.computed(() => {
      const detail = boardStore.selectedRoomDetail;
      if (!(detail == null ? void 0 : detail.nextReservation)) {
        return "";
      }
      return String(detail.nextReservation.reservation_no || detail.nextReservation.reservationNo || "");
    });
    const roomActionFlags = common_vendor.computed(() => {
      var _a;
      return ((_a = boardStore.selectedRoomCard) == null ? void 0 : _a.actionFlags) || {
        canOpenDoor: false,
        canLock: false,
        canUnlock: false,
        canQueueCleaning: false,
        canResume: false,
        canFinishOrder: false,
        canRenew: false,
        canChangeRoom: false
      };
    });
    async function loadRoomDetail() {
      if (!roomId.value) {
        return;
      }
      await boardStore.loadRoomDetail(roomId.value);
    }
    async function refreshAll() {
      if (!boardStore.storeId && sessionStore.currentStore) {
        boardStore.setStoreId(String(sessionStore.currentStore.storeId || sessionStore.currentStore.store_id || sessionStore.currentStore.id || ""));
      }
      if (boardStore.storeId) {
        await boardStore.loadRooms(boardStore.storeId);
      }
      await loadRoomDetail();
      if (currentOrderNo.value) {
        orderStore.setStoreId(boardStore.storeId);
        await orderStore.loadOrderDetail(currentOrderNo.value);
      }
    }
    async function runRoomAction(action) {
      if (!roomId.value) {
        return;
      }
      await boardStore.transitionRoom(roomId.value, action);
      await refreshAll();
      utils_navigation.showToast("房态已刷新");
    }
    async function handleRenew() {
      if (!currentOrderNo.value) {
        utils_navigation.showToast("当前房间没有进行中的订单");
        return;
      }
      const duration = Number(renewMinutes.value);
      if (!Number.isFinite(duration) || duration <= 0) {
        utils_navigation.showToast("请输入有效续时时长");
        return;
      }
      orderStore.setStoreId(boardStore.storeId);
      await orderStore.renewOrder(currentOrderNo.value, duration, roomId.value);
      await refreshAfterOrderAction(currentOrderNo.value, roomId.value);
      utils_navigation.showToast("续时成功");
    }
    async function handleChangeRoom() {
      if (!currentOrderNo.value) {
        utils_navigation.showToast("当前房间没有进行中的订单");
        return;
      }
      if (!targetRoomId.value.trim()) {
        utils_navigation.showToast("请输入目标房间编号");
        return;
      }
      orderStore.setStoreId(boardStore.storeId);
      await orderStore.changeRoom(currentOrderNo.value, targetRoomId.value.trim());
      await refreshAfterOrderAction(currentOrderNo.value, roomId.value);
      utils_navigation.showToast("换房成功");
    }
    async function handleFinishOrder() {
      if (!currentOrderNo.value) {
        utils_navigation.showToast("当前房间没有进行中的订单");
        return;
      }
      const confirmed = await utils_navigation.showConfirm("结束订单", "确定要结束当前房间关联订单吗？");
      if (!confirmed) {
        return;
      }
      orderStore.setStoreId(boardStore.storeId);
      await orderStore.finishOrder(currentOrderNo.value);
      await refreshAfterOrderAction(currentOrderNo.value, roomId.value);
      utils_navigation.showToast("订单已结束");
    }
    function openOrderDetail() {
      if (!currentOrderNo.value) {
        return;
      }
      utils_navigation.navigateTo(`/pages/order/detail?order_no=${encodeURIComponent(currentOrderNo.value)}`);
    }
    common_vendor.onLoad((query) => {
      roomId.value = typeof query.room_id === "string" ? query.room_id : "";
    });
    common_vendor.onMounted(() => {
      if (!roomId.value) {
        roomId.value = utils_h5Query.readH5QueryValue("room_id");
      }
      if (roomId.value) {
        void refreshAll().catch((error) => {
          utils_navigation.showToast(error instanceof Error ? error.message : "鎴块棿璇︽儏鍔犺浇澶辫触");
        });
      }
    });
    common_vendor.onShow(() => {
      void refreshAll().catch((error) => {
        utils_navigation.showToast(error instanceof Error ? error.message : "房间详情加载失败");
      });
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.board")
      }, !common_vendor.unref(hasPagePermission)("page.board") ? {
        b: common_vendor.p({
          title: "无法访问房间详情",
          description: "当前账号没有查看房态详情的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.unref(boardStore).detailLoading
      }, common_vendor.unref(boardStore).detailLoading ? {} : !common_vendor.unref(boardStore).selectedRoomDetail ? {} : {
        e: common_vendor.f(roomDetailRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label
          };
        }),
        f: common_vendor.t(currentOrderNo.value || "暂无"),
        g: common_vendor.t(nextReservationNo.value || "暂无")
      }, {
        d: !common_vendor.unref(boardStore).selectedRoomDetail,
        h: !roomActionFlags.value.canLock,
        i: common_vendor.o(($event) => runRoomAction("lock"), "dc"),
        j: common_vendor.o(($event) => runRoomAction("lock"), "8d"),
        k: !roomActionFlags.value.canUnlock,
        l: common_vendor.o(($event) => runRoomAction("unlock"), "bf"),
        m: common_vendor.o(($event) => runRoomAction("unlock"), "74"),
        n: common_vendor.o(($event) => runRoomAction("maintenance"), "31"),
        o: common_vendor.o(($event) => runRoomAction("maintenance"), "30"),
        p: !roomActionFlags.value.canResume,
        q: common_vendor.o(($event) => runRoomAction("resume"), "2a"),
        r: common_vendor.o(($event) => runRoomAction("resume"), "80"),
        s: !roomActionFlags.value.canQueueCleaning,
        t: common_vendor.o(($event) => runRoomAction("queue-cleaning"), "99"),
        v: common_vendor.o(($event) => runRoomAction("queue-cleaning"), "c5"),
        w: renewMinutes.value,
        x: common_vendor.o(($event) => renewMinutes.value = $event.detail.value, "62"),
        y: !roomActionFlags.value.canRenew,
        z: common_vendor.o(handleRenew, "88"),
        A: common_vendor.o(handleRenew, "9b"),
        B: targetRoomId.value,
        C: common_vendor.o(($event) => targetRoomId.value = $event.detail.value, "f3"),
        D: !roomActionFlags.value.canChangeRoom,
        E: common_vendor.o(handleChangeRoom, "ea"),
        F: common_vendor.o(handleChangeRoom, "51"),
        G: common_vendor.o(openOrderDetail, "d5"),
        H: common_vendor.o(openOrderDetail, "91"),
        I: !roomActionFlags.value.canFinishOrder,
        J: common_vendor.o(handleFinishOrder, "32"),
        K: common_vendor.o(handleFinishOrder, "44"),
        L: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateBack)(), "74"),
        M: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateBack)(), "49")
      }), {
        N: common_vendor.p({
          title: "房间详情",
          subtitle: "查看房态、关联订单和可执行动作"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-cc53796f"]]);
wx.createPage(MiniProgramPage);
