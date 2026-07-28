"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_merchantRoutes = require("../../utils/merchantRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_deviceState = require("../../stores/deviceState.js");
if (!Math) {
  (PermissionEmptyState + SectionCard + DeviceActionPanel + MerchantPageShell)();
}
const DeviceActionPanel = () => "../../components/DeviceActionPanel.js";
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "room-debug",
  setup(__props) {
    const deviceStore = stores_deviceState.useDeviceStateStore();
    const { currentStoreSummary } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const roomId = common_vendor.ref("");
    const deviceId = common_vendor.ref("");
    const pageError = common_vendor.ref("");
    const roomSummary = common_vendor.computed(() => deviceStore.debugRoomCards.find((item) => item.roomId === roomId.value) || null);
    const canAccessRoomDebug = common_vendor.computed(
      () => hasActionPermission("device.debug.view") || hasActionPermission("device.debug.manage") || hasActionPermission("merchant.super")
    );
    const debugCards = common_vendor.computed(() => {
      const cards = [...deviceStore.roomDeviceCards];
      if (!deviceId.value) {
        return cards;
      }
      return cards.sort((left, right) => Number(right.id === deviceId.value) - Number(left.id === deviceId.value));
    });
    const selectedDevice = common_vendor.computed(() => debugCards.value.find((item) => item.id === deviceId.value) || debugCards.value[0] || null);
    const currentError = common_vendor.computed(() => pageError.value || deviceStore.error);
    const roomSummaryRows = common_vendor.computed(() => {
      var _a, _b, _c, _d, _e, _f, _g, _h;
      return [
        { label: "门店", value: currentStoreSummary.value.storeName || "未选择门店" },
        { label: "房间", value: ((_a = roomSummary.value) == null ? void 0 : _a.roomName) || ((_b = selectedDevice.value) == null ? void 0 : _b.roomName) || "-" },
        { label: "房型", value: ((_c = roomSummary.value) == null ? void 0 : _c.categoryName) || "-" },
        { label: "房态", value: ((_d = roomSummary.value) == null ? void 0 : _d.roomStateText) || "-" },
        { label: "设备数", value: ((_e = roomSummary.value) == null ? void 0 : _e.deviceCountText) || `已加载 ${debugCards.value.length} 台设备` },
        { label: "订单上下文", value: ((_f = roomSummary.value) == null ? void 0 : _f.orderText) || "暂无在场订单" },
        { label: "上次结束", value: ((_g = roomSummary.value) == null ? void 0 : _g.lastOrderEndAt) || "-" },
        { label: "当前设备", value: ((_h = selectedDevice.value) == null ? void 0 : _h.operatorHint) || "-" }
      ];
    });
    const roomQuickActions = common_vendor.computed(() => {
      if (!roomId.value) {
        return [];
      }
      return [
        {
          key: "reload-room-devices",
          label: "刷新状态",
          description: "重新拉取当前房间设备状态",
          tone: "primary"
        },
        {
          key: "room-open-door",
          label: "房间开门",
          description: "对当前房间执行开门动作",
          tone: "success"
        },
        {
          key: "room-turn-on",
          label: "全部打开",
          description: "按当前房间批量打开设备",
          tone: "warning"
        },
        {
          key: "room-turn-off",
          label: "全部关闭",
          description: "按当前房间批量关闭设备",
          tone: "danger"
        },
        {
          key: "projector-command",
          label: "投影遥控",
          description: "进入当前房间投影设备遥控页",
          tone: "warning",
          actionType: "navigate"
        }
      ];
    });
    function selectDevice(targetDeviceId) {
      deviceId.value = targetDeviceId;
    }
    async function loadRoomDevices() {
      var _a;
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId || !roomId.value) {
        return;
      }
      deviceStore.setContext(storeId, roomId.value);
      await deviceStore.loadRoomDevices(roomId.value);
      if (deviceStore.error) {
        return;
      }
      if (!deviceId.value || !deviceStore.roomDeviceCards.some((item) => item.id === deviceId.value)) {
        deviceId.value = ((_a = deviceStore.roomDeviceCards[0]) == null ? void 0 : _a.id) || "";
      }
    }
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshRoomDevices(showSuccess = false) {
      pageError.value = "";
      try {
        await loadRoomDevices();
        if (currentError.value) {
          utils_navigation.showToast(currentError.value);
          return;
        }
        if (showSuccess) {
          utils_navigation.showToast("房间设备状态已刷新");
        }
      } catch (error) {
        pageError.value = error instanceof Error ? error.message : "房间设备调试加载失败";
        utils_navigation.showToast(pageError.value);
      } finally {
        stopPullRefresh();
      }
    }
    async function handleAction(action) {
      var _a, _b;
      try {
        if (action.key === "reload-room-devices") {
          await refreshRoomDevices(true);
          return;
        }
        if (action.key === "room-open-door") {
          await deviceStore.openRoomDoor(roomId.value, deviceId.value || void 0);
          await loadRoomDevices();
          utils_navigation.showToast("房间开门指令已发送");
          return;
        }
        if (action.key === "room-turn-on") {
          await deviceStore.runRoomBatchAction(roomId.value, 1);
          await loadRoomDevices();
          utils_navigation.showToast("当前房间设备已批量打开");
          return;
        }
        if (action.key === "room-turn-off") {
          await deviceStore.runRoomBatchAction(roomId.value, 0);
          await loadRoomDevices();
          utils_navigation.showToast("当前房间设备已批量关闭");
          return;
        }
        if (action.key === "room-debug" && action.route) {
          deviceId.value = String(((_a = action.payload) == null ? void 0 : _a.device_id) || deviceId.value || "");
          utils_navigation.navigateTo(action.route);
          return;
        }
        if (action.key === "projector-command") {
          utils_navigation.navigateTo(`${utils_merchantRoutes.MERCHANT_APP_ROUTES.deviceProjectorRemote}?room_id=${encodeURIComponent(roomId.value)}`);
          return;
        }
        await deviceStore.runAction(action, {
          carport_id: roomId.value,
          room_id: roomId.value,
          device_id: deviceId.value || ((_b = action.payload) == null ? void 0 : _b.device_id)
        });
        await loadRoomDevices();
        utils_navigation.showToast("调试动作已执行");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "调试动作执行失败");
      }
    }
    common_vendor.onLoad((query) => {
      roomId.value = typeof query.room_id === "string" ? query.room_id : "";
      deviceId.value = typeof query.device_id === "string" ? query.device_id : "";
    });
    common_vendor.onShow(() => {
      void refreshRoomDevices();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshRoomDevices(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.device") || !canAccessRoomDebug.value
      }, !common_vendor.unref(hasPagePermission)("page.device") || !canAccessRoomDebug.value ? {
        b: common_vendor.p({
          title: "无法访问房间调试",
          description: "当前账号没有查看房间调试页的权限。"
        })
      } : common_vendor.e({
        c: !roomId.value
      }, !roomId.value ? {
        d: common_vendor.p({
          title: "房间调试",
          subtitle: "当前路由缺少房间上下文"
        })
      } : common_vendor.e({
        e: common_vendor.f(roomSummaryRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label
          };
        }),
        f: common_vendor.p({
          title: "调试上下文",
          subtitle: "当前房间及其设备列表"
        }),
        g: common_vendor.o(handleAction, "7c"),
        h: common_vendor.p({
          actions: roomQuickActions.value,
          disabled: common_vendor.unref(deviceStore).actionLoading
        }),
        i: common_vendor.p({
          title: "房间动作",
          subtitle: "先刷新状态，再对当前房间设备执行调试"
        }),
        j: common_vendor.unref(deviceStore).loading
      }, common_vendor.unref(deviceStore).loading ? {} : currentError.value ? {
        l: common_vendor.t(currentError.value),
        m: common_vendor.o(($event) => refreshRoomDevices(), "28")
      } : debugCards.value.length === 0 ? {} : {
        o: common_vendor.f(debugCards.value, (item, k0, i0) => {
          return common_vendor.e({
            a: common_vendor.t(item.operatorHint),
            b: common_vendor.t(item.deviceTypeText),
            c: common_vendor.t(item.roomName),
            d: item.id === deviceId.value
          }, item.id === deviceId.value ? {} : {}, {
            e: common_vendor.t(item.statusText),
            f: common_vendor.n(`status-tag--${item.statusTone}`),
            g: common_vendor.o(handleAction, item.id),
            h: "8b23a16f-7-" + i0 + ",8b23a16f-6",
            i: common_vendor.p({
              title: item.id === deviceId.value ? "当前设备动作" : "设备动作",
              actions: item.actions,
              disabled: common_vendor.unref(deviceStore).actionLoading
            }),
            j: item.id,
            k: item.id === deviceId.value ? 1 : "",
            l: common_vendor.o(($event) => selectDevice(item.id), item.id)
          });
        })
      }, {
        k: currentError.value,
        n: debugCards.value.length === 0,
        p: common_vendor.p({
          title: "设备调试列表"
        })
      })), {
        q: common_vendor.p({
          title: "房间调试",
          subtitle: "房间级设备调试、投影遥控和状态刷新统一走动作面板"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-8b23a16f"]]);
wx.createPage(MiniProgramPage);
