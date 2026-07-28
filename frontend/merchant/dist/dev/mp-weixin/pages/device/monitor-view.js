"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_formatters = require("../../utils/formatters.js");
const stores_deviceState = require("../../stores/deviceState.js");
if (!Math) {
  (PermissionEmptyState + SectionCard + DeviceActionPanel + MerchantPageShell)();
}
const DeviceActionPanel = () => "../../components/DeviceActionPanel.js";
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "monitor-view",
  setup(__props) {
    const deviceStore = stores_deviceState.useDeviceStateStore();
    const { currentStoreSummary } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const monitorId = common_vendor.ref("");
    const monitorName = common_vendor.ref("");
    const playMode = common_vendor.ref("real");
    const lastLoadedAt = common_vendor.ref("");
    const playbackForm = common_vendor.reactive({
      selectedDate: formatDate(/* @__PURE__ */ new Date()),
      startHm: "00:00",
      endHm: "23:59"
    });
    const pageError = common_vendor.ref("");
    const canAccessMonitor = common_vendor.computed(
      () => hasActionPermission("device.video.view") || hasActionPermission("device.video.update") || hasActionPermission("merchant.super")
    );
    const baseStream = common_vendor.computed(
      () => deviceStore.monitorStreams.find((item) => item.id === monitorId.value) || null
    );
    const stream = common_vendor.computed(() => {
      var _a, _b, _c, _d, _e, _f, _g, _h, _i;
      const selected = deviceStore.selectedStream && deviceStore.selectedStream.id === monitorId.value ? deviceStore.selectedStream : null;
      if (!selected && !baseStream.value) {
        return null;
      }
      return {
        id: (selected == null ? void 0 : selected.id) || ((_a = baseStream.value) == null ? void 0 : _a.id) || monitorId.value,
        title: (selected == null ? void 0 : selected.title) || ((_b = baseStream.value) == null ? void 0 : _b.title) || monitorName.value || "监控画面",
        roomName: (selected == null ? void 0 : selected.roomName) || ((_c = baseStream.value) == null ? void 0 : _c.roomName) || "未绑定房间",
        streamUrl: (selected == null ? void 0 : selected.streamUrl) || ((_d = baseStream.value) == null ? void 0 : _d.streamUrl) || "",
        accessToken: (selected == null ? void 0 : selected.accessToken) || ((_e = baseStream.value) == null ? void 0 : _e.accessToken) || "",
        deviceSerial: (selected == null ? void 0 : selected.deviceSerial) || ((_f = baseStream.value) == null ? void 0 : _f.deviceSerial) || "",
        channelNo: (selected == null ? void 0 : selected.channelNo) || ((_g = baseStream.value) == null ? void 0 : _g.channelNo) || "",
        providerText: (selected == null ? void 0 : selected.providerText) || ((_h = baseStream.value) == null ? void 0 : _h.providerText) || "EZVIZ",
        statusText: (selected == null ? void 0 : selected.statusText) || ((_i = baseStream.value) == null ? void 0 : _i.statusText) || "未绑定房间"
      };
    });
    const monitorActions = common_vendor.computed(() => {
      var _a, _b, _c;
      return [
        {
          key: "refresh-stream",
          label: "刷新播放",
          description: playMode.value === "real" ? "重新拉取实时监控流" : "重新拉取回放流地址",
          tone: "primary"
        },
        {
          key: "copy-stream-url",
          label: "复制播放地址",
          description: "复制当前监控流地址",
          tone: "success",
          actionType: "copy",
          disabled: !((_a = stream.value) == null ? void 0 : _a.streamUrl)
        },
        {
          key: "copy-access-token",
          label: "复制访问令牌",
          description: "复制播放令牌供排障使用",
          tone: "warning",
          actionType: "copy",
          disabled: !((_b = stream.value) == null ? void 0 : _b.accessToken)
        },
        {
          key: "copy-device-serial",
          label: "复制设备序列号",
          description: "复制监控设备序列号",
          tone: "primary",
          actionType: "copy",
          disabled: !((_c = stream.value) == null ? void 0 : _c.deviceSerial)
        }
      ];
    });
    const canPreviewInline = common_vendor.computed(() => {
      var _a;
      const url = ((_a = stream.value) == null ? void 0 : _a.streamUrl) || "";
      return /\.(m3u8|mp4|webm)(\?|$)/i.test(url);
    });
    const currentError = common_vendor.computed(() => pageError.value);
    const infoRows = common_vendor.computed(() => {
      var _a, _b, _c, _d, _e, _f, _g, _h;
      return [
        { label: "监控标题", value: ((_a = stream.value) == null ? void 0 : _a.title) || monitorName.value || "-" },
        { label: "门店", value: currentStoreSummary.value.storeName || "未选择门店" },
        { label: "房间", value: ((_b = stream.value) == null ? void 0 : _b.roomName) || "-" },
        { label: "播放模式", value: playMode.value === "real" ? "实时" : "回放" },
        { label: "供应商", value: ((_c = stream.value) == null ? void 0 : _c.providerText) || "-" },
        { label: "设备序列号", value: ((_d = stream.value) == null ? void 0 : _d.deviceSerial) || "-" },
        { label: "通道号", value: ((_e = stream.value) == null ? void 0 : _e.channelNo) || "-" },
        { label: "流状态", value: ((_f = stream.value) == null ? void 0 : _f.statusText) || "-" },
        { label: "最近加载", value: lastLoadedAt.value || "-" },
        { label: "播放地址", value: ((_g = stream.value) == null ? void 0 : _g.streamUrl) || "-" },
        { label: "访问令牌", value: ((_h = stream.value) == null ? void 0 : _h.accessToken) || "-" }
      ];
    });
    function formatDate(date) {
      const year = date.getFullYear();
      const month = String(date.getMonth() + 1).padStart(2, "0");
      const day = String(date.getDate()).padStart(2, "0");
      return `${year}-${month}-${day}`;
    }
    function validatePlaybackRange() {
      return playbackForm.startHm < playbackForm.endHm;
    }
    function buildPayload(storeId) {
      const payload = {
        id: monitorId.value,
        monitor_id: monitorId.value,
        store_id: storeId,
        protocol: playMode.value === "playback" ? 4 : 3,
        quality: 1,
        support_h265: 0,
        play_type: playMode.value === "playback" ? 2 : 1
      };
      if (playMode.value === "playback") {
        payload.start_time = `${playbackForm.selectedDate} ${playbackForm.startHm}:00`;
        payload.stop_time = `${playbackForm.selectedDate} ${playbackForm.endHm}:59`;
      }
      return payload;
    }
    async function ensureStreamBundle(storeId) {
      deviceStore.setContext(storeId);
      if (!deviceStore.monitorStreams.some((item) => item.id === monitorId.value)) {
        await deviceStore.loadStoreDevices().catch(() => {
        });
      }
    }
    async function loadStream() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId || !monitorId.value) {
        return;
      }
      if (playMode.value === "playback" && !validatePlaybackRange()) {
        utils_navigation.showToast("结束时间必须晚于开始时间");
        return;
      }
      await ensureStreamBundle(storeId);
      await deviceStore.playMonitor(buildPayload(storeId));
      lastLoadedAt.value = utils_formatters.toDateTimeText((/* @__PURE__ */ new Date()).toISOString());
      pageError.value = "";
    }
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshStream(showSuccess = false) {
      pageError.value = "";
      try {
        await loadStream();
        if (showSuccess) {
          utils_navigation.showToast(playMode.value === "real" ? "实时监控流已刷新" : "回放流已刷新");
        }
      } catch (error) {
        pageError.value = error instanceof Error ? error.message : "监控流加载失败";
        utils_navigation.showToast(pageError.value);
      } finally {
        stopPullRefresh();
      }
    }
    function copyText(value, label) {
      if (!value) {
        utils_navigation.showToast(`暂无可复制的${label}`);
        return;
      }
      const runtime = globalThis.uni;
      if (!(runtime == null ? void 0 : runtime.setClipboardData)) {
        utils_navigation.showToast("当前环境不支持复制");
        return;
      }
      runtime.setClipboardData({
        data: value,
        success: () => utils_navigation.showToast(`${label}已复制`),
        fail: () => utils_navigation.showToast(`${label}复制失败`)
      });
    }
    async function handleAction(action) {
      var _a, _b, _c;
      if (action.key === "refresh-stream") {
        await refreshStream(true);
        return;
      }
      if (action.key === "copy-stream-url") {
        copyText(((_a = stream.value) == null ? void 0 : _a.streamUrl) || "", "播放地址");
        return;
      }
      if (action.key === "copy-access-token") {
        copyText(((_b = stream.value) == null ? void 0 : _b.accessToken) || "", "访问令牌");
        return;
      }
      if (action.key === "copy-device-serial") {
        copyText(((_c = stream.value) == null ? void 0 : _c.deviceSerial) || "", "设备序列号");
      }
    }
    async function switchMode(mode) {
      if (playMode.value === mode) {
        return;
      }
      playMode.value = mode;
      try {
        await loadStream();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "监控模式切换失败");
      }
    }
    async function handleDateChange(value) {
      playbackForm.selectedDate = value;
      if (playMode.value === "playback") {
        await loadStream().catch((error) => {
          utils_navigation.showToast(error instanceof Error ? error.message : "回放日期切换失败");
        });
      }
    }
    async function handleStartChange(value) {
      playbackForm.startHm = value;
      if (!validatePlaybackRange()) {
        utils_navigation.showToast("结束时间必须晚于开始时间");
        return;
      }
      if (playMode.value === "playback") {
        await loadStream().catch((error) => {
          utils_navigation.showToast(error instanceof Error ? error.message : "回放开始时间切换失败");
        });
      }
    }
    async function handleEndChange(value) {
      playbackForm.endHm = value;
      if (!validatePlaybackRange()) {
        utils_navigation.showToast("结束时间必须晚于开始时间");
        return;
      }
      if (playMode.value === "playback") {
        await loadStream().catch((error) => {
          utils_navigation.showToast(error instanceof Error ? error.message : "回放结束时间切换失败");
        });
      }
    }
    common_vendor.onLoad((query) => {
      monitorId.value = typeof query.id === "string" ? query.id : "";
      monitorName.value = typeof query.name === "string" ? decodeURIComponent(query.name) : "";
    });
    common_vendor.onShow(() => {
      void refreshStream();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshStream(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.device") || !canAccessMonitor.value
      }, !common_vendor.unref(hasPagePermission)("page.device") || !canAccessMonitor.value ? {
        b: common_vendor.p({
          title: "无法访问监控查看",
          description: "当前账号没有查看监控画面的权限。"
        })
      } : !monitorId.value ? {
        d: common_vendor.p({
          title: "监控查看"
        })
      } : common_vendor.e({
        e: playMode.value === "real" ? 1 : "",
        f: common_vendor.o(($event) => switchMode("real"), "8c"),
        g: playMode.value === "playback" ? 1 : "",
        h: common_vendor.o(($event) => switchMode("playback"), "38"),
        i: playMode.value === "playback"
      }, playMode.value === "playback" ? {
        j: common_vendor.t(playbackForm.selectedDate),
        k: playbackForm.selectedDate,
        l: common_vendor.o(($event) => handleDateChange($event.detail.value), "d3"),
        m: common_vendor.t(playbackForm.startHm),
        n: playbackForm.startHm,
        o: common_vendor.o(($event) => handleStartChange($event.detail.value), "c9"),
        p: common_vendor.t(playbackForm.endHm),
        q: playbackForm.endHm,
        r: common_vendor.o(($event) => handleEndChange($event.detail.value), "ad")
      } : {}, {
        s: common_vendor.p({
          title: "播放模式",
          subtitle: "实时流与历史回放都走同一条 compat 播放能力"
        }),
        t: common_vendor.o(handleAction, "85"),
        v: common_vendor.p({
          actions: monitorActions.value,
          disabled: common_vendor.unref(deviceStore).actionLoading
        }),
        w: common_vendor.p({
          title: "监控操作",
          subtitle: "刷新流地址并复制排障所需的关键信息"
        }),
        x: common_vendor.unref(deviceStore).actionLoading
      }, common_vendor.unref(deviceStore).actionLoading ? {} : currentError.value ? {
        z: common_vendor.t(currentError.value),
        A: common_vendor.o(($event) => refreshStream(), "0c")
      } : !stream.value ? {} : canPreviewInline.value ? {
        D: stream.value.streamUrl
      } : {}, {
        y: currentError.value,
        B: !stream.value,
        C: canPreviewInline.value,
        E: common_vendor.p({
          title: "视频预览",
          subtitle: "支持直连格式时优先在当前页预览"
        }),
        F: common_vendor.f(infoRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label === "播放地址" || item.label === "访问令牌" ? 1 : "",
            d: item.label
          };
        }),
        G: common_vendor.p({
          title: "监控信息",
          subtitle: "线上排障优先查看流地址、令牌和设备标识"
        })
      }), {
        c: !monitorId.value,
        H: common_vendor.p({
          title: "监控查看",
          subtitle: "监控流刷新、回放、复制排障信息统一跟随当前门店"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-355ac72d"]]);
wx.createPage(MiniProgramPage);
