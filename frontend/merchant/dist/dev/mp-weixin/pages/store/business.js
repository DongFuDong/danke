"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const api_storeApi = require("../../api/storeApi.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_formatters = require("../../utils/formatters.js");
const stores_storeConfigState = require("../../stores/storeConfigState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "business",
  setup(__props) {
    const storeConfigStore = stores_storeConfigState.useStoreConfigStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const form = common_vendor.reactive({
      business_status: "OPEN",
      occurred_at: "",
      tq_business_start: "",
      tq_business_end: "",
      qp_business_start: "",
      qp_business_end: ""
    });
    const canEdit = common_vendor.computed(() => hasActionPermission("store.update") || hasActionPermission("merchant.super"));
    const validationText = common_vendor.ref("");
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    const statusOptions = ["OPEN", "CLOSED", "PAUSED", "MAINTENANCE"];
    const businessHoursSummary = common_vendor.computed(() => {
      const tqRange = [form.tq_business_start, form.tq_business_end].filter(Boolean).join(" - ") || "未设置";
      const qpRange = [form.qp_business_start, form.qp_business_end].filter(Boolean).join(" - ") || "未设置";
      return [
        `台球营业时间：${tqRange}`,
        `棋牌营业时间：${qpRange}`
      ].join(" / ");
    });
    function readHourValue(record, keys) {
      if (!record) {
        return "";
      }
      for (const key of keys) {
        const value = utils_formatters.readNullableString(record[key], "");
        if (value) {
          return value;
        }
      }
      return "";
    }
    async function loadBusiness() {
      var _a;
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        return;
      }
      storeConfigStore.setStoreId(storeId);
      await storeConfigStore.loadStoreBundle(storeId);
      form.business_status = ((_a = storeConfigStore.profile) == null ? void 0 : _a.businessStatusText) || "OPEN";
      const hours = storeConfigStore.businessHours || {};
      form.occurred_at = readHourValue(hours, ["occurred_at", "occurredAt"]);
      form.tq_business_start = readHourValue(hours, ["tq_business_start", "tqBusinessStart"]);
      form.tq_business_end = readHourValue(hours, ["tq_business_end", "tqBusinessEnd"]);
      form.qp_business_start = readHourValue(hours, ["qp_business_start", "qpBusinessStart"]);
      form.qp_business_end = readHourValue(hours, ["qp_business_end", "qpBusinessEnd"]);
      validationText.value = "";
    }
    async function refreshBusiness(showSuccess = false) {
      try {
        await loadBusiness();
        if (showSuccess && !storeConfigStore.error) {
          utils_navigation.showToast("营业状态已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "营业状态加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshBusiness();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    async function submitBusiness() {
      if (!canEdit.value) {
        utils_navigation.showToast("当前角色没有编辑营业状态的权限");
        return;
      }
      try {
        await storeConfigStore.updateProfile({
          business_status: form.business_status
        });
        await storeConfigStore.updateBusinessHours({
          occurred_at: form.occurred_at || void 0,
          business_status: form.business_status,
          tq_business_start: form.tq_business_start || void 0,
          tq_business_end: form.tq_business_end || void 0,
          qp_business_start: form.qp_business_start || void 0,
          qp_business_end: form.qp_business_end || void 0
        });
        utils_navigation.showToast("营业状态已更新");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "营业状态更新失败");
      }
    }
    async function validateBusiness() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        return;
      }
      try {
        const result = await api_storeApi.storeApi.validateBusinessHours(storeId, {
          occurred_at: form.occurred_at || void 0
        }, { storeId });
        validationText.value = result.valid ? `当前时段可营业${result.nextOpenAt ? `，下次切换时间 ${result.nextOpenAt}` : ""}` : result.reason || "当前时段不可营业";
        utils_navigation.showToast("营业时间校验完成");
      } catch (error) {
        validationText.value = error instanceof Error ? error.message : "营业时间校验失败";
        utils_navigation.showToast(validationText.value);
      }
    }
    common_vendor.onShow(() => {
      void refreshBusiness();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshBusiness(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.store")
      }, !common_vendor.unref(hasPagePermission)("page.store") ? {
        b: common_vendor.p({
          title: "无法访问营业状态",
          description: "当前账号没有查看营业状态页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "33"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.unref(storeConfigStore).loading && !common_vendor.unref(storeConfigStore).profile
      }, common_vendor.unref(storeConfigStore).loading && !common_vendor.unref(storeConfigStore).profile ? {} : common_vendor.unref(storeConfigStore).error && !common_vendor.unref(storeConfigStore).profile ? {
        g: common_vendor.t(common_vendor.unref(storeConfigStore).error),
        h: common_vendor.o(($event) => refreshBusiness(), "73")
      } : {
        i: common_vendor.t(form.business_status || "请选择营业状态"),
        j: !canEdit.value,
        k: statusOptions,
        l: common_vendor.o(($event) => form.business_status = statusOptions[$event.detail.value] || form.business_status, "6f"),
        m: !canEdit.value,
        n: form.occurred_at,
        o: common_vendor.o(($event) => form.occurred_at = $event.detail.value, "72"),
        p: !canEdit.value,
        q: form.tq_business_start,
        r: common_vendor.o(($event) => form.tq_business_start = $event.detail.value, "ef"),
        s: !canEdit.value,
        t: form.tq_business_end,
        v: common_vendor.o(($event) => form.tq_business_end = $event.detail.value, "0d"),
        w: !canEdit.value,
        x: form.qp_business_start,
        y: common_vendor.o(($event) => form.qp_business_start = $event.detail.value, "5c"),
        z: !canEdit.value,
        A: form.qp_business_end,
        B: common_vendor.o(($event) => form.qp_business_end = $event.detail.value, "d2"),
        C: common_vendor.o(validateBusiness, "90"),
        D: !canEdit.value || common_vendor.unref(storeConfigStore).saving,
        E: common_vendor.o(submitBusiness, "29")
      }, {
        f: common_vendor.unref(storeConfigStore).error && !common_vendor.unref(storeConfigStore).profile,
        F: common_vendor.p({
          title: "状态编辑"
        }),
        G: common_vendor.t(form.business_status || "-"),
        H: common_vendor.t(validationText.value || "尚未校验"),
        I: common_vendor.p({
          title: "营业时间摘要",
          subtitle: businessHoursSummary.value
        })
      }), {
        J: common_vendor.p({
          title: "营业状态",
          subtitle: "营业状态与营业时间统一绑定当前门店"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-94d030cc"]]);
wx.createPage(MiniProgramPage);
