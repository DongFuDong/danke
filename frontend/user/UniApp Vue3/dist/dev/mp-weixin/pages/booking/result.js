"use strict";
const common_vendor = require("../../common/vendor.js");
const api_bookingApi = require("../../api/bookingApi.js");
require("../../stores/index.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_bookingFlow = require("../../utils/bookingFlow.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_query = require("../../utils/query.js");
const utils_telemetry = require("../../utils/telemetry.js");
const stores_paymentDraft = require("../../stores/paymentDraft.js");
if (!Math) {
  (PageErrorState + OrderStatusBlock + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const OrderStatusBlock = () => "../../components/OrderStatusBlock.js";
const PageErrorState = () => "../../components/PageErrorState.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "result",
  setup(__props) {
    const paymentDraftStore = stores_paymentDraft.usePaymentDraftStore();
    const status = common_vendor.ref("pending");
    const reservationNo = common_vendor.ref("");
    const errorMessage = common_vendor.ref("");
    const statusText = common_vendor.computed(() => {
      if (status.value === "success") return "支付成功";
      if (status.value === "cancelled") return "已取消支付";
      if (status.value === "failed") return "支付失败";
      return "支付处理中";
    });
    async function resolveDetail() {
      if (!reservationNo.value) {
        return;
      }
      try {
        const detail = await api_bookingApi.bookingApi.getBookingDetail(reservationNo.value);
        const orderNo = utils_bookingFlow.resolveOrderNoFromBookingAction({
          detail,
          reservation: detail.reservation,
          payment_intent: null
        });
        if (orderNo) {
          paymentDraftStore.setDraft({
            orderNo,
            payStatus: "success",
            resultScene: "success"
          });
          utils_telemetry.trackEvent("payment_success", {
            pageRoute: utils_appRoutes.USER_APP_ROUTES.bookingResult,
            reservationNo: reservationNo.value,
            orderNo
          });
          utils_navigation.redirectTo(`${utils_appRoutes.USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo)}`);
          return;
        }
        if (detail.reservation.status === "PENDING_PAYMENT") {
          status.value = "cancelled";
          paymentDraftStore.setDraft({
            payStatus: "cancelled",
            resultScene: "cancelled"
          });
        }
      } catch (error) {
        errorMessage.value = error instanceof Error ? error.message : "结果查询失败";
      }
    }
    function retryPay() {
      if (paymentDraftStore.orderNo) {
        utils_navigation.redirectTo(`${utils_appRoutes.USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(paymentDraftStore.orderNo)}`);
        return;
      }
      if (reservationNo.value) {
        utils_navigation.redirectTo(`${utils_appRoutes.USER_APP_ROUTES.bookingConfirm}?reservation_no=${encodeURIComponent(reservationNo.value)}`);
      }
    }
    function goOrderList() {
      utils_navigation.switchTab(utils_appRoutes.USER_APP_ROUTES.order);
    }
    common_vendor.onLoad((query) => {
      status.value = utils_query.readQueryValue(query, "status") || paymentDraftStore.resultScene || "pending";
      reservationNo.value = utils_query.readQueryValue(query, "reservation_no") || paymentDraftStore.reservationNo;
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.bookingResult,
        reservationNo: reservationNo.value,
        orderNo: paymentDraftStore.orderNo,
        status: status.value
      });
      void resolveDetail();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: errorMessage.value
      }, errorMessage.value ? {
        b: common_vendor.p({
          description: errorMessage.value
        })
      } : {
        c: common_vendor.p({
          title: "当前状态",
          ["status-text"]: statusText.value,
          detail: reservationNo.value ? `预约号：${reservationNo.value}` : "等待订单结果回写"
        })
      }, {
        d: common_vendor.o(goOrderList, "a5"),
        e: common_vendor.o(retryPay, "3f"),
        f: common_vendor.p({
          title: "支付结果",
          subtitle: "支付成功后会优先跳转订单详情；未回写订单时会停留在当前结果页。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-32f86e4e"]]);
wx.createPage(MiniProgramPage);
