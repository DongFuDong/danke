"use strict";
const common_vendor = require("../../common/vendor.js");
const api_deviceApi = require("../../api/deviceApi.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_deviceState = require("../../stores/deviceState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + SectionCard + DeviceActionPanel + MerchantPageShell)();
}
const DeviceActionPanel = () => "../../components/DeviceActionPanel.js";
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "access",
  setup(__props) {
    const deviceStore = stores_deviceState.useDeviceStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const saving = common_vendor.ref(false);
    const selectedDeviceId = common_vendor.ref("");
    const pageError = common_vendor.ref("");
    const form = common_vendor.reactive({
      id: "",
      name: "",
      prd_type: "1",
      device_no: "",
      device_id: ""
    });
    const prdTypeOptions = [
      { label: "8 寸旗舰型", value: "1" },
      { label: "5 寸门禁", value: "2" }
    ];
    const canEdit = common_vendor.computed(
      () => hasActionPermission("device.access.update") || hasActionPermission("device.cupboard.update") || hasActionPermission("merchant.super")
    );
    function isAccessDevice(item) {
      const text = `${item.deviceTypeText} ${item.name}`.toLowerCase();
      return text.includes("门") || text.includes("柜") || text.includes("access") || text.includes("door");
    }
    function pickValue(record, keys, fallback = "") {
      for (const key of keys) {
        const value = record[key];
        if (value === null || value === void 0) {
          continue;
        }
        if (typeof value === "number" && Number.isFinite(value)) {
          return String(value);
        }
        if (typeof value === "string" && value.trim() !== "") {
          return value.trim();
        }
      }
      return fallback;
    }
    function resetForm() {
      form.id = "";
      form.name = "";
      form.prd_type = "1";
      form.device_no = "";
      form.device_id = "";
    }
    function applyAccessDetail(detail) {
      form.id = pickValue(detail, ["id", "device_id", "deviceId"], form.id);
      form.name = pickValue(detail, ["name", "device_name"], form.name);
      form.prd_type = pickValue(detail, ["prd_type", "prdType"], "1");
      form.device_no = pickValue(detail, ["deviceNo", "device_no", "sn"], "");
      form.device_id = pickValue(detail, ["deviceId", "device_id"], "");
    }
    const accessCards = common_vendor.computed(
      () => deviceStore.deviceCards.filter((item) => isAccessDevice(item)).map((item) => ({
        ...item,
        actions: item.actions.filter((action) => action.key !== "monitor-view")
      }))
    );
    const selectedCard = common_vendor.computed(
      () => accessCards.value.find((item) => item.id === selectedDeviceId.value) || null
    );
    const selectedActions = common_vendor.computed(() => {
      var _a;
      return ((_a = selectedCard.value) == null ? void 0 : _a.actions) || [];
    });
    const currentError = common_vendor.computed(() => pageError.value || deviceStore.error);
    const selectedSummary = common_vendor.computed(() => {
      if (selectedCard.value) {
        return `${selectedCard.value.deviceTypeText} / ${selectedCard.value.bindScopeText}`;
      }
      return "未选择现有门禁设备，当前表单将用于新增门禁或柜门配置。";
    });
    async function loadSelectedDetail() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId || !selectedDeviceId.value) {
        return;
      }
      const detail = await api_deviceApi.deviceApi.getAccessDeviceDetail(
        { id: selectedDeviceId.value, store_id: storeId },
        { storeId }
      );
      applyAccessDetail(detail);
    }
    async function loadBundle(preserveSelection = true) {
      var _a;
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        pageError.value = "";
        selectedDeviceId.value = "";
        resetForm();
        return;
      }
      pageError.value = "";
      deviceStore.setContext(storeId);
      await deviceStore.loadStoreDevices();
      if (deviceStore.error) {
        selectedDeviceId.value = "";
        resetForm();
        return;
      }
      const cards = accessCards.value;
      if (cards.length === 0) {
        selectedDeviceId.value = "";
        resetForm();
        return;
      }
      const nextSelectedId = preserveSelection && cards.some((item) => item.id === selectedDeviceId.value) ? selectedDeviceId.value : ((_a = cards[0]) == null ? void 0 : _a.id) || "";
      selectedDeviceId.value = nextSelectedId;
      if (!nextSelectedId) {
        resetForm();
        return;
      }
      await loadSelectedDetail();
    }
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshBundle(showSuccess = false, preserveSelection = true) {
      pageError.value = "";
      try {
        await loadBundle(preserveSelection);
        if (currentError.value) {
          utils_navigation.showToast(currentError.value);
          return;
        }
        if (showSuccess) {
          utils_navigation.showToast("门禁柜门设备已刷新");
        }
      } catch (error) {
        pageError.value = error instanceof Error ? error.message : "门禁设备加载失败";
        selectedDeviceId.value = "";
        resetForm();
        utils_navigation.showToast(pageError.value);
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshBundle(false, false);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    async function selectDevice(deviceId) {
      pageError.value = "";
      selectedDeviceId.value = deviceId;
      resetForm();
      form.id = deviceId;
      try {
        await loadSelectedDetail();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "门禁设备详情加载失败");
      }
    }
    function startCreate() {
      selectedDeviceId.value = "";
      resetForm();
    }
    async function handleAction(action) {
      pageError.value = "";
      try {
        await deviceStore.runAction(action);
        await refreshBundle(false, true);
        if (currentError.value) {
          return;
        }
        utils_navigation.showToast("门禁动作已执行");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "门禁动作执行失败");
      }
    }
    async function saveDeviceConfig() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        utils_navigation.showToast("请先选择门店");
        return;
      }
      if (!canEdit.value) {
        utils_navigation.showToast("当前账号没有编辑门禁设备的权限");
        return;
      }
      if (!form.name.trim()) {
        utils_navigation.showToast("请输入设备名称");
        return;
      }
      if (!form.device_no.trim()) {
        utils_navigation.showToast("请输入设备编号");
        return;
      }
      saving.value = true;
      pageError.value = "";
      try {
        await api_deviceApi.deviceApi.saveAccessDevice(
          {
            id: form.id || void 0,
            name: form.name.trim(),
            prd_type: Number(form.prd_type || "1"),
            device_no: form.device_no.trim(),
            device_id: form.prd_type === "1" ? form.device_id.trim() : "",
            store_id: storeId
          },
          { storeId }
        );
        await refreshBundle(false, Boolean(selectedDeviceId.value || form.id));
        if (currentError.value) {
          return;
        }
        utils_navigation.showToast("门禁设备已保存");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "门禁设备保存失败");
      } finally {
        saving.value = false;
      }
    }
    function retryLoad() {
      void refreshBundle();
    }
    common_vendor.onShow(() => {
      void refreshBundle();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshBundle(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.device")
      }, !common_vendor.unref(hasPagePermission)("page.device") ? {
        b: common_vendor.p({
          title: "无法访问门禁页",
          description: "当前账号没有查看门禁设备页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "e5"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.unref(deviceStore).loading
      }, common_vendor.unref(deviceStore).loading ? {} : currentError.value ? {
        g: common_vendor.t(currentError.value),
        h: common_vendor.o(retryLoad, "14")
      } : accessCards.value.length === 0 ? {} : {
        j: common_vendor.f(accessCards.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.name),
            b: common_vendor.t(item.statusText),
            c: common_vendor.n(`status-tag--${item.statusTone}`),
            d: common_vendor.t(item.deviceTypeText),
            e: common_vendor.t(item.bindScopeText),
            f: common_vendor.t(item.detailText),
            g: item.id,
            h: selectedDeviceId.value === item.id ? 1 : "",
            i: common_vendor.o(($event) => selectDevice(item.id), item.id)
          };
        })
      }, {
        f: currentError.value,
        i: accessCards.value.length === 0,
        k: common_vendor.p({
          title: "门禁设备",
          subtitle: "选择设备后可查看状态、执行动作和修改配置"
        }),
        l: common_vendor.o(startCreate, "f2"),
        m: saving.value || !canEdit.value,
        n: common_vendor.o(saveDeviceConfig, "42"),
        o: selectedActions.value.length > 0
      }, selectedActions.value.length > 0 ? {
        p: common_vendor.o(handleAction, "11"),
        q: common_vendor.p({
          title: "门禁动作",
          actions: selectedActions.value,
          disabled: common_vendor.unref(deviceStore).actionLoading
        })
      } : {}, {
        r: !canEdit.value,
        s: form.name,
        t: common_vendor.o(($event) => form.name = $event.detail.value, "a5"),
        v: common_vendor.f(prdTypeOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value,
            c: form.prd_type === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.prd_type = item.value, item.value)
          };
        }),
        w: !canEdit.value,
        x: !canEdit.value,
        y: form.device_no,
        z: common_vendor.o(($event) => form.device_no = $event.detail.value, "e4"),
        A: form.prd_type === "1"
      }, form.prd_type === "1" ? {
        B: !canEdit.value,
        C: form.device_id,
        D: common_vendor.o(($event) => form.device_id = $event.detail.value, "98")
      } : {}, {
        E: common_vendor.p({
          title: "配置详情",
          subtitle: selectedSummary.value
        })
      }), {
        F: common_vendor.p({
          title: "门禁柜门",
          subtitle: "门禁、柜门设备详情和配置保存统一收口到当前门店"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-05cc3ab2"]]);
wx.createPage(MiniProgramPage);
