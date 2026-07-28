"use strict";
const common_vendor = require("../../common/vendor.js");
const api_walletApi = require("../../api/walletApi.js");
require("../../stores/index.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
const hooks_usePageState = require("../../hooks/usePageState.js");
const types_userViews = require("../../types/userViews.js");
const stores_memberAsset = require("../../stores/memberAsset.js");
if (!Math) {
  (AmountInfoBar + PageListStatus + PageSectionCard + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const AmountInfoBar = () => "../../components/AmountInfoBar.js";
const PageListStatus = () => "../../components/PageListStatus.js";
const PageSectionCard = () => "../../components/PageSectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "recharge",
  setup(__props) {
    const memberAssetStore = stores_memberAsset.useMemberAssetStore();
    const pageState = hooks_usePageState.usePageState();
    const plans = common_vendor.ref([]);
    const selectedPlanId = common_vendor.ref("");
    const selectedPlan = common_vendor.computed(() => plans.value.find((item) => item.id === selectedPlanId.value) || null);
    async function loadPlans() {
      var _a;
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const response = await api_walletApi.walletApi.listRechargePlans({
          scene: "user-center"
        });
        plans.value = response.items.map(types_userViews.toRechargePlanCard);
        selectedPlanId.value = ((_a = plans.value[0]) == null ? void 0 : _a.id) || "";
        pageState.setEmpty(plans.value.length === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "充值方案加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    async function createRechargeOrder() {
      if (!selectedPlan.value) {
        utils_navigation.showToast("请先选择充值方案");
        return;
      }
      try {
        await api_walletApi.walletApi.createRechargeOrder({
          plan_id: selectedPlan.value.id
        });
        utils_navigation.showToast("充值订单已创建", "success");
        utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.meRechargeOrders);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "充值下单失败");
      }
    }
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.meRecharge
      });
      void loadPlans();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.p({
          title: "当前余额",
          value: common_vendor.unref(memberAssetStore).summary.balanceText,
          detail: "当前可用于消费抵扣的账户余额。"
        }),
        b: common_vendor.o(loadPlans, "8d"),
        c: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: !common_vendor.unref(pageState).loading.value && common_vendor.unref(pageState).empty.value,
          ["empty-title"]: "暂无充值方案",
          ["empty-description"]: "当前还没有启用中的储值方案，请稍后再试。"
        }),
        d: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value ? {
        e: common_vendor.f(plans.value, (plan, k0, i0) => {
          return {
            a: common_vendor.t(plan.amountText),
            b: common_vendor.t(selectedPlanId.value === plan.id ? "已选择" : "选择方案"),
            c: selectedPlanId.value === plan.id ? 1 : "",
            d: common_vendor.o(($event) => selectedPlanId.value = plan.id, plan.id),
            e: plan.id,
            f: "99131af0-3-" + i0 + ",99131af0-0",
            g: common_vendor.p({
              title: plan.title,
              description: plan.bonusText,
              compact: true
            })
          };
        }),
        f: common_vendor.o(createRechargeOrder, "14")
      } : {}, {
        g: common_vendor.p({
          title: "充值中心",
          subtitle: "选择储值方案并创建充值订单。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-99131af0"]]);
wx.createPage(MiniProgramPage);
