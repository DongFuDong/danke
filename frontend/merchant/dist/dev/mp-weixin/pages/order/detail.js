"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_h5Query = require("../../utils/h5Query.js");
const stores_merchantSession = require("../../stores/merchantSession.js");
const stores_merchantOrderState = require("../../stores/merchantOrderState.js");
const stores_boardState = require("../../stores/boardState.js");
if (!Math) {
  (PermissionEmptyState + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "detail",
  setup(__props) {
    const sessionStore = stores_merchantSession.useMerchantSessionStore();
    const orderStore = stores_merchantOrderState.useMerchantOrderStateStore();
    const boardStore = stores_boardState.useBoardStateStore();
    const { refreshAfterOrderAction } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const orderNo = common_vendor.ref("");
    const renewMinutes = common_vendor.ref("60");
    const targetRoomId = common_vendor.ref("");
    const detail = common_vendor.computed(() => orderStore.selectedOrderDetail);
    const rawDetail = common_vendor.computed(() => orderStore.selectedOrderRaw);
    const availableActions = common_vendor.computed(() => {
      var _a;
      return ((_a = detail.value) == null ? void 0 : _a.actions) || [];
    });
    const cancelResourceNo = common_vendor.computed(() => {
      var _a;
      const raw = rawDetail.value;
      const basicInfo = (_a = rawDetail.value) == null ? void 0 : _a.basic_info;
      return String(
        (basicInfo == null ? void 0 : basicInfo.prebook_id) || (raw == null ? void 0 : raw.prebook_id) || (basicInfo == null ? void 0 : basicInfo.reservation_no) || (raw == null ? void 0 : raw.reservation_no) || ""
      );
    });
    async function loadDetail() {
      if (!orderNo.value) {
        return;
      }
      if (!orderStore.storeId && sessionStore.currentStore) {
        orderStore.setStoreId(String(sessionStore.currentStore.storeId || sessionStore.currentStore.store_id || sessionStore.currentStore.id || ""));
      }
      await orderStore.loadOrderDetail(orderNo.value);
    }
    async function handleRenew() {
      const duration = Number(renewMinutes.value);
      if (!Number.isFinite(duration) || duration <= 0) {
        utils_navigation.showToast("请输入有效续时时长");
        return;
      }
      await orderStore.renewOrder(orderNo.value, duration);
      await refreshAfterOrderAction(orderNo.value, boardStore.selectedRoomId);
      utils_navigation.showToast("续时成功");
    }
    async function handleChangeRoom() {
      if (!targetRoomId.value.trim()) {
        utils_navigation.showToast("请输入目标房间编号");
        return;
      }
      await orderStore.changeRoom(orderNo.value, targetRoomId.value.trim());
      await refreshAfterOrderAction(orderNo.value, boardStore.selectedRoomId);
      utils_navigation.showToast("换房成功");
    }
    async function handleFinish() {
      const confirmed = await utils_navigation.showConfirm("结束订单", "确定要结束当前订单吗？");
      if (!confirmed) {
        return;
      }
      await orderStore.finishOrder(orderNo.value);
      await refreshAfterOrderAction(orderNo.value, boardStore.selectedRoomId);
      utils_navigation.showToast("订单已结束");
    }
    async function handleCancelReservation() {
      if (!cancelResourceNo.value) {
        utils_navigation.showToast("当前订单没有可取消的预约资源");
        return;
      }
      const confirmed = await utils_navigation.showConfirm("取消预约", "确定要取消当前预约/预订吗？");
      if (!confirmed) {
        return;
      }
      await orderStore.cancelReservation(cancelResourceNo.value);
      await refreshAfterOrderAction(orderNo.value, boardStore.selectedRoomId);
      utils_navigation.showToast("预约已取消");
    }
    function actionEnabled(key) {
      return availableActions.value.some((item) => item.key === key && item.enabled);
    }
    common_vendor.onLoad((query) => {
      orderNo.value = typeof query.order_no === "string" ? query.order_no : "";
    });
    common_vendor.onMounted(() => {
      if (!orderNo.value) {
        orderNo.value = utils_h5Query.readH5QueryValue("order_no");
      }
      if (orderNo.value) {
        void loadDetail().catch((error) => {
          utils_navigation.showToast(error instanceof Error ? error.message : "璁㈠崟璇︽儏鍔犺浇澶辫触");
        });
      }
    });
    common_vendor.onShow(() => {
      void loadDetail().catch((error) => {
        utils_navigation.showToast(error instanceof Error ? error.message : "订单详情加载失败");
      });
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.order")
      }, !common_vendor.unref(hasPagePermission)("page.order") ? {
        b: common_vendor.p({
          title: "无法访问订单详情",
          description: "当前账号没有查看订单详情的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.unref(orderStore).detailLoading
      }, common_vendor.unref(orderStore).detailLoading ? {} : common_vendor.unref(orderStore).detailError ? {
        e: common_vendor.t(common_vendor.unref(orderStore).detailError)
      } : !detail.value ? {} : {
        g: common_vendor.t(detail.value.orderNo),
        h: common_vendor.t(detail.value.statusText),
        i: common_vendor.n(`status-tag--${detail.value.statusTone}`),
        j: common_vendor.f(detail.value.basicInfo, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label
          };
        }),
        k: common_vendor.t(detail.value.paymentStatusText),
        l: common_vendor.t(detail.value.refundStatusText),
        m: common_vendor.t(detail.value.refundSummaryText)
      }, {
        d: common_vendor.unref(orderStore).detailError,
        f: !detail.value,
        n: detail.value
      }, detail.value ? {
        o: common_vendor.f(detail.value.amountCards, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.key
          };
        })
      } : {}, {
        p: detail.value
      }, detail.value ? {
        q: renewMinutes.value,
        r: common_vendor.o(($event) => renewMinutes.value = $event.detail.value, "b4"),
        s: !actionEnabled("renew"),
        t: common_vendor.o(handleRenew, "d0"),
        v: common_vendor.o(handleRenew, "bc"),
        w: targetRoomId.value,
        x: common_vendor.o(($event) => targetRoomId.value = $event.detail.value, "64"),
        y: !actionEnabled("change-room"),
        z: common_vendor.o(handleChangeRoom, "69"),
        A: common_vendor.o(handleChangeRoom, "04"),
        B: !actionEnabled("finish"),
        C: common_vendor.o(handleFinish, "95"),
        D: common_vendor.o(handleFinish, "d7"),
        E: !actionEnabled("cancel-reservation"),
        F: common_vendor.o(handleCancelReservation, "cd"),
        G: common_vendor.o(handleCancelReservation, "b4"),
        H: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateBack)(), "a6"),
        I: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateBack)(), "ef")
      } : {}, {
        J: detail.value
      }, detail.value ? common_vendor.e({
        K: detail.value.timeline.length === 0
      }, detail.value.timeline.length === 0 ? {} : {}, {
        L: common_vendor.f(detail.value.timeline, (item, k0, i0) => {
          return common_vendor.e({
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.statusText),
            c: common_vendor.t(item.occurredAt || "暂无时间"),
            d: item.note
          }, item.note ? {
            e: common_vendor.t(item.note)
          } : {}, {
            f: item.key
          });
        })
      }) : {}, {
        M: detail.value
      }, detail.value ? common_vendor.e({
        N: detail.value.renewals.length === 0
      }, detail.value.renewals.length === 0 ? {} : {}, {
        O: common_vendor.f(detail.value.renewals, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.timeRange),
            c: common_vendor.t(item.amountText),
            d: common_vendor.t(item.statusText),
            e: item.key
          };
        })
      }) : {}, {
        P: detail.value
      }, detail.value ? common_vendor.e({
        Q: detail.value.refunds.length === 0
      }, detail.value.refunds.length === 0 ? {} : {}, {
        R: common_vendor.f(detail.value.refunds, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.amountText),
            b: common_vendor.t(item.statusText),
            c: common_vendor.t(item.requestedAt),
            d: common_vendor.t(item.reason),
            e: item.key
          };
        })
      }) : {}), {
        S: common_vendor.p({
          title: "订单详情",
          subtitle: "查看支付状态、退款记录和订单处理动作"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-5511cfa9"]]);
wx.createPage(MiniProgramPage);
