"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_cleaningState = require("../../stores/cleaningState.js");
if (!Math) {
  (PermissionEmptyState + DeviceActionPanel + SectionCard + MerchantPageShell)();
}
const DeviceActionPanel = () => "../../components/DeviceActionPanel.js";
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "detail",
  setup(__props) {
    const cleaningStore = stores_cleaningState.useCleaningStateStore();
    const { currentStoreSummary } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const taskId = common_vendor.ref("");
    const task = common_vendor.computed(() => cleaningStore.tasks.find((item) => item.id === taskId.value) || null);
    const taskDetail = common_vendor.computed(() => cleaningStore.selectedTaskDetail || {});
    const detailRoomName = common_vendor.computed(
      () => {
        var _a;
        return String(taskDetail.value.room_name || taskDetail.value.carport_name || ((_a = task.value) == null ? void 0 : _a.roomName) || "清洁任务");
      }
    );
    const detailSubtitle = common_vendor.computed(() => {
      var _a, _b;
      const statusText = String(taskDetail.value.status_text || taskDetail.value.room_state_text || ((_a = task.value) == null ? void 0 : _a.statusText) || "待清洁");
      const durationText = String(taskDetail.value.duration_text || ((_b = task.value) == null ? void 0 : _b.durationText) || "待同步");
      return `${statusText} / ${durationText}`;
    });
    const taskSummaryRows = common_vendor.computed(() => {
      var _a, _b, _c, _d, _e, _f, _g, _h, _i;
      const detailRecord = taskDetail.value;
      return [
        { label: "门店", value: currentStoreSummary.value.storeName || "-" },
        { label: "房间", value: String(detailRecord.room_name || detailRecord.carport_name || ((_a = task.value) == null ? void 0 : _a.roomName) || "-") },
        { label: "房型", value: String(detailRecord.category_name || detailRecord.carport_cate_name || ((_b = task.value) == null ? void 0 : _b.categoryName) || "-") },
        { label: "房间状态", value: String(detailRecord.status_text || detailRecord.room_state_text || ((_c = task.value) == null ? void 0 : _c.statusText) || "待清洁") },
        { label: "提醒", value: String(detailRecord.reminder_text || detailRecord.remark || ((_d = task.value) == null ? void 0 : _d.reminderText) || "待处理清洁任务") },
        { label: "任务时长", value: String(detailRecord.duration_text || ((_e = task.value) == null ? void 0 : _e.durationText) || "待同步") },
        { label: "房间 ID", value: String(detailRecord.room_id || detailRecord.carport_id || ((_f = task.value) == null ? void 0 : _f.roomId) || "-") },
        { label: "灯光状态", value: ((_g = task.value) == null ? void 0 : _g.lightOn) ? "已开启" : "已关闭" },
        { label: "门控状态", value: ((_h = task.value) == null ? void 0 : _h.doorOpen) ? "已打开" : "已关闭" },
        { label: "最近更新", value: String(detailRecord.updated_at || detailRecord.update_time || ((_i = task.value) == null ? void 0 : _i.lastActionAt) || "-") },
        { label: "任务详情", value: String(detailRecord.remark || detailRecord.note || detailRecord.desc || "暂无补充信息") }
      ];
    });
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshTask(showSuccess = false) {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        stopPullRefresh();
        return;
      }
      cleaningStore.setStoreId(storeId);
      try {
        await cleaningStore.loadTasks();
        if (taskId.value) {
          await cleaningStore.loadTaskDetail(taskId.value);
        }
        if (showSuccess) {
          utils_navigation.showToast("清洁详情已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "清洁详情加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleDeviceAction(action) {
      try {
        await cleaningStore.runDeviceAction(action);
        await cleaningStore.loadTasks();
        if (taskId.value) {
          await cleaningStore.loadTaskDetail(taskId.value);
        }
        utils_navigation.showToast("辅助设备动作已执行");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "辅助设备动作失败");
      }
    }
    async function handleTaskAction(action) {
      try {
        if (!task.value) {
          return;
        }
        if (action.key === "start-cleaning") {
          await cleaningStore.startTask(task.value.roomId);
        } else if (action.key === "finish-cleaning") {
          await cleaningStore.finishTask(task.value.roomId);
        } else {
          return;
        }
        if (taskId.value) {
          await cleaningStore.loadTaskDetail(taskId.value);
        }
        utils_navigation.showToast("清洁任务已更新");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "清洁任务处理失败");
      }
    }
    function retryLoad() {
      void refreshTask();
    }
    common_vendor.onLoad((query) => {
      taskId.value = typeof query.task_id === "string" ? query.task_id : "";
    });
    common_vendor.onShow(() => {
      void refreshTask();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshTask(true);
    });
    return (_ctx, _cache) => {
      var _a, _b;
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.cleaning")
      }, !common_vendor.unref(hasPagePermission)("page.cleaning") ? {
        b: common_vendor.p({
          title: "无法访问清洁详情",
          description: "当前账号没有查看清洁详情页面的权限。"
        })
      } : common_vendor.e({
        c: task.value || Object.keys(taskDetail.value).length > 0
      }, task.value || Object.keys(taskDetail.value).length > 0 ? {
        d: common_vendor.f(taskSummaryRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label
          };
        }),
        e: common_vendor.o(handleDeviceAction, "68"),
        f: common_vendor.p({
          title: "辅助设备",
          actions: ((_a = task.value) == null ? void 0 : _a.deviceActions) || []
        }),
        g: common_vendor.o(handleTaskAction, "85"),
        h: common_vendor.p({
          title: "任务动作",
          actions: ((_b = task.value) == null ? void 0 : _b.taskActions) || []
        }),
        i: common_vendor.p({
          title: detailRoomName.value,
          subtitle: detailSubtitle.value
        })
      } : common_vendor.e({
        j: common_vendor.unref(cleaningStore).loading
      }, common_vendor.unref(cleaningStore).loading ? {} : common_vendor.unref(cleaningStore).error ? {
        l: common_vendor.t(common_vendor.unref(cleaningStore).error),
        m: common_vendor.o(retryLoad, "90")
      } : {}, {
        k: common_vendor.unref(cleaningStore).error,
        n: common_vendor.p({
          title: "清洁任务"
        })
      })), {
        o: common_vendor.p({
          title: "清洁详情",
          subtitle: "房间清洁动作、任务上下文和辅助设备统一复用动作面板"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-f33b8ea3"]]);
wx.createPage(MiniProgramPage);
