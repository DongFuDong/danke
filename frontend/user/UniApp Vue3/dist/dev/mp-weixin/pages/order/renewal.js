"use strict";
const common_vendor = require("../../common/vendor.js");
const api_orderApi = require("../../api/orderApi.js");
require("../../stores/index.js");
const types_userViews = require("../../types/userViews.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_query = require("../../utils/query.js");
const utils_telemetry = require("../../utils/telemetry.js");
const stores_paymentDraft = require("../../stores/paymentDraft.js");
if (!Math) {
  AppPageShell();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "renewal",
  setup(__props) {
    const paymentDraftStore = stores_paymentDraft.usePaymentDraftStore();
    const orderNo = common_vendor.ref("");
    const detail = common_vendor.ref(null);
    const loading = common_vendor.ref(false);
    const submitting = common_vendor.ref(false);
    const selectedMinutes = common_vendor.ref(60);
    const selectedChannel = common_vendor.ref("wechat");
    const durationOptions = [
      { minutes: 30, label: "30 分钟" },
      { minutes: 60, label: "1 小时" },
      { minutes: 120, label: "2 小时" }
    ];
    const selectedDurationText = common_vendor.computed(() => {
      var _a;
      return ((_a = durationOptions.find((item) => item.minutes === selectedMinutes.value)) == null ? void 0 : _a.label) || "1 小时";
    });
    const estimatedAmountText = common_vendor.computed(() => types_userViews.formatAmount(Math.max(0, selectedMinutes.value / 60) * 30));
    async function loadDetail() {
      if (!orderNo.value) {
        return;
      }
      loading.value = true;
      try {
        const response = await api_orderApi.orderApi.detail(orderNo.value);
        detail.value = types_userViews.toOrderDetailView(response);
      } catch {
        detail.value = null;
      } finally {
        loading.value = false;
      }
    }
    async function submitRenewal() {
      if (!orderNo.value) {
        utils_navigation.showToast("缺少订单号，无法续时");
        return;
      }
      submitting.value = true;
      try {
        const renewal = await api_orderApi.orderApi.renew(orderNo.value, {
          duration_minutes: selectedMinutes.value,
          channel: selectedChannel.value
        });
        const resourceNo = String(
          renewal.renewal_no || renewal.renewalNo || renewal.resource_no || renewal.resourceNo || orderNo.value
        );
        paymentDraftStore.setDraft({
          scene: "order_renewal",
          resourceType: "order_renewal",
          resourceNo,
          orderNo: orderNo.value,
          reservationNo: "",
          selectedChannel: selectedChannel.value,
          paymentIntent: renewal.payment_intent || null,
          payStatus: "idle",
          lastError: "",
          resultScene: "pending"
        });
        utils_telemetry.trackEvent("payment_launch", {
          pageRoute: utils_appRoutes.USER_APP_ROUTES.orderRenewal,
          orderNo: orderNo.value,
          paymentChannel: selectedChannel.value,
          durationMinutes: selectedMinutes.value
        });
        await utils_navigation.showModal({
          title: "续时已提交",
          content: "续时支付单已创建。支付完成后，请返回订单详情查看最新使用时间。",
          showCancel: false,
          confirmText: "查看订单"
        });
        utils_navigation.redirectTo(`${utils_appRoutes.USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo.value)}`);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "续时提交失败");
      } finally {
        submitting.value = false;
      }
    }
    function backToDetail() {
      if (!orderNo.value) {
        utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.order);
        return;
      }
      utils_navigation.navigateTo(`${utils_appRoutes.USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo.value)}`);
    }
    common_vendor.onLoad((query) => {
      orderNo.value = utils_query.readQueryValue(query, "order_no") || "";
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.orderRenewal,
        orderNo: orderNo.value
      });
      void loadDetail();
    });
    return (_ctx, _cache) => {
      var _a, _b, _c;
      return {
        a: common_vendor.t(((_a = detail.value) == null ? void 0 : _a.roomName) || "房间待确认"),
        b: common_vendor.t(((_b = detail.value) == null ? void 0 : _b.storeName) || "门店待确认"),
        c: common_vendor.t(((_c = detail.value) == null ? void 0 : _c.bookingTimeText) || "时间待确认"),
        d: common_vendor.f(durationOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.minutes,
            c: selectedMinutes.value === item.minutes ? 1 : "",
            d: common_vendor.o(($event) => selectedMinutes.value = item.minutes, item.minutes)
          };
        }),
        e: selectedChannel.value === "wechat" ? 1 : "",
        f: common_vendor.o(($event) => selectedChannel.value = "wechat", "d3"),
        g: selectedChannel.value === "balance" ? 1 : "",
        h: common_vendor.o(($event) => selectedChannel.value = "balance", "02"),
        i: common_vendor.t(estimatedAmountText.value),
        j: common_vendor.t(selectedDurationText.value),
        k: common_vendor.o(backToDetail, "b9"),
        l: common_vendor.t(submitting.value ? "提交中" : "确认续时"),
        m: loading.value || submitting.value,
        n: common_vendor.o(submitRenewal, "5c"),
        o: common_vendor.p({
          title: "订单续时",
          showBack: true
        })
      };
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-d256289a"]]);
wx.createPage(MiniProgramPage);
