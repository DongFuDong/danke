"use strict";
const common_vendor = require("../../common/vendor.js");
const api_benefitApi = require("../../api/benefitApi.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_telemetry = require("../../utils/telemetry.js");
require("../../stores/index.js");
const hooks_usePageState = require("../../hooks/usePageState.js");
const types_userViews = require("../../types/userViews.js");
if (!Math) {
  (PageListStatus + PageSectionCard + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const PageListStatus = () => "../../components/PageListStatus.js";
const PageSectionCard = () => "../../components/PageSectionCard.js";
const pageSize = 20;
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "benefit-orders",
  setup(__props) {
    const pageState = hooks_usePageState.usePageState();
    const items = common_vendor.ref([]);
    const page = common_vendor.ref(1);
    const hasMore = common_vendor.ref(false);
    async function loadOrders(reset = false) {
      if (reset) {
        page.value = 1;
      }
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const response = await api_benefitApi.benefitApi.listBenefitOrders({
          page: page.value,
          page_size: pageSize
        });
        items.value = reset ? response.items : [...items.value, ...response.items];
        hasMore.value = Number(response.meta.total_pages || 0) > page.value;
        pageState.setEmpty(items.value.length === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "权益记录加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    function loadMore() {
      if (!hasMore.value || pageState.loading.value) {
        return;
      }
      page.value += 1;
      void loadOrders();
    }
    common_vendor.onPullDownRefresh(async () => {
      await loadOrders(true);
      common_vendor.index.stopPullDownRefresh();
    });
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.meBenefitOrders
      });
      void loadOrders(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.o(($event) => loadOrders(true), "17"),
        b: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: !common_vendor.unref(pageState).loading.value && common_vendor.unref(pageState).empty.value,
          ["empty-title"]: "暂无权益记录",
          ["empty-description"]: "当前账号还没有可展示的权益订单。"
        }),
        c: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value ? common_vendor.e({
        d: common_vendor.f(items.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.benefitType),
            b: common_vendor.t(common_vendor.unref(types_userViews.formatAmount)(item.amount || 0)),
            c: String(item.id || item.benefitOrderNo),
            d: "c945d7d0-2-" + i0 + ",c945d7d0-0",
            e: common_vendor.p({
              title: item.title,
              description: `${common_vendor.unref(types_userViews.formatDateTime)(item.createdAt)} · ${item.status}`,
              compact: true
            })
          };
        }),
        e: hasMore.value
      }, hasMore.value ? {
        f: common_vendor.o(loadMore, "e8")
      } : {}) : {}, {
        g: common_vendor.p({
          title: "权益明细",
          subtitle: "统一承接会员卡、储值卡和优惠券的使用/购买记录。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-c945d7d0"]]);
wx.createPage(MiniProgramPage);
