"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_deviceState = require("../../stores/deviceState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + DeviceActionPanel + SectionCard + MerchantPageShell)();
}
const DeviceActionPanel = () => "../../components/DeviceActionPanel.js";
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const deviceStore = stores_deviceState.useDeviceStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const topActions = common_vendor.computed(
      () => [
        { key: "door-lock", label: "门锁" },
        { key: "curtain", label: "窗帘" },
        { key: "light", label: "灯" },
        { key: "socket", label: "插座" },
        { key: "sign-light", label: "招牌灯" },
        { key: "corridor-light", label: "走廊灯" },
        { key: "line-light", label: "线条灯" },
        { key: "tube-light", label: "筒灯" }
      ]
    );
    const debugRoomCards = common_vendor.computed(() => deviceStore.debugRoomCards);
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshDevices(showSuccess = false) {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        stopPullRefresh();
        return;
      }
      deviceStore.setContext(storeId);
      try {
        await deviceStore.loadStoreDevices();
        if (showSuccess) {
          utils_navigation.showToast("设备总览已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "设备总览加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshDevices();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    common_vendor.onShow(() => {
      void refreshDevices();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshDevices(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.device")
      }, !common_vendor.unref(hasPagePermission)("page.device") ? {
        b: common_vendor.p({
          title: "无法访问设备页",
          description: "当前账号没有查看设备页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "aa"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.p({
          actions: topActions.value,
          title: "设备开关"
        }),
        f: common_vendor.p({
          title: "公区设备"
        }),
        g: common_vendor.unref(deviceStore).loading && debugRoomCards.value.length === 0
      }, common_vendor.unref(deviceStore).loading && debugRoomCards.value.length === 0 ? {} : debugRoomCards.value.length === 0 ? {} : {
        i: common_vendor.f(debugRoomCards.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.roomName),
            b: common_vendor.t(item.roomStateText),
            c: common_vendor.n(`status-tag--${item.roomStateTone}`),
            d: common_vendor.t(item.categoryName),
            e: common_vendor.t(item.deviceCountText),
            f: common_vendor.t(item.orderText),
            g: item.roomId
          };
        })
      }, {
        h: debugRoomCards.value.length === 0,
        j: common_vendor.p({
          title: "房间调试入口",
          subtitle: "从当前门店房间列表进入设备调试"
        })
      }), {
        k: common_vendor.p({
          title: "设备管理"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-36a27929"]]);
wx.createPage(MiniProgramPage);
