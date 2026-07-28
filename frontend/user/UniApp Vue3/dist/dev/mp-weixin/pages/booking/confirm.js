"use strict";
const common_vendor = require("../../common/vendor.js");
const api_benefitApi = require("../../api/benefitApi.js");
const api_bookingApi = require("../../api/bookingApi.js");
require("../../stores/index.js");
const types_userViews = require("../../types/userViews.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_bookingFlow = require("../../utils/bookingFlow.js");
const utils_couponNavigation = require("../../utils/couponNavigation.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_query = require("../../utils/query.js");
const utils_telemetry = require("../../utils/telemetry.js");
const hooks_usePageState = require("../../hooks/usePageState.js");
const hooks_useRequestStatus = require("../../hooks/useRequestStatus.js");
const stores_bookingDraft = require("../../stores/bookingDraft.js");
const stores_memberAsset = require("../../stores/memberAsset.js");
const stores_paymentDraft = require("../../stores/paymentDraft.js");
if (!Math) {
  (PageErrorState + PageEmptyState + PageSectionCard + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const PageEmptyState = () => "../../components/PageEmptyState.js";
const PageErrorState = () => "../../components/PageErrorState.js";
const PageSectionCard = () => "../../components/PageSectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "confirm",
  setup(__props) {
    const bookingDraftStore = stores_bookingDraft.useBookingDraftStore();
    const memberAssetStore = stores_memberAsset.useMemberAssetStore();
    const paymentDraftStore = stores_paymentDraft.usePaymentDraftStore();
    const pageState = hooks_usePageState.usePageState();
    const requestStatus = hooks_useRequestStatus.useRequestStatus();
    const availableCoupons = common_vendor.ref([]);
    const selectedChannel = common_vendor.ref("wechat");
    const showNotice = common_vendor.ref(false);
    const draft = common_vendor.computed(() => bookingDraftStore.draft);
    const selectedCouponTitle = common_vendor.computed(() => {
      var _a;
      if (!((_a = draft.value) == null ? void 0 : _a.selectedCouponIds.length)) {
        return "选择优惠券";
      }
      const current = availableCoupons.value.find((item) => {
        var _a2;
        const id = String(item.id || item.member_card_id || "");
        return (_a2 = draft.value) == null ? void 0 : _a2.selectedCouponIds.includes(id);
      });
      return current ? types_userViews.toCouponCard(current).title : `已选 ${draft.value.selectedCouponIds.length} 张`;
    });
    const totalAmountText = common_vendor.computed(() => {
      if (bookingDraftStore.lastPreview) {
        return types_userViews.formatAmount(bookingDraftStore.lastPreview.payableAmount);
      }
      return "¥0.00";
    });
    const discountAmountText = common_vendor.computed(() => {
      if (!bookingDraftStore.lastPreview) {
        return "¥0.00";
      }
      const discount = Math.max(0, bookingDraftStore.lastPreview.totalAmount - bookingDraftStore.lastPreview.payableAmount);
      return types_userViews.formatAmount(discount);
    });
    const payableAmount = common_vendor.computed(() => {
      var _a;
      return ((_a = bookingDraftStore.lastPreview) == null ? void 0 : _a.payableAmount) ?? 0;
    });
    const balancePayEnabled = common_vendor.computed(() => memberAssetStore.walletBalance >= payableAmount.value && payableAmount.value > 0);
    common_vendor.computed(() => availableCoupons.value.length > 0);
    function parseLocalDateTime(value) {
      const timestamp = new Date(value.replace(" ", "T")).getTime();
      return Number.isFinite(timestamp) ? timestamp : 0;
    }
    const draftDurationMinutes = common_vendor.computed(() => {
      if (!draft.value) {
        return 0;
      }
      const startTime = parseLocalDateTime(draft.value.startAt);
      const endTime = parseLocalDateTime(draft.value.endAt);
      if (!startTime || !endTime || endTime <= startTime) {
        return 0;
      }
      return Math.round((endTime - startTime) / 6e4);
    });
    function formatDurationText(durationMinutes) {
      const minutes = Math.max(0, Math.round(durationMinutes));
      const hours = Math.floor(minutes / 60);
      const restMinutes = minutes % 60;
      if (hours > 0 && restMinutes > 0) {
        return `共 ${hours} 小时 ${restMinutes} 分钟`;
      }
      if (hours > 0) {
        return `共 ${hours} 小时`;
      }
      return `共 ${Math.max(1, restMinutes)} 分钟`;
    }
    const durationText = common_vendor.computed(() => {
      return draftDurationMinutes.value > 0 ? formatDurationText(draftDurationMinutes.value) : "";
    });
    async function loadData() {
      if (!draft.value) {
        pageState.setError("缺少预约草稿，请重新选择时段");
        return;
      }
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const [preview, couponList] = await Promise.all([
          api_bookingApi.bookingApi.previewBookingPrice(draft.value.roomId, {
            start_at: draft.value.startAt,
            duration_minutes: draftDurationMinutes.value,
            package_plan_id: draft.value.packagePlanId || void 0
          }),
          api_benefitApi.benefitApi.listCoupons({
            store_id: draft.value.storeId,
            status: "ACTIVE"
          }).catch(() => ({ items: [] }))
        ]);
        bookingDraftStore.setLastPreview(types_userViews.toPriceTrialResult(preview));
        availableCoupons.value = couponList.items;
        pageState.setEmpty(false);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "确认页加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    function toggleCoupon(couponId) {
      if (!draft.value) {
        return;
      }
      const exists = draft.value.selectedCouponIds.includes(couponId);
      const nextSelectedCouponIds = exists ? draft.value.selectedCouponIds.filter((item) => item !== couponId) : [couponId];
      bookingDraftStore.patchDraft({
        selectedCouponIds: nextSelectedCouponIds
      });
      utils_telemetry.trackEvent("coupon_apply", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.bookingConfirm,
        storeId: draft.value.storeId,
        reservationNo: paymentDraftStore.reservationNo,
        orderNo: paymentDraftStore.orderNo,
        couponId,
        selected: !exists,
        selectedCouponCount: nextSelectedCouponIds.length
      });
    }
    async function submitBooking() {
      if (!draft.value) {
        utils_navigation.showToast("缺少预约信息");
        return;
      }
      await requestStatus.wrap(async () => {
        var _a, _b;
        try {
          utils_telemetry.trackEvent("booking_submit_click", {
            pageRoute: utils_appRoutes.USER_APP_ROUTES.bookingConfirm,
            storeId: draft.value.storeId,
            orderNo: paymentDraftStore.orderNo,
            roomId: draft.value.roomId,
            slotValue: draft.value.slotValue,
            selectedCouponCount: draft.value.selectedCouponIds.length,
            paymentChannel: selectedChannel.value
          });
          const createAction = await api_bookingApi.bookingApi.createBooking({
            store_id: draft.value.storeId,
            room_id: draft.value.roomId,
            start_at: draft.value.startAt,
            end_at: draft.value.endAt,
            package_plan_id: draft.value.packagePlanId || void 0,
            member_card_id: draft.value.memberCardId || void 0,
            card_id: draft.value.selectedCouponIds[0] || void 0,
            wallet_amount: draft.value.walletAmount || void 0
          });
          const reservationNo = ((_a = createAction.reservation) == null ? void 0 : _a.reservationNo) || ((_b = createAction.reservation) == null ? void 0 : _b.reservation_no);
          if (!reservationNo) {
            throw new Error("预约创建成功但未返回预约号");
          }
          utils_telemetry.trackEvent("payment_launch", {
            pageRoute: utils_appRoutes.USER_APP_ROUTES.bookingConfirm,
            storeId: draft.value.storeId,
            reservationNo,
            paymentChannel: selectedChannel.value
          });
          const paymentAction = await api_bookingApi.bookingApi.createBookingPayment(reservationNo, {
            channel: selectedChannel.value,
            member_card_id: draft.value.memberCardId || void 0,
            card_id: draft.value.selectedCouponIds[0] || void 0,
            wallet_amount: draft.value.walletAmount || void 0
          });
          const orderNo = utils_bookingFlow.resolveOrderNoFromBookingAction(paymentAction) || utils_bookingFlow.resolveOrderNoFromBookingAction(createAction);
          paymentDraftStore.setDraft({
            scene: "reservation",
            resourceType: "booking",
            resourceNo: reservationNo,
            reservationNo,
            orderNo,
            selectedChannel: selectedChannel.value,
            paymentIntent: paymentAction.payment_intent || null,
            payStatus: orderNo ? "success" : "idle",
            lastError: "",
            resultScene: orderNo ? "success" : "pending"
          });
          if (orderNo) {
            utils_telemetry.trackEvent("payment_success", {
              pageRoute: utils_appRoutes.USER_APP_ROUTES.bookingConfirm,
              storeId: draft.value.storeId,
              reservationNo,
              orderNo,
              paymentChannel: selectedChannel.value
            });
            bookingDraftStore.clear();
            utils_navigation.redirectTo(`${utils_appRoutes.USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo)}`);
            return;
          }
          utils_navigation.redirectTo(`${utils_appRoutes.USER_APP_ROUTES.bookingResult}?reservation_no=${encodeURIComponent(reservationNo)}&status=pending`);
        } catch (error) {
          paymentDraftStore.setDraft({
            payStatus: "failed",
            lastError: error instanceof Error ? error.message : "下单失败",
            resultScene: "failed"
          });
          const message = error instanceof Error ? error.message : "当前不允许预约";
          await utils_navigation.showModal({
            title: "提示",
            content: message,
            showCancel: false,
            confirmText: "确定"
          });
          throw error;
        }
      });
    }
    function goBackToBooking() {
      var _a, _b;
      utils_navigation.navigateTo(
        `${utils_appRoutes.USER_APP_ROUTES.booking}?store_id=${encodeURIComponent(((_a = draft.value) == null ? void 0 : _a.storeId) || "")}&room_id=${encodeURIComponent(
          ((_b = draft.value) == null ? void 0 : _b.roomId) || ""
        )}`
      );
    }
    function openRechargeCenter() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.meRecharge);
    }
    function openCouponCenter() {
      utils_couponNavigation.openCouponTab("coupon");
    }
    function openGrouponExchange() {
      utils_couponNavigation.openCouponTab("exchange");
    }
    function openNotice() {
      showNotice.value = true;
    }
    function closeNotice() {
      showNotice.value = false;
    }
    common_vendor.onLoad((query) => {
      var _a;
      const roomId = utils_query.readQueryValue(query, "room_id");
      if (roomId && draft.value && draft.value.roomId !== roomId) {
        pageState.setError("预约房间已变化，请重新选择时段");
        return;
      }
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.bookingConfirm,
        storeId: ((_a = draft.value) == null ? void 0 : _a.storeId) || utils_query.readQueryValue(query, "store_id"),
        orderNo: paymentDraftStore.orderNo,
        reservationNo: paymentDraftStore.reservationNo
      });
      void loadData();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.unref(pageState).error.value
      }, common_vendor.unref(pageState).error.value ? {
        b: common_vendor.p({
          description: common_vendor.unref(pageState).error.value
        })
      } : !draft.value ? {
        d: common_vendor.p({
          title: "预约草稿不存在",
          description: "请先回到预约页面重新选择时段。"
        })
      } : common_vendor.e({
        e: common_vendor.t(draft.value.startAt.slice(11, 16)),
        f: common_vendor.t(draft.value.endAt.slice(11, 16)),
        g: common_vendor.t(durationText.value),
        h: common_vendor.p({
          title: draft.value.storeName,
          description: draft.value.roomName
        }),
        i: common_vendor.o(openNotice, "95"),
        j: availableCoupons.value.length > 0
      }, availableCoupons.value.length > 0 ? {
        k: common_vendor.f(availableCoupons.value, (coupon, k0, i0) => {
          return {
            a: common_vendor.t(common_vendor.unref(types_userViews.toCouponCard)(coupon).title),
            b: common_vendor.t(common_vendor.unref(types_userViews.toCouponCard)(coupon).statusText),
            c: common_vendor.t(common_vendor.unref(types_userViews.toCouponCard)(coupon).storeName || "平台通用"),
            d: common_vendor.t(common_vendor.unref(types_userViews.toCouponCard)(coupon).freeTimeText),
            e: common_vendor.t(common_vendor.unref(types_userViews.toCouponCard)(coupon).expireText),
            f: String(coupon.id || coupon.member_card_id),
            g: draft.value.selectedCouponIds.includes(String(coupon.id || coupon.member_card_id)) ? 1 : "",
            h: common_vendor.o(($event) => toggleCoupon(String(coupon.id || coupon.member_card_id)), String(coupon.id || coupon.member_card_id))
          };
        })
      } : {
        l: common_vendor.o(openCouponCenter, "3e"),
        m: common_vendor.o(openGrouponExchange, "45")
      }, {
        n: common_vendor.p({
          title: "优惠礼券",
          description: selectedCouponTitle.value
        }),
        o: common_vendor.o(openGrouponExchange, "c1"),
        p: selectedChannel.value === "wechat" ? 1 : "",
        q: common_vendor.o(($event) => selectedChannel.value = "wechat", "d0"),
        r: selectedChannel.value === "balance" ? 1 : "",
        s: !balancePayEnabled.value ? 1 : "",
        t: common_vendor.o(($event) => balancePayEnabled.value ? selectedChannel.value = "balance" : openRechargeCenter(), "e8"),
        v: !balancePayEnabled.value
      }, !balancePayEnabled.value ? {
        w: common_vendor.o(openRechargeCenter, "aa")
      } : {}, {
        x: common_vendor.p({
          title: "支付方式",
          description: `当前余额 ${common_vendor.unref(memberAssetStore).summary.balanceText}`
        }),
        y: common_vendor.t(balancePayEnabled.value ? "储值卡充值" : "余额不足，去充值"),
        z: common_vendor.t(balancePayEnabled.value ? `充值后可使用余额支付，当前余额 ${common_vendor.unref(memberAssetStore).summary.balanceText}` : `当前余额 ${common_vendor.unref(memberAssetStore).summary.balanceText}，建议先充值再完成本次下单。`),
        A: common_vendor.o(openRechargeCenter, "d3"),
        B: common_vendor.t(totalAmountText.value),
        C: common_vendor.t(discountAmountText.value),
        D: common_vendor.t(durationText.value),
        E: common_vendor.o(goBackToBooking, "ca"),
        F: common_vendor.o(submitBooking, "cf"),
        G: showNotice.value
      }, showNotice.value ? {
        H: common_vendor.o(closeNotice, "19"),
        I: common_vendor.o(() => {
        }, "31"),
        J: common_vendor.o(closeNotice, "42")
      } : {}), {
        c: !draft.value,
        K: common_vendor.p({
          title: "确认下单",
          subtitle: "核对预约时段、优惠券和支付方式，然后提交订单。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-dfc402d3"]]);
wx.createPage(MiniProgramPage);
