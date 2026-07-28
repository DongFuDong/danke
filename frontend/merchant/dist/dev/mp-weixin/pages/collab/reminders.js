"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_collabState = require("../../stores/collabState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "reminders",
  setup(__props) {
    const collabStore = stores_collabState.useCollabStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const loading = common_vendor.ref(false);
    const errorMessage = common_vendor.ref("");
    const form = common_vendor.reactive({
      target_room_id: "",
      target_room_name: "",
      remind_enabled: "1",
      used_hours: "0",
      threshold_hours: "0"
    });
    const roomTypeOptions = [
      { key: "all", label: "全部桌台" },
      { key: "1", label: "台球桌台" },
      { key: "2", label: "棋牌桌台" }
    ];
    const quickThresholdOptions = [
      { key: "1", label: "1 小时" },
      { key: "2", label: "2 小时" },
      { key: "4", label: "4 小时" },
      { key: "8", label: "8 小时" }
    ];
    const filters = common_vendor.reactive({
      roomType: "all",
      attentionOnly: false
    });
    const filteredReminderItems = common_vendor.computed(
      () => collabStore.reminderItems.filter((item) => {
        const matchesType = filters.roomType === "all" || item.roomTypeCode === filters.roomType;
        const matchesAttention = !filters.attentionOnly || item.needsAttention;
        return matchesType && matchesAttention;
      })
    );
    const currentReminder = common_vendor.computed(() => collabStore.selectedReminder);
    const reminderSummaryRows = common_vendor.computed(() => {
      const reminder = currentReminder.value;
      if (!reminder) {
        return [];
      }
      return [
        { label: "桌台类型", value: reminder.roomTypeText || "-" },
        { label: "当前状态", value: reminder.enabledText },
        { label: "已用时长", value: reminder.usedHoursText },
        { label: "提醒阈值", value: reminder.thresholdHoursText },
        { label: "提醒标记", value: reminder.remindFlag ? "已触发" : "未触发" },
        { label: "更新时间", value: reminder.updatedAt || "-" }
      ];
    });
    function applyCurrentReminder(item) {
      if (!item) {
        form.target_room_id = "";
        form.target_room_name = "";
        form.remind_enabled = "1";
        form.used_hours = "0";
        form.threshold_hours = "0";
        return;
      }
      form.target_room_id = item.roomId;
      form.target_room_name = item.roomName;
      form.remind_enabled = item.enabled ? "1" : "0";
      form.used_hours = String(item.usedHours);
      form.threshold_hours = String(item.thresholdHours);
    }
    common_vendor.watchEffect(() => {
      applyCurrentReminder(currentReminder.value);
    });
    async function loadReminders() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        errorMessage.value = "";
        return;
      }
      collabStore.setStoreId(storeId);
      await collabStore.loadReminderItems();
    }
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshReminders(showSuccess = false) {
      loading.value = true;
      errorMessage.value = "";
      try {
        await loadReminders();
        if (showSuccess) {
          utils_navigation.showToast("提醒设置已刷新");
        }
      } catch (error) {
        errorMessage.value = error instanceof Error ? error.message : "提醒设置加载失败";
        utils_navigation.showToast(errorMessage.value);
      } finally {
        loading.value = false;
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshReminders();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    function selectReminderItem(item) {
      collabStore.selectReminder(item.roomId);
    }
    async function resetReminder(item) {
      const confirmed = await utils_navigation.showConfirm("重置提醒", `确定重置 ${item.roomName} 的已用时长和提醒标记吗？`);
      if (!confirmed) {
        return;
      }
      try {
        await collabStore.resetReminderUsageByRoomId(item.roomId);
        errorMessage.value = "";
        utils_navigation.showToast("提醒数据已重置");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "提醒重置失败");
      }
    }
    async function saveReminder() {
      if (!form.target_room_id) {
        utils_navigation.showToast("请先选择一个提醒桌台");
        return;
      }
      const thresholdHours = Number(form.threshold_hours);
      if (!Number.isFinite(thresholdHours) || thresholdHours < 0) {
        utils_navigation.showToast("请输入有效的提醒阈值");
        return;
      }
      try {
        await collabStore.saveReminderSetting({
          roomId: form.target_room_id,
          enabled: form.remind_enabled === "1",
          thresholdHours
        });
        errorMessage.value = "";
        utils_navigation.showToast("提醒设置已保存");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "提醒设置保存失败");
      }
    }
    function setReminderEnabled(value) {
      form.remind_enabled = value;
    }
    function applyQuickThreshold(hours) {
      form.threshold_hours = hours;
    }
    function retryLoad() {
      void refreshReminders();
    }
    common_vendor.onShow(() => {
      void refreshReminders();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshReminders(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.member")
      }, !common_vendor.unref(hasPagePermission)("page.member") ? {
        b: common_vendor.p({
          title: "无法访问协同提醒",
          description: "当前账号没有查看协同提醒页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "e5"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: loading.value
      }, loading.value ? {
        f: common_vendor.p({
          title: "提醒数据"
        })
      } : errorMessage.value ? {
        h: common_vendor.t(errorMessage.value),
        i: common_vendor.o(retryLoad, "2c"),
        j: common_vendor.p({
          title: "提醒数据"
        })
      } : common_vendor.e({
        k: common_vendor.f(roomTypeOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.key,
            c: filters.roomType === item.key ? 1 : "",
            d: common_vendor.o(($event) => filters.roomType = item.key, item.key)
          };
        }),
        l: common_vendor.t(filters.attentionOnly ? "只看超阈值中" : "只看超阈值"),
        m: filters.attentionOnly ? 1 : "",
        n: common_vendor.o(($event) => filters.attentionOnly = !filters.attentionOnly, "73"),
        o: common_vendor.p({
          title: "筛选条件",
          subtitle: "按桌台类型和是否超阈值筛选提醒项"
        }),
        p: form.target_room_id,
        q: common_vendor.o(($event) => form.target_room_id = $event.detail.value, "3d"),
        r: form.target_room_name,
        s: common_vendor.o(($event) => form.target_room_name = $event.detail.value, "83"),
        t: form.remind_enabled === "1" ? 1 : "",
        v: common_vendor.o(($event) => setReminderEnabled("1"), "49"),
        w: form.remind_enabled === "0" ? 1 : "",
        x: common_vendor.o(($event) => setReminderEnabled("0"), "86"),
        y: form.used_hours,
        z: common_vendor.o(($event) => form.used_hours = $event.detail.value, "16"),
        A: form.threshold_hours,
        B: common_vendor.o(($event) => form.threshold_hours = $event.detail.value, "7c"),
        C: common_vendor.f(quickThresholdOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.key,
            c: form.threshold_hours === item.key ? 1 : "",
            d: common_vendor.o(($event) => applyQuickThreshold(item.key), item.key)
          };
        }),
        D: common_vendor.unref(collabStore).saving,
        E: common_vendor.o(saveReminder, "ab"),
        F: common_vendor.unref(collabStore).saving || !form.target_room_id,
        G: common_vendor.o(($event) => currentReminder.value && resetReminder(currentReminder.value), "2f"),
        H: common_vendor.p({
          title: "提醒设置",
          subtitle: form.target_room_name || common_vendor.unref(currentStoreSummary).storeName || "当前门店"
        }),
        I: reminderSummaryRows.value.length > 0
      }, reminderSummaryRows.value.length > 0 ? {
        J: common_vendor.f(reminderSummaryRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label
          };
        }),
        K: common_vendor.p({
          title: "当前选中桌台",
          subtitle: form.target_room_name || "提醒桌台"
        })
      } : {}, {
        L: common_vendor.unref(collabStore).reminderItems.length === 0
      }, common_vendor.unref(collabStore).reminderItems.length === 0 ? {} : filteredReminderItems.value.length === 0 ? {} : {
        N: common_vendor.f(filteredReminderItems.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.roomName),
            b: common_vendor.t(item.needsAttention ? "已超阈值" : item.enabledText),
            c: common_vendor.n(item.needsAttention ? "status-tag--danger" : item.enabled ? "status-tag--success" : "status-tag--warning"),
            d: common_vendor.t(item.storeName),
            e: common_vendor.t(item.roomTypeText),
            f: common_vendor.t(item.roomId || "-"),
            g: common_vendor.t(item.usedHoursText),
            h: common_vendor.t(item.thresholdHoursText),
            i: common_vendor.t(item.remindFlag ? "已触发" : "未触发"),
            j: common_vendor.t(item.summary),
            k: common_vendor.t(item.updatedAt),
            l: common_vendor.o(($event) => selectReminderItem(item), item.key),
            m: common_vendor.o(($event) => resetReminder(item), item.key),
            n: item.key,
            o: common_vendor.o(($event) => selectReminderItem(item), item.key)
          };
        })
      }, {
        M: filteredReminderItems.value.length === 0,
        O: common_vendor.p({
          title: "提醒桌台列表"
        })
      }), {
        g: errorMessage.value
      }), {
        P: common_vendor.p({
          title: "协同提醒",
          subtitle: "提醒设置首版继续对接旧端已验证的提醒配置能力"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-03b0763c"]]);
wx.createPage(MiniProgramPage);
