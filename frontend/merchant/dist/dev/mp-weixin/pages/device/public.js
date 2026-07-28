"use strict";
const common_vendor = require("../../common/vendor.js");
const api_deviceApi = require("../../api/deviceApi.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_formatters = require("../../utils/formatters.js");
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
  __name: "public",
  setup(__props) {
    const deviceStore = stores_deviceState.useDeviceStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const saving = common_vendor.ref(false);
    const selectedDeviceId = common_vendor.ref("");
    const deviceTypeOptions = common_vendor.ref([]);
    const pageError = common_vendor.ref("");
    const form = common_vendor.reactive({
      id: "",
      name: "",
      lock_no: "",
      status: "1",
      is_pub: "1",
      type: "",
      type_label: "",
      lock_type: "1",
      lock_sn: "",
      is_ai: "1",
      led_is_bluetooth: "0",
      ktbl_prd_id: "",
      ktbl_dev_name: "",
      is_ktbl_only: "0",
      ktbl_type: "1",
      access_qr: ""
    });
    const statusOptions = [
      { label: "正常", value: "1" },
      { label: "禁用", value: "0" },
      { label: "故障", value: "2" }
    ];
    const yesNoOptions = [
      { label: "是", value: "1" },
      { label: "否", value: "0" }
    ];
    const lockTypeOptions = [
      { label: "顶配版", value: "1" },
      { label: "高级版", value: "2" },
      { label: "K12 盒子", value: "3" },
      { label: "棋牌盒子", value: "4" }
    ];
    const ktblTypeOptions = [
      { label: "空调", value: "1" },
      { label: "新风", value: "2" }
    ];
    const canEdit = common_vendor.computed(
      () => hasActionPermission("device.public.update") || hasActionPermission("device.public.operate") || hasActionPermission("merchant.super")
    );
    function pickValue(record, keys, fallback = "") {
      for (const key of keys) {
        const value = record[key];
        if (value === null || value === void 0) {
          continue;
        }
        if (typeof value === "boolean") {
          return value ? "1" : "0";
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
    function isAccessDevice(item) {
      const text = `${item.deviceTypeText} ${item.name}`.toLowerCase();
      return text.includes("门") || text.includes("柜") || text.includes("access") || text.includes("door");
    }
    function isVideoDevice(item) {
      const text = `${item.deviceTypeText} ${item.name}`.toLowerCase();
      return text.includes("监控") || text.includes("摄像") || text.includes("monitor") || text.includes("video");
    }
    function updateTypeLabel() {
      const activeOption = deviceTypeOptions.value.find((item) => item.value === form.type);
      form.type_label = (activeOption == null ? void 0 : activeOption.label) || form.type_label || "";
    }
    function resetForm() {
      form.id = "";
      form.name = "";
      form.lock_no = "";
      form.status = "1";
      form.is_pub = "1";
      form.type = "";
      form.type_label = "";
      form.lock_type = "1";
      form.lock_sn = "";
      form.is_ai = "1";
      form.led_is_bluetooth = "0";
      form.ktbl_prd_id = "";
      form.ktbl_dev_name = "";
      form.is_ktbl_only = "0";
      form.ktbl_type = "1";
      form.access_qr = "";
    }
    function applyPublicDetail(detail) {
      form.id = pickValue(detail, ["id", "device_id", "deviceId"], form.id);
      form.name = pickValue(detail, ["name", "device_name"], form.name);
      form.lock_no = pickValue(detail, ["lockNo", "lock_no", "device_no"], "");
      form.status = pickValue(detail, ["status"], "1");
      form.is_pub = pickValue(detail, ["isPub", "is_pub"], "1");
      form.type = pickValue(detail, ["type"], "");
      form.type_label = pickValue(detail, ["typeS", "type_name", "device_type_name"], "");
      form.lock_type = pickValue(detail, ["lockType", "lock_type"], "1");
      form.lock_sn = pickValue(detail, ["lockSn", "lock_sn"], "");
      form.is_ai = pickValue(detail, ["isAi", "is_ai"], "1");
      form.led_is_bluetooth = pickValue(detail, ["ledIsBluetooth", "led_is_bluetooth"], "0");
      form.ktbl_prd_id = pickValue(detail, ["ktblPrdId", "ktbl_prd_id"], "");
      form.ktbl_dev_name = pickValue(detail, ["ktblDevName", "ktbl_dev_name"], "");
      form.is_ktbl_only = pickValue(detail, ["isKtblOnly", "is_ktbl_only"], "0");
      form.ktbl_type = pickValue(detail, ["ktblType", "ktbl_type"], "1");
      form.access_qr = pickValue(detail, ["accessQr", "access_qr"], "");
      updateTypeLabel();
    }
    const publicDeviceCards = common_vendor.computed(
      () => deviceStore.deviceCards.filter((item) => !isAccessDevice(item) && !isVideoDevice(item)).map((item) => ({
        ...item,
        actions: item.actions.map(
          (action) => {
            var _a;
            return action.key === "monitor-view" ? {
              ...action,
              route: `/pages/device/monitor-view?id=${encodeURIComponent(String(((_a = action.payload) == null ? void 0 : _a.id) || item.id))}`
            } : action;
          }
        )
      }))
    );
    const selectedCard = common_vendor.computed(
      () => publicDeviceCards.value.find((item) => item.id === selectedDeviceId.value) || null
    );
    const selectedActions = common_vendor.computed(() => {
      var _a;
      return ((_a = selectedCard.value) == null ? void 0 : _a.actions) || [];
    });
    const currentError = common_vendor.computed(() => pageError.value || deviceStore.error);
    const typePickerLabels = common_vendor.computed(() => deviceTypeOptions.value.map((item) => item.label));
    const selectedSummary = common_vendor.computed(() => {
      if (selectedCard.value) {
        return `${selectedCard.value.deviceTypeText} / ${selectedCard.value.bindScopeText}`;
      }
      return "未选择现有设备，当前表单将用于新增公共设备。";
    });
    async function loadTypeOptions(storeId) {
      const result = await api_deviceApi.deviceApi.getPublicDeviceTypes({ lable: "text" }, { storeId });
      const rawList = Array.isArray(result.data) ? result.data : [];
      deviceTypeOptions.value = rawList.map((item, index) => ({
        value: utils_formatters.stringifyId(item.id ?? item.value ?? index + 1),
        label: utils_formatters.readNullableString(item.text ?? item.label ?? item.name, `类型 ${index + 1}`)
      }));
      updateTypeLabel();
    }
    async function loadSelectedDetail() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId || !selectedDeviceId.value) {
        return;
      }
      const detail = await api_deviceApi.deviceApi.getPublicDeviceDetail(
        { id: selectedDeviceId.value, store_id: storeId },
        { storeId }
      );
      applyPublicDetail(detail);
    }
    async function loadBundle(preserveSelection = true) {
      var _a;
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        pageError.value = "";
        resetForm();
        selectedDeviceId.value = "";
        return;
      }
      pageError.value = "";
      deviceStore.setContext(storeId);
      await Promise.all([
        deviceStore.loadStoreDevices(),
        loadTypeOptions(storeId)
      ]);
      if (deviceStore.error) {
        selectedDeviceId.value = "";
        resetForm();
        return;
      }
      const cards = publicDeviceCards.value;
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
          utils_navigation.showToast("公共设备已刷新");
        }
      } catch (error) {
        pageError.value = error instanceof Error ? error.message : "公共设备加载失败";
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
        utils_navigation.showToast(error instanceof Error ? error.message : "公共设备详情加载失败");
      }
    }
    function startCreate() {
      selectedDeviceId.value = "";
      resetForm();
    }
    async function handleAction(action) {
      pageError.value = "";
      try {
        if (action.actionType === "navigate" && action.route) {
          utils_navigation.navigateTo(action.route);
          return;
        }
        await deviceStore.runAction(action);
        await refreshBundle(false, true);
        if (currentError.value) {
          return;
        }
        utils_navigation.showToast("设备动作已执行");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "设备动作执行失败");
      }
    }
    async function saveDeviceConfig() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        utils_navigation.showToast("请先选择门店");
        return;
      }
      if (!canEdit.value) {
        utils_navigation.showToast("当前账号没有编辑公共设备的权限");
        return;
      }
      if (!form.name.trim()) {
        utils_navigation.showToast("请输入设备名称");
        return;
      }
      if (!form.type) {
        utils_navigation.showToast("请选择设备类型");
        return;
      }
      if (!form.lock_no.trim() && form.type !== "4") {
        utils_navigation.showToast("请输入设备编号");
        return;
      }
      saving.value = true;
      pageError.value = "";
      try {
        await api_deviceApi.deviceApi.savePublicDevice(
          {
            id: form.id || void 0,
            name: form.name.trim(),
            lock_no: form.lock_no.trim(),
            status: Number(form.status || "1"),
            is_pub: Number(form.is_pub || "1"),
            type: Number(form.type || "0"),
            lock_type: Number(form.lock_type || "1"),
            lock_sn: form.lock_sn.trim(),
            is_ai: Number(form.is_ai || "0"),
            led_is_bluetooth: Number(form.led_is_bluetooth || "0"),
            ktbl_prd_id: form.ktbl_prd_id.trim(),
            ktbl_dev_name: form.ktbl_dev_name.trim(),
            is_ktbl_only: Number(form.is_ktbl_only || "0"),
            ktbl_type: Number(form.ktbl_type || "1"),
            store_id: storeId
          },
          { storeId }
        );
        await refreshBundle(false, Boolean(selectedDeviceId.value || form.id));
        if (currentError.value) {
          return;
        }
        utils_navigation.showToast("公共设备已保存");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "公共设备保存失败");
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
          title: "无法访问公共设备",
          description: "当前账号没有查看公共设备页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "8a"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.unref(deviceStore).loading
      }, common_vendor.unref(deviceStore).loading ? {} : currentError.value ? {
        g: common_vendor.t(currentError.value),
        h: common_vendor.o(retryLoad, "99")
      } : publicDeviceCards.value.length === 0 ? {} : {
        j: common_vendor.f(publicDeviceCards.value, (item, k0, i0) => {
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
        i: publicDeviceCards.value.length === 0,
        k: common_vendor.p({
          title: "设备清单",
          subtitle: "先选中设备，再查看详情或执行动作"
        }),
        l: common_vendor.o(startCreate, "1e"),
        m: saving.value || !canEdit.value,
        n: common_vendor.o(saveDeviceConfig, "6c"),
        o: selectedActions.value.length > 0
      }, selectedActions.value.length > 0 ? {
        p: common_vendor.o(handleAction, "d9"),
        q: common_vendor.p({
          title: "设备动作",
          actions: selectedActions.value,
          disabled: common_vendor.unref(deviceStore).actionLoading
        })
      } : {}, {
        r: !canEdit.value,
        s: form.name,
        t: common_vendor.o(($event) => form.name = $event.detail.value, "19"),
        v: !canEdit.value,
        w: form.lock_no,
        x: common_vendor.o(($event) => form.lock_no = $event.detail.value, "1d"),
        y: common_vendor.t(form.type_label || "请选择设备类型"),
        z: !canEdit.value || typePickerLabels.value.length === 0,
        A: typePickerLabels.value,
        B: common_vendor.o(($event) => {
          var _a;
          form.type = ((_a = deviceTypeOptions.value[$event.detail.value]) == null ? void 0 : _a.value) || form.type;
          updateTypeLabel();
        }, "41"),
        C: common_vendor.f(statusOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value,
            c: form.status === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.status = item.value, item.value)
          };
        }),
        D: !canEdit.value,
        E: common_vendor.f(yesNoOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value,
            c: form.is_pub === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.is_pub = item.value, item.value)
          };
        }),
        F: !canEdit.value,
        G: common_vendor.f(lockTypeOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value,
            c: form.lock_type === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.lock_type = item.value, item.value)
          };
        }),
        H: !canEdit.value,
        I: !canEdit.value,
        J: form.lock_sn,
        K: common_vendor.o(($event) => form.lock_sn = $event.detail.value, "e1"),
        L: common_vendor.f(yesNoOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: `ai-${item.value}`,
            c: form.is_ai === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.is_ai = item.value, `ai-${item.value}`)
          };
        }),
        M: !canEdit.value,
        N: common_vendor.f(yesNoOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: `led-${item.value}`,
            c: form.led_is_bluetooth === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.led_is_bluetooth = item.value, `led-${item.value}`)
          };
        }),
        O: !canEdit.value,
        P: !canEdit.value,
        Q: form.ktbl_prd_id,
        R: common_vendor.o(($event) => form.ktbl_prd_id = $event.detail.value, "ba"),
        S: !canEdit.value,
        T: form.ktbl_dev_name,
        U: common_vendor.o(($event) => form.ktbl_dev_name = $event.detail.value, "b6"),
        V: common_vendor.f(yesNoOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: `ktbl-only-${item.value}`,
            c: form.is_ktbl_only === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.is_ktbl_only = item.value, `ktbl-only-${item.value}`)
          };
        }),
        W: !canEdit.value,
        X: common_vendor.f(ktblTypeOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value,
            c: form.ktbl_type === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.ktbl_type = item.value, item.value)
          };
        }),
        Y: !canEdit.value,
        Z: common_vendor.p({
          title: "配置详情",
          subtitle: selectedSummary.value
        }),
        aa: common_vendor.t(common_vendor.unref(currentStoreSummary).storeName || "未选择门店"),
        ab: common_vendor.t(form.access_qr || "-"),
        ac: common_vendor.p({
          title: "补充信息",
          subtitle: "兼容旧端返回的二维码和门店级配置摘要"
        })
      }), {
        ad: common_vendor.p({
          title: "公共设备",
          subtitle: "公共设备绑定、基础控制和配置保存统一收口到当前门店"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-9ebdb777"]]);
wx.createPage(MiniProgramPage);
