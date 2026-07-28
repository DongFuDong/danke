"use strict";
const common_vendor = require("../../common/vendor.js");
const api_pointsApi = require("../../api/pointsApi.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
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
  __name: "points-flows",
  setup(__props) {
    const pageState = hooks_usePageState.usePageState();
    const accountPoints = common_vendor.ref(0);
    const items = common_vendor.ref([]);
    const page = common_vendor.ref(1);
    const hasMore = common_vendor.ref(false);
    const emptyDescription = common_vendor.computed(() => {
      if (accountPoints.value > 0) {
        return "当前积分账户已有积分，积分明细会在后续积分变动后展示在这里。";
      }
      return "当前账号还没有积分明细记录。";
    });
    async function loadPoints(reset = false) {
      if (reset) {
        page.value = 1;
      }
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const [account, response] = await Promise.all([
          api_pointsApi.pointsApi.getPointsAccount().catch(() => null),
          api_pointsApi.pointsApi.listPointsTransactions({
            page: page.value,
            page_size: pageSize
          })
        ]);
        accountPoints.value = (account == null ? void 0 : account.points) || 0;
        const nextItems = response.items.map(types_userViews.toPointsFlowItem);
        items.value = reset ? nextItems : [...items.value, ...nextItems];
        hasMore.value = Number(response.meta.total_pages || 0) > page.value;
        pageState.setEmpty(items.value.length === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "积分记录加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    async function signInNow() {
      try {
        await api_pointsApi.pointsApi.signIn();
        utils_navigation.showToast("今日签到状态已同步");
        await loadPoints(true);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "签到失败");
      }
    }
    function openRecharge() {
      utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.meRecharge);
    }
    function loadMore() {
      if (!hasMore.value || pageState.loading.value) {
        return;
      }
      page.value += 1;
      void loadPoints();
    }
    common_vendor.onPullDownRefresh(async () => {
      await loadPoints(true);
      common_vendor.index.stopPullDownRefresh();
    });
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.mePointsFlows
      });
      void loadPoints(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.t(accountPoints.value),
        b: common_vendor.o(signInNow, "f9"),
        c: common_vendor.o(openRecharge, "c3"),
        d: common_vendor.o(($event) => loadPoints(true), "08"),
        e: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: !common_vendor.unref(pageState).loading.value && common_vendor.unref(pageState).empty.value,
          ["empty-title"]: "暂无积分流水",
          ["empty-description"]: emptyDescription.value
        }),
        f: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value ? common_vendor.e({
        g: common_vendor.f(items.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.directionText),
            b: common_vendor.t(item.pointsText),
            c: item.id,
            d: "41424868-2-" + i0 + ",41424868-0",
            e: common_vendor.p({
              title: item.title,
              description: `${item.subtitle} · ${item.createdAtText}`,
              compact: true
            })
          };
        }),
        h: hasMore.value
      }, hasMore.value ? {
        i: common_vendor.o(loadMore, "ac")
      } : {}) : {}, {
        j: common_vendor.p({
          title: "积分中心",
          showBack: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-41424868"]]);
wx.createPage(MiniProgramPage);
