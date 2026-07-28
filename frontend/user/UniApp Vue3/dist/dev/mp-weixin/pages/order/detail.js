"use strict";
const common_vendor = require("../../common/vendor.js");
const api_orderApi = require("../../api/orderApi.js");
const api_deviceApi = require("../../api/deviceApi.js");
const api_storeApi = require("../../api/storeApi.js");
const types_userViews = require("../../types/userViews.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_query = require("../../utils/query.js");
const utils_telemetry = require("../../utils/telemetry.js");
if (!Math) {
  (PageErrorState + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const PageErrorState = () => "../../components/PageErrorState.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "detail",
  setup(__props) {
    const detail = common_vendor.ref(null);
    const orderNo = common_vendor.ref("");
    const roomDevices = common_vendor.ref([]);
    const deviceLoading = common_vendor.ref(false);
    const loadError = common_vendor.ref("");
    const storeAddress = common_vendor.ref("");
    const wifiName = common_vendor.ref("Super Eggshell Wi-Fi");
    const wifiPassword = common_vendor.ref("");
    const timelineRows = common_vendor.computed(() => {
      var _a;
      return ((_a = detail.value) == null ? void 0 : _a.timeline) || [];
    });
    const normalizedStatus = common_vendor.computed(() => {
      var _a;
      return (((_a = detail.value) == null ? void 0 : _a.status) || "").toUpperCase();
    });
    const availableActions = common_vendor.computed(() => {
      var _a;
      return ((_a = detail.value) == null ? void 0 : _a.availableActions) || [];
    });
    const canShareVisitors = common_vendor.computed(() => {
      var _a;
      return availableActions.value.length > 0 || Boolean((_a = detail.value) == null ? void 0 : _a.orderNo);
    });
    const startTime = common_vendor.computed(() => {
      var _a;
      if (!((_a = detail.value) == null ? void 0 : _a.startAt)) {
        return null;
      }
      const timestamp = new Date(detail.value.startAt.replace(" ", "T")).getTime();
      return Number.isFinite(timestamp) ? timestamp : null;
    });
    const arrivalWindowTime = common_vendor.computed(() => startTime.value === null ? null : startTime.value - 30 * 60 * 1e3);
    const isWaitUse = common_vendor.computed(() => normalizedStatus.value === "WAIT_USE");
    const isInUse = common_vendor.computed(() => normalizedStatus.value === "IN_USE");
    const canRenewOrder = common_vendor.computed(() => {
      return hasAvailableAction("renew", "renewal", "extend_order") || isInUse.value;
    });
    const canLeaveEarlyAction = common_vendor.computed(() => {
      return hasAvailableAction("finish", "complete_order", "leave_early", "confirm_finish") || isInUse.value;
    });
    const canArriveNow = common_vendor.computed(() => {
      if (!isWaitUse.value) {
        return false;
      }
      if (arrivalWindowTime.value === null) {
        return true;
      }
      return Date.now() >= arrivalWindowTime.value;
    });
    const canUseDeviceActions = common_vendor.computed(() => isInUse.value || canArriveNow.value);
    const arrivalHint = common_vendor.computed(() => {
      var _a;
      if (!isWaitUse.value) {
        return "";
      }
      if (canArriveNow.value) {
        return "已进入到店时间，可点击提前到店开始本次订单。";
      }
      const windowText = ((_a = detail.value) == null ? void 0 : _a.startAt) ? detail.value.startAt.slice(0, 16) : "预约开始时间待确认";
      return `订单已支付，当前为待到店。预约开始前 30 分钟内才可以提前到店，预约时间：${windowText}`;
    });
    const visibleRoomDevices = common_vendor.computed(() => roomDevices.value);
    const displayWifiPassword = common_vendor.computed(() => wifiPassword.value || "到店后查看");
    async function loadDetail(currentOrderNo) {
      try {
        const response = await api_orderApi.orderApi.detail(currentOrderNo);
        detail.value = types_userViews.toOrderDetailView(response);
        loadError.value = "";
        await Promise.all([loadRoomDevices(), loadStoreSnapshot()]);
      } catch (error) {
        detail.value = null;
        roomDevices.value = [];
        loadError.value = error instanceof Error ? error.message : "订单详情加载失败";
      }
    }
    function hasAvailableAction(...candidates) {
      const normalized = availableActions.value.map((item) => item.toLowerCase());
      return candidates.some((candidate) => normalized.includes(candidate.toLowerCase()));
    }
    async function loadRoomDevices() {
      var _a;
      if (!((_a = detail.value) == null ? void 0 : _a.roomId)) {
        roomDevices.value = [];
        return;
      }
      deviceLoading.value = true;
      try {
        const response = await api_deviceApi.deviceApi.listRoomDevices(detail.value.roomId, {
          store_id: detail.value.storeId || void 0
        });
        roomDevices.value = response.items;
      } catch {
        roomDevices.value = [];
      } finally {
        deviceLoading.value = false;
      }
    }
    async function loadStoreSnapshot() {
      var _a;
      if (!((_a = detail.value) == null ? void 0 : _a.storeId)) {
        return;
      }
      try {
        const store = await api_storeApi.storeApi.detail(detail.value.storeId);
        storeAddress.value = String(store.address || "");
        wifiName.value = String(store.wifiName || "Super Eggshell Wi-Fi");
        wifiPassword.value = String(store.wifiPassword || "");
      } catch {
        storeAddress.value = "";
        wifiName.value = "Super Eggshell Wi-Fi";
        wifiPassword.value = "";
      }
    }
    async function copyOrderNo() {
      var _a;
      const success = await utils_navigation.copyText(orderNo.value || ((_a = detail.value) == null ? void 0 : _a.orderNo) || "");
      utils_navigation.showToast(success ? "订单号已复制" : "复制失败");
    }
    function openMapHint() {
      if (!storeAddress.value) {
        utils_navigation.showToast("当前门店地址待确认，请先联系门店");
        return;
      }
      utils_navigation.showToast(`请根据门店地址到店：${storeAddress.value}`);
    }
    function callManager() {
      utils_navigation.showToast("请联系门店前台或商户端协助处理当前订单");
    }
    async function copyWifiPassword() {
      if (!wifiPassword.value) {
        utils_navigation.showToast("当前门店暂未提供 WiFi 密码");
        return;
      }
      const success = await utils_navigation.copyText(wifiPassword.value);
      utils_navigation.showToast(success ? "WiFi 密码已复制" : "复制失败");
    }
    function connectWifi() {
      if (!wifiPassword.value) {
        utils_navigation.showToast("当前门店暂未提供 WiFi 信息");
        return;
      }
      utils_navigation.showToast(`请在系统 WiFi 列表中连接 ${wifiName.value}`);
    }
    function readDeviceId(device) {
      return String(device.device_id || device.id || "");
    }
    function readDeviceType(device) {
      return String(device.device_type_code || device.type || "").toUpperCase();
    }
    function readDeviceName(device) {
      return String(device.device_name || device.name || "未命名设备");
    }
    function readDeviceSubText(device) {
      const statusText = String(device.status_text || device.status || "状态待确认");
      const detailText = String(device.detail_text || device.device_no || "");
      return detailText ? `${statusText} · ${detailText}` : statusText;
    }
    function readDeviceIcon(device) {
      const type = readDeviceType(device);
      if (isDoorDevice(device)) return "门锁";
      if (type.includes("AIR")) return "空调";
      if (type.includes("LIGHT")) return "灯光";
      if (type.includes("SOCKET")) return "插座";
      if (type.includes("PROJECT") || type.includes("CONTROL")) return "投影";
      return "设备";
    }
    function isDoorDevice(device) {
      const type = readDeviceType(device);
      const category = String(device.category_code || "").toLowerCase();
      return category === "access" || type.includes("DOOR") || type.includes("LOCK") || type.includes("CUPBOARD_DOOR");
    }
    function isMonitorDevice(device) {
      const type = readDeviceType(device);
      const category = String(device.category_code || "").toLowerCase();
      return category === "video" || type.includes("CAMERA") || type.includes("MONITOR");
    }
    async function triggerDoorAction(label, device) {
      if (!orderNo.value) {
        utils_navigation.showToast("缺少订单号，暂时无法执行操作");
        return;
      }
      if (isWaitUse.value && !canArriveNow.value) {
        utils_navigation.showToast(arrivalHint.value || "未到预约开始前 30 分钟，暂不能开始订单");
        return;
      }
      if (!canUseDeviceActions.value) {
        utils_navigation.showToast("当前订单状态暂不能操作设备");
        return;
      }
      try {
        await api_orderApi.orderApi.openDoor(orderNo.value, {
          device_id: device ? readDeviceId(device) : void 0
        });
        utils_navigation.showToast(isWaitUse.value ? "已提前到店，订单开始使用" : `${label}指令已发送`, "success");
        await loadDetail(orderNo.value);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : `${label}操作失败`);
      }
    }
    function startArrival() {
      void triggerDoorAction("提前到店");
    }
    async function triggerDeviceAction(device) {
      var _a, _b;
      if (!canUseDeviceActions.value) {
        utils_navigation.showToast(isWaitUse.value ? arrivalHint.value : "当前订单状态暂不能操作设备");
        return;
      }
      if (isMonitorDevice(device)) {
        utils_navigation.showToast("监控设备暂不在用户端开放操作，请联系门店处理");
        return;
      }
      if (isDoorDevice(device)) {
        await triggerDoorAction(readDeviceName(device), device);
        return;
      }
      try {
        await api_deviceApi.deviceApi.switchDevice({
          store_id: ((_a = detail.value) == null ? void 0 : _a.storeId) || void 0,
          room_id: ((_b = detail.value) == null ? void 0 : _b.roomId) || void 0,
          device_id: readDeviceId(device),
          turn: 1
        });
        utils_navigation.showToast(`${readDeviceName(device)}指令已发送`, "success");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : `${readDeviceName(device)}操作失败`);
      }
    }
    function openExtendOrder() {
      if (!orderNo.value) return;
      utils_navigation.navigateTo(`${utils_appRoutes.USER_APP_ROUTES.orderRenewal}?order_no=${encodeURIComponent(orderNo.value)}`);
    }
    function leaveEarly() {
      utils_navigation.showToast("如需提前离店，请先联系门店协助结单");
    }
    function openShareVisitors() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.mediaShareVisitors);
    }
    common_vendor.onLoad((query) => {
      orderNo.value = utils_query.readQueryValue(query, "order_no") || "";
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.orderDetail,
        orderNo: orderNo.value
      });
      if (orderNo.value) {
        void loadDetail(orderNo.value);
      }
    });
    return (_ctx, _cache) => {
      var _a, _b, _c, _d, _e, _f, _g, _h, _i, _j, _k, _l, _m;
      return common_vendor.e({
        a: loadError.value && !detail.value
      }, loadError.value && !detail.value ? {
        b: common_vendor.p({
          title: "订单详情加载失败",
          description: loadError.value
        })
      } : common_vendor.e({
        c: common_vendor.o(copyOrderNo, "39"),
        d: common_vendor.t(((_a = detail.value) == null ? void 0 : _a.statusText) || "进行中"),
        e: common_vendor.t(((_b = detail.value) == null ? void 0 : _b.storeName) || "门店待确认"),
        f: canShareVisitors.value
      }, canShareVisitors.value ? {
        g: common_vendor.o(openShareVisitors, "b3")
      } : {}, {
        h: common_vendor.t(((_c = detail.value) == null ? void 0 : _c.title) || "订单详情"),
        i: common_vendor.t(((_d = detail.value) == null ? void 0 : _d.storeName) || "门店待确认"),
        j: common_vendor.t(storeAddress.value || "查看到店提示"),
        k: common_vendor.o(openMapHint, "ed"),
        l: common_vendor.t(((_f = (_e = detail.value) == null ? void 0 : _e.bookingTimeText) == null ? void 0 : _f.slice(11, 16)) || "--:--"),
        m: common_vendor.t(((_h = (_g = detail.value) == null ? void 0 : _g.bookingTimeText) == null ? void 0 : _h.slice(0, 10)) || "日期待确认"),
        n: common_vendor.t(((_i = detail.value) == null ? void 0 : _i.roomName) || "房间待确认"),
        o: common_vendor.t(((_j = detail.value) == null ? void 0 : _j.paymentMethodText) || "支付方式待确认"),
        p: common_vendor.t(((_k = detail.value) == null ? void 0 : _k.orderNo) || orderNo.value),
        q: common_vendor.t(((_l = detail.value) == null ? void 0 : _l.summaryAmount) || "¥0.00"),
        r: common_vendor.t(((_m = detail.value) == null ? void 0 : _m.storeName) || "门店待确认"),
        s: common_vendor.o(callManager, "81"),
        t: timelineRows.value.length === 0
      }, timelineRows.value.length === 0 ? {} : {}, {
        v: common_vendor.f(timelineRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.occurredAt),
            c: item.key
          };
        }),
        w: isWaitUse.value
      }, isWaitUse.value ? {
        x: common_vendor.t(arrivalHint.value)
      } : {}, {
        y: common_vendor.t(wifiName.value),
        z: common_vendor.t(displayWifiPassword.value),
        A: common_vendor.o(copyWifiPassword, "35"),
        B: common_vendor.o(connectWifi, "ba"),
        C: deviceLoading.value
      }, deviceLoading.value ? {} : visibleRoomDevices.value.length === 0 ? {} : {
        E: common_vendor.f(visibleRoomDevices.value, (device, k0, i0) => {
          return {
            a: common_vendor.t(readDeviceIcon(device)),
            b: common_vendor.t(readDeviceName(device)),
            c: common_vendor.t(readDeviceSubText(device)),
            d: common_vendor.t(isMonitorDevice(device) ? "查看" : isDoorDevice(device) ? isWaitUse.value ? "提前到店" : "开门" : "开启"),
            e: common_vendor.o(($event) => triggerDeviceAction(device), readDeviceId(device)),
            f: readDeviceId(device)
          };
        }),
        F: !canUseDeviceActions.value ? 1 : ""
      }, {
        D: visibleRoomDevices.value.length === 0,
        G: isWaitUse.value
      }, isWaitUse.value ? {
        H: !canArriveNow.value ? 1 : "",
        I: common_vendor.o(startArrival, "ca")
      } : isInUse.value ? {
        K: !canRenewOrder.value ? 1 : "",
        L: common_vendor.o(($event) => canRenewOrder.value && openExtendOrder(), "fd"),
        M: !canLeaveEarlyAction.value ? 1 : "",
        N: common_vendor.o(($event) => canLeaveEarlyAction.value && leaveEarly(), "3a")
      } : {}, {
        J: isInUse.value
      }), {
        O: common_vendor.p({
          title: "订单详情",
          showBack: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-5511cfa9"]]);
wx.createPage(MiniProgramPage);
