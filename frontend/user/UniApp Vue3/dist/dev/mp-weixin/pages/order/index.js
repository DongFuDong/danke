"use strict";
const common_vendor = require("../../common/vendor.js");
const api_orderApi = require("../../api/orderApi.js");
require("../../stores/index.js");
const types_userViews = require("../../types/userViews.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
const stores_orderQuery = require("../../stores/orderQuery.js");
const stores_storeContext = require("../../stores/storeContext.js");
if (!Math) {
  AppPageShell();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const orderQueryStore = stores_orderQuery.useOrderQueryStore();
    const storeContextStore = stores_storeContext.useStoreContextStore();
    const orders = common_vendor.ref([]);
    const hasLoaded = common_vendor.ref(false);
    const tabs = [
      { label: "全部订单", value: "" },
      { label: "待到店", value: "WAIT_USE" },
      { label: "进行中", value: "IN_USE" },
      { label: "已完成", value: "COMPLETED" },
      { label: "已取消", value: "CANCELLED" }
    ];
    const activeStatus = common_vendor.computed(() => orderQueryStore.status);
    const storeTitle = common_vendor.computed(() => storeContextStore.currentStoreName || "全部门店订单");
    const visibleOrders = common_vendor.computed(() => {
      if (!activeStatus.value) {
        return orders.value;
      }
      return orders.value.filter((item) => item.status === activeStatus.value);
    });
    async function loadOrders() {
      try {
        const response = await api_orderApi.orderApi.list({
          status: orderQueryStore.status || void 0,
          page: 1,
          page_size: 20
        });
        orders.value = response.items.map(types_userViews.toOrderSummaryView);
      } catch {
        orders.value = [];
      } finally {
        hasLoaded.value = true;
      }
    }
    function switchStatus(status) {
      orderQueryStore.setQuery({
        status,
        page: 1
      });
    }
    function openOrder(orderNo) {
      utils_navigation.navigateTo(`${utils_appRoutes.USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo)}`);
    }
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.order,
        orderStatus: orderQueryStore.status
      });
      void loadOrders();
    });
    common_vendor.onShow(() => {
      if (hasLoaded.value) {
        void loadOrders();
      }
    });
    return (_ctx, _cache) => {
      var _a;
      return common_vendor.e({
        a: common_vendor.t(storeTitle.value),
        b: common_vendor.t(activeStatus.value ? (_a = tabs.find((item) => item.value === activeStatus.value)) == null ? void 0 : _a.label : "全部状态"),
        c: common_vendor.f(tabs, (tab, k0, i0) => {
          return {
            a: common_vendor.t(tab.label),
            b: tab.value || "all",
            c: activeStatus.value === tab.value ? 1 : "",
            d: common_vendor.o(($event) => switchStatus(tab.value), tab.value || "all")
          };
        }),
        d: !visibleOrders.value.length
      }, !visibleOrders.value.length ? {
        e: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(common_vendor.unref(utils_appRoutes.USER_APP_ROUTES).store), "40")
      } : {
        f: common_vendor.f(visibleOrders.value, (order, k0, i0) => {
          return {
            a: common_vendor.t(order.title),
            b: common_vendor.t(order.statusText),
            c: common_vendor.t(order.subtitle),
            d: common_vendor.t(order.timeText),
            e: common_vendor.t(order.amountText),
            f: order.orderNo,
            g: common_vendor.o(($event) => openOrder(order.orderNo), order.orderNo)
          };
        })
      }, {
        g: common_vendor.p({
          title: "我的订单",
          showBack: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-a4b7abaf"]]);
wx.createPage(MiniProgramPage);
