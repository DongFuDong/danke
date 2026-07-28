"use strict";
const common_vendor = require("../../common/vendor.js");
const api_orderApi = require("../../api/orderApi.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
require("../../stores/index.js");
const hooks_usePageState = require("../../hooks/usePageState.js");
if (!Math) {
  (PageListStatus + PageSectionCard + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const PageListStatus = () => "../../components/PageListStatus.js";
const PageSectionCard = () => "../../components/PageSectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "share-visitors",
  setup(__props) {
    const pageState = hooks_usePageState.usePageState();
    const items = common_vendor.ref([]);
    async function loadVisitors() {
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const response = await api_orderApi.orderApi.list({
          page: 1,
          page_size: 8
        });
        items.value = response.items.map((item) => ({
          orderNo: item.order_no,
          title: String(item.room_name || item.store_name || "订单"),
          shareCount: Array.isArray(item.available_actions) ? item.available_actions.length : 0,
          createdAt: String(item.created_at || "")
        }));
        pageState.setEmpty(items.value.length === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "分享访客加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    function openOrder(orderNo) {
      utils_navigation.navigateTo(`${utils_appRoutes.USER_APP_ROUTES.orderDetail}?order_no=${encodeURIComponent(orderNo)}`);
    }
    function openShareAction(item) {
      utils_navigation.showToast(`订单 ${item.orderNo} 的访客分享入口请在订单详情内查看`);
    }
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.mediaShareVisitors
      });
      void loadVisitors();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.o(loadVisitors, "f6"),
        b: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: !common_vendor.unref(pageState).loading.value && common_vendor.unref(pageState).empty.value,
          ["empty-title"]: "暂无可展示订单",
          ["empty-description"]: "当前账号还没有可用于访客分享展示的订单。"
        }),
        c: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value ? {
        d: common_vendor.f(items.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.shareCount),
            b: common_vendor.t(item.createdAt || "时间待确认"),
            c: common_vendor.o(($event) => openShareAction(item), item.orderNo),
            d: item.orderNo,
            e: common_vendor.o(($event) => openOrder(item.orderNo), item.orderNo),
            f: "5bb5049e-2-" + i0 + ",5bb5049e-0",
            g: common_vendor.p({
              title: item.title,
              description: `订单号 ${item.orderNo}`,
              compact: true
            })
          };
        })
      } : {}, {
        e: common_vendor.p({
          title: "分享访客",
          subtitle: "按订单查看可进入的访客分享入口和关联记录。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-5bb5049e"]]);
wx.createPage(MiniProgramPage);
