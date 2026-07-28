"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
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
  __name: "projector-remote",
  setup(__props) {
    const deviceStore = stores_deviceState.useDeviceStateStore();
    const { currentStoreSummary } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const roomId = common_vendor.ref("");
    const loading = common_vendor.ref(false);
    const pageError = common_vendor.ref("");
    const remoteActions = common_vendor.computed(() => [
      { key: "projector-power", label: "投影开关", description: "发送投影电源指令", tone: "warning", payload: { carport_id: roomId.value, cmd: "power" } },
      { key: "projector-source", label: "切换信号源", description: "发送投影信号源指令", payload: { carport_id: roomId.value, cmd: "source" } },
      { key: "projector-mute", label: "静音", description: "发送静音指令", payload: { carport_id: roomId.value, cmd: "mute" } },
      { key: "projector-menu", label: "菜单", description: "打开投影菜单", payload: { carport_id: roomId.value, cmd: "menu" } }
    ]);
    const currentError = common_vendor.computed(() => pageError.value);
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshRemote(showSuccess = false) {
      loading.value = true;
      pageError.value = "";
      try {
        if (!roomId.value) {
          return;
        }
        if (showSuccess) {
          utils_navigation.showToast("投影面板已刷新");
        }
      } catch (error) {
        pageError.value = error instanceof Error ? error.message : "投影面板加载失败";
        utils_navigation.showToast(pageError.value);
      } finally {
        loading.value = false;
        stopPullRefresh();
      }
    }
    async function handleAction(action) {
      var _a;
      try {
        deviceStore.setContext(currentStoreSummary.value.storeId, roomId.value);
        await deviceStore.runAction(
          {
            ...action,
            key: "projector-command"
          },
          {
            carport_id: roomId.value,
            cmd: (_a = action.payload) == null ? void 0 : _a.cmd
          }
        );
        utils_navigation.showToast("投影指令已发送");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "投影指令发送失败");
      }
    }
    function retryLoad() {
      void refreshRemote();
    }
    common_vendor.onLoad((query) => {
      roomId.value = typeof query.room_id === "string" ? query.room_id : "";
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshRemote(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.device")
      }, !common_vendor.unref(hasPagePermission)("page.device") ? {
        b: common_vendor.p({
          title: "无法访问投影遥控",
          description: "当前账号没有查看投影遥控页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.t(common_vendor.unref(currentStoreSummary).storeName || "未选择门店"),
        d: common_vendor.t(roomId.value || "-"),
        e: common_vendor.p({
          title: "房间上下文"
        }),
        f: loading.value
      }, loading.value ? {} : currentError.value ? {
        h: common_vendor.t(currentError.value),
        i: common_vendor.o(retryLoad, "96")
      } : {
        j: common_vendor.o(handleAction, "f1"),
        k: common_vendor.p({
          actions: remoteActions.value
        })
      }, {
        g: currentError.value,
        l: common_vendor.p({
          title: "投影指令"
        })
      }), {
        m: common_vendor.p({
          title: "投影遥控",
          subtitle: "投影控制首版统一经语义动作面板发送后端指令"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-a4b29659"]]);
wx.createPage(MiniProgramPage);
