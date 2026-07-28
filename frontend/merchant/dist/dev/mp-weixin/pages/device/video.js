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
  (PermissionEmptyState + StoreSwitchBar + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "video",
  setup(__props) {
    const deviceStore = stores_deviceState.useDeviceStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const saving = common_vendor.ref(false);
    const selectedStreamId = common_vendor.ref("");
    const pageError = common_vendor.ref("");
    const form = common_vendor.reactive({
      id: "",
      name: "",
      sn: "",
      status: "1",
      platform: "legacy",
      pull_addr: "",
      device_serial: "",
      channel_no: "1",
      product_code: "",
      project_id: "",
      is_wonderful_show: "0",
      sort: "1",
      monitor_sn: "",
      monitor_username: "",
      monitor_password: ""
    });
    const statusOptions = [
      { label: "正常", value: "1" },
      { label: "禁用", value: "0" }
    ];
    const platformOptions = [
      { label: "通用直连", value: "legacy" },
      { label: "海康云眸", value: "hikcloud" }
    ];
    const yesNoOptions = [
      { label: "是", value: "1" },
      { label: "否", value: "0" }
    ];
    const canEdit = common_vendor.computed(
      () => hasActionPermission("device.video.update") || hasActionPermission("merchant.super")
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
    function resetForm() {
      form.id = "";
      form.name = "";
      form.sn = "";
      form.status = "1";
      form.platform = "legacy";
      form.pull_addr = "";
      form.device_serial = "";
      form.channel_no = "1";
      form.product_code = "";
      form.project_id = "";
      form.is_wonderful_show = "0";
      form.sort = "1";
      form.monitor_sn = "";
      form.monitor_username = "";
      form.monitor_password = "";
    }
    function applyVideoDetail(detail) {
      form.id = pickValue(detail, ["id", "device_id", "deviceId"], form.id);
      form.name = pickValue(detail, ["name", "device_name"], form.name);
      form.sn = pickValue(detail, ["sn"], form.sn);
      form.status = pickValue(detail, ["status"], "1");
      form.pull_addr = pickValue(detail, ["pullAddr", "pull_addr"], "");
      form.device_serial = pickValue(detail, ["deviceSerial", "device_serial", "deviceserial"], "");
      form.channel_no = pickValue(detail, ["channelNo", "channel_no", "channelno"], "1");
      form.product_code = pickValue(detail, ["productCode", "product_code", "productcode"], "");
      form.project_id = pickValue(detail, ["projectId", "project_id", "projectid"], "");
      form.is_wonderful_show = pickValue(detail, ["isWonderfulShow", "is_wonderful_show"], "0");
      form.sort = pickValue(detail, ["sort"], "1");
      form.platform = pickValue(detail, ["platform"], "legacy");
      const remark = pickValue(detail, ["remark"], "");
      if (remark) {
        try {
          const parsed = JSON.parse(remark);
          form.platform = pickValue(parsed, ["platform"], form.platform);
        } catch {
        }
      }
    }
    function applyMonitorDetail(detail) {
      form.monitor_sn = pickValue(detail, ["sn"], form.monitor_sn || form.sn);
      form.monitor_username = pickValue(detail, ["username"], form.monitor_username);
      form.monitor_password = pickValue(detail, ["password"], form.monitor_password);
    }
    const streams = common_vendor.computed(() => deviceStore.monitorStreams);
    const selectedStream = common_vendor.computed(
      () => streams.value.find((item) => item.id === selectedStreamId.value) || null
    );
    const currentError = common_vendor.computed(() => pageError.value || deviceStore.error);
    const selectedSummary = common_vendor.computed(() => {
      if (selectedStream.value) {
        return `${selectedStream.value.title} / ${selectedStream.value.roomName}`;
      }
      return "未选择现有监控设备，当前表单将用于新增视频设备。";
    });
    async function loadSelectedDetail() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId || !selectedStreamId.value) {
        return;
      }
      const [videoDetail, monitorDetail] = await Promise.all([
        api_deviceApi.deviceApi.getVideoDeviceDetail({ id: selectedStreamId.value, store_id: storeId }, { storeId }),
        api_deviceApi.deviceApi.getMonitorEditDetail({ id: selectedStreamId.value, store_id: storeId }, { storeId }).catch(() => ({}))
      ]);
      applyVideoDetail(videoDetail);
      applyMonitorDetail(monitorDetail);
    }
    async function loadBundle(preserveSelection = true) {
      var _a;
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        pageError.value = "";
        selectedStreamId.value = "";
        resetForm();
        return;
      }
      pageError.value = "";
      deviceStore.setContext(storeId);
      await deviceStore.loadStoreDevices();
      if (deviceStore.error) {
        selectedStreamId.value = "";
        resetForm();
        return;
      }
      const nextSelectedId = preserveSelection && streams.value.some((item) => item.id === selectedStreamId.value) ? selectedStreamId.value : ((_a = streams.value[0]) == null ? void 0 : _a.id) || "";
      selectedStreamId.value = nextSelectedId;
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
          utils_navigation.showToast("监控设备已刷新");
        }
      } catch (error) {
        pageError.value = error instanceof Error ? error.message : "监控设备加载失败";
        selectedStreamId.value = "";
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
    async function selectStream(streamId) {
      pageError.value = "";
      selectedStreamId.value = streamId;
      resetForm();
      form.id = streamId;
      try {
        await loadSelectedDetail();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "监控设备详情加载失败");
      }
    }
    function startCreate() {
      selectedStreamId.value = "";
      resetForm();
    }
    function openStream(id) {
      utils_navigation.navigateTo(`/pages/device/monitor-view?id=${encodeURIComponent(id)}`);
    }
    async function saveVideoConfig() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        utils_navigation.showToast("请先选择门店");
        return;
      }
      if (!canEdit.value) {
        utils_navigation.showToast("当前账号没有编辑监控设备的权限");
        return;
      }
      if (!form.sn.trim()) {
        utils_navigation.showToast("请输入设备编号");
        return;
      }
      if (!form.name.trim()) {
        utils_navigation.showToast("请输入设备名称");
        return;
      }
      if (form.platform === "hikcloud" && !form.device_serial.trim()) {
        utils_navigation.showToast("海康云眸设备必须填写序列号");
        return;
      }
      saving.value = true;
      pageError.value = "";
      try {
        await Promise.all([
          api_deviceApi.deviceApi.saveVideoDevice(
            {
              id: form.id || void 0,
              name: form.name.trim(),
              sn: form.sn.trim(),
              pull_addr: form.pull_addr.trim(),
              status: Number(form.status || "1"),
              store_id: storeId,
              is_wonderful_show: Number(form.is_wonderful_show || "0"),
              sort: Number(form.sort || "1"),
              platform: form.platform,
              remark: JSON.stringify({ platform: form.platform }),
              deviceSerial: form.device_serial.trim(),
              channelNo: Number(form.channel_no || "1"),
              productCode: form.product_code.trim(),
              projectId: form.project_id.trim()
            },
            { storeId }
          ),
          api_deviceApi.deviceApi.saveMonitor(
            {
              id: form.id || void 0,
              sn: form.monitor_sn.trim() || form.sn.trim(),
              username: form.monitor_username.trim(),
              password: form.monitor_password.trim(),
              store_id: storeId
            },
            { storeId }
          )
        ]);
        await refreshBundle(false, Boolean(selectedStreamId.value || form.id));
        if (currentError.value) {
          return;
        }
        utils_navigation.showToast("监控设备已保存");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "监控设备保存失败");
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
          title: "无法访问监控设备",
          description: "当前账号没有查看监控设备页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "0d"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.unref(deviceStore).loading
      }, common_vendor.unref(deviceStore).loading ? {} : currentError.value ? {
        g: common_vendor.t(currentError.value),
        h: common_vendor.o(retryLoad, "26")
      } : streams.value.length === 0 ? {} : {
        j: common_vendor.f(streams.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.roomName),
            c: common_vendor.t(item.providerText),
            d: common_vendor.t(item.statusText),
            e: item.id,
            f: selectedStreamId.value === item.id ? 1 : "",
            g: common_vendor.o(($event) => selectStream(item.id), item.id)
          };
        })
      }, {
        f: currentError.value,
        i: streams.value.length === 0,
        k: common_vendor.p({
          title: "监控设备列表",
          subtitle: "选中设备后可编辑配置，也可直接跳播放页"
        }),
        l: common_vendor.o(startCreate, "fb"),
        m: !selectedStreamId.value,
        n: common_vendor.o(($event) => openStream(selectedStreamId.value), "ca"),
        o: saving.value || !canEdit.value,
        p: common_vendor.o(saveVideoConfig, "10"),
        q: !canEdit.value,
        r: form.name,
        s: common_vendor.o(($event) => form.name = $event.detail.value, "cc"),
        t: !canEdit.value,
        v: form.sn,
        w: common_vendor.o(($event) => form.sn = $event.detail.value, "00"),
        x: common_vendor.f(platformOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value,
            c: form.platform === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.platform = item.value, item.value)
          };
        }),
        y: !canEdit.value,
        z: common_vendor.f(statusOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value,
            c: form.status === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.status = item.value, item.value)
          };
        }),
        A: !canEdit.value,
        B: !canEdit.value,
        C: form.pull_addr,
        D: common_vendor.o(($event) => form.pull_addr = $event.detail.value, "4f"),
        E: !canEdit.value,
        F: form.device_serial,
        G: common_vendor.o(($event) => form.device_serial = $event.detail.value, "c0"),
        H: !canEdit.value,
        I: form.channel_no,
        J: common_vendor.o(($event) => form.channel_no = $event.detail.value, "1c"),
        K: !canEdit.value,
        L: form.product_code,
        M: common_vendor.o(($event) => form.product_code = $event.detail.value, "6f"),
        N: !canEdit.value,
        O: form.project_id,
        P: common_vendor.o(($event) => form.project_id = $event.detail.value, "2a"),
        Q: !canEdit.value,
        R: form.sort,
        S: common_vendor.o(($event) => form.sort = $event.detail.value, "52"),
        T: common_vendor.f(yesNoOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: `wonderful-${item.value}`,
            c: form.is_wonderful_show === item.value ? 1 : "",
            d: common_vendor.o(($event) => form.is_wonderful_show = item.value, `wonderful-${item.value}`)
          };
        }),
        U: !canEdit.value,
        V: common_vendor.p({
          title: "配置详情",
          subtitle: selectedSummary.value
        }),
        W: !canEdit.value,
        X: form.monitor_sn,
        Y: common_vendor.o(($event) => form.monitor_sn = $event.detail.value, "1e"),
        Z: !canEdit.value,
        aa: form.monitor_username,
        ab: common_vendor.o(($event) => form.monitor_username = $event.detail.value, "de"),
        ac: !canEdit.value,
        ad: form.monitor_password,
        ae: common_vendor.o(($event) => form.monitor_password = $event.detail.value, "0b"),
        af: common_vendor.p({
          title: "监控凭据",
          subtitle: "兼容旧 monitorEdit 接口的最小配置项"
        })
      }), {
        ag: common_vendor.p({
          title: "监控设备",
          subtitle: "视频设备配置、监控凭据和播放入口统一跟随当前门店"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-125f34b9"]]);
wx.createPage(MiniProgramPage);
