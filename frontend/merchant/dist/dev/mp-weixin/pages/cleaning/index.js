"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_merchantRoutes = require("../../utils/merchantRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_cleaningState = require("../../stores/cleaningState.js");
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
    const cleaningStore = stores_cleaningState.useCleaningStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const filters = common_vendor.reactive({
      keyword: "",
      tab: "pending"
    });
    const pendingTasks = common_vendor.computed(() => cleaningStore.pendingTasks);
    const activeTasks = common_vendor.computed(() => cleaningStore.activeTasks);
    const completedLikeTasks = common_vendor.computed(() => cleaningStore.completedLikeTasks);
    const summaryRows = common_vendor.computed(() => [
      { label: "待清洁", value: String(pendingTasks.value.length) },
      { label: "清洁中", value: String(activeTasks.value.length) },
      { label: "其他任务", value: String(completedLikeTasks.value.length) }
    ]);
    const filteredTasks = common_vendor.computed(() => {
      const source = filters.tab === "active" ? activeTasks.value : filters.tab === "others" ? completedLikeTasks.value : pendingTasks.value;
      if (!filters.keyword.trim()) {
        return source;
      }
      const keyword = filters.keyword.trim();
      return source.filter((item) => `${item.roomName}${item.categoryName}${item.reminderText}`.includes(keyword));
    });
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshTasks(showSuccess = false) {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        stopPullRefresh();
        return;
      }
      cleaningStore.setStoreId(storeId);
      try {
        await cleaningStore.loadTasks();
        if (showSuccess) {
          utils_navigation.showToast("保洁任务已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "保洁任务加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshTasks();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    async function handleTaskAction(taskId, action) {
      try {
        if (action.key === "start-cleaning") {
          await cleaningStore.startTask(taskId);
        } else if (action.key === "finish-cleaning") {
          await cleaningStore.finishTask(taskId);
        } else {
          return;
        }
        utils_navigation.showToast("保洁任务已更新");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "保洁任务处理失败");
      }
    }
    async function handleDeviceAction(action) {
      try {
        await cleaningStore.runDeviceAction(action);
        if (currentStoreSummary.value.storeId) {
          await cleaningStore.loadTasks();
        }
        utils_navigation.showToast("辅助设备动作已执行");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "辅助设备动作失败");
      }
    }
    function openDetail(taskId) {
      utils_navigation.navigateTo(`${utils_merchantRoutes.MERCHANT_APP_ROUTES.cleaningDetail}?task_id=${encodeURIComponent(taskId)}`);
    }
    function retryLoad() {
      void refreshTasks();
    }
    common_vendor.onShow(() => {
      void refreshTasks();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshTasks(true);
    });
    common_vendor.onMounted(() => {
      void refreshTasks();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.cleaning")
      }, !common_vendor.unref(hasPagePermission)("page.cleaning") ? {
        b: common_vendor.p({
          title: "无法访问保洁管理",
          description: "当前账号没有查看保洁任务页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "c4"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: filters.keyword,
        f: common_vendor.o(($event) => filters.keyword = $event.detail.value, "a1"),
        g: common_vendor.f(summaryRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label
          };
        }),
        h: filters.tab === "pending" ? 1 : "",
        i: common_vendor.o(($event) => filters.tab = "pending", "98"),
        j: common_vendor.o(($event) => filters.tab = "pending", "43"),
        k: filters.tab === "active" ? 1 : "",
        l: common_vendor.o(($event) => filters.tab = "active", "73"),
        m: common_vendor.o(($event) => filters.tab = "active", "5b"),
        n: filters.tab === "others" ? 1 : "",
        o: common_vendor.o(($event) => filters.tab = "others", "c1"),
        p: common_vendor.o(($event) => filters.tab = "others", "bb"),
        q: common_vendor.unref(cleaningStore).loading
      }, common_vendor.unref(cleaningStore).loading ? {} : common_vendor.unref(cleaningStore).error ? {
        s: common_vendor.t(common_vendor.unref(cleaningStore).error),
        t: common_vendor.o(retryLoad, "ac"),
        v: common_vendor.o(retryLoad, "f2")
      } : filteredTasks.value.length === 0 ? {} : {
        x: common_vendor.f(filteredTasks.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.roomName.slice(0, 1)),
            b: common_vendor.t(item.roomName),
            c: common_vendor.t(item.statusText),
            d: common_vendor.n(`status-tag--${item.statusTone}`),
            e: common_vendor.t(item.categoryName),
            f: common_vendor.t(item.roomStatusText),
            g: common_vendor.t(item.reminderText),
            h: common_vendor.o(handleDeviceAction, item.id),
            i: "21ec5318-4-" + i0 + ",21ec5318-3",
            j: common_vendor.p({
              title: "辅助设备",
              actions: item.deviceActions
            }),
            k: common_vendor.o(($event) => handleTaskAction(item.roomId, $event), item.id),
            l: "21ec5318-5-" + i0 + ",21ec5318-3",
            m: common_vendor.p({
              title: "任务动作",
              actions: item.taskActions
            }),
            n: common_vendor.o(($event) => openDetail(item.id), item.id),
            o: common_vendor.o(($event) => openDetail(item.id), item.id),
            p: item.id
          };
        })
      }, {
        r: common_vendor.unref(cleaningStore).error,
        w: filteredTasks.value.length === 0,
        y: common_vendor.p({
          title: "任务列表",
          subtitle: common_vendor.unref(currentStoreSummary).storeName || "当前门店"
        })
      }), {
        z: common_vendor.p({
          title: "保洁管理",
          ["hero-subtitle"]: "协同清洁"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-21ec5318"]]);
wx.createPage(MiniProgramPage);
