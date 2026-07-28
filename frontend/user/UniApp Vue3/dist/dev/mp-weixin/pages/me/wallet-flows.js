"use strict";
const common_vendor = require("../../common/vendor.js");
const api_walletApi = require("../../api/walletApi.js");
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
  __name: "wallet-flows",
  setup(__props) {
    const pageState = hooks_usePageState.usePageState();
    const items = common_vendor.ref([]);
    const page = common_vendor.ref(1);
    const hasMore = common_vendor.ref(false);
    async function loadFlows(reset = false) {
      if (reset) {
        page.value = 1;
      }
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const response = await api_walletApi.walletApi.listWalletTransactions({
          page: page.value,
          page_size: pageSize
        });
        const nextItems = response.items.map(types_userViews.toBalanceFlowItem);
        items.value = reset ? nextItems : [...items.value, ...nextItems];
        hasMore.value = Number(response.meta.total_pages || 0) > page.value;
        pageState.setEmpty(items.value.length === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "余额流水加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    function loadMore() {
      if (!hasMore.value || pageState.loading.value) {
        return;
      }
      page.value += 1;
      void loadFlows();
    }
    common_vendor.onPullDownRefresh(async () => {
      await loadFlows(true);
      common_vendor.index.stopPullDownRefresh();
    });
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.meWalletFlows
      });
      void loadFlows(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.o(($event) => loadFlows(true), "9a"),
        b: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: !common_vendor.unref(pageState).loading.value && common_vendor.unref(pageState).empty.value,
          ["empty-title"]: "暂无余额记录",
          ["empty-description"]: "当前账号还没有余额流水。"
        }),
        c: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value ? common_vendor.e({
        d: common_vendor.f(items.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.directionText),
            b: common_vendor.t(item.amountText),
            c: item.id,
            d: "17d388ee-2-" + i0 + ",17d388ee-0",
            e: common_vendor.p({
              title: item.title,
              description: `${item.subtitle} · ${item.createdAtText}`,
              compact: true
            })
          };
        }),
        e: hasMore.value
      }, hasMore.value ? {
        f: common_vendor.o(loadMore, "9c")
      } : {}) : {}, {
        g: common_vendor.p({
          title: "余额明细",
          subtitle: "这里统一展示账户余额流水，支持分页、下拉刷新和错误重试。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-17d388ee"]]);
wx.createPage(MiniProgramPage);
