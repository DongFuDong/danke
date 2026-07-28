"use strict";
const common_vendor = require("../../common/vendor.js");
const api_contentApi = require("../../api/contentApi.js");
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
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "activity",
  setup(__props) {
    const pageState = hooks_usePageState.usePageState();
    const items = common_vendor.ref([]);
    async function loadActivities() {
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const response = await api_contentApi.contentApi.list({
          content_type: "activity_topic",
          placement_code: "activity_topic",
          page: 1,
          page_size: 50
        });
        items.value = response.items;
        pageState.setEmpty(items.value.length === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "活动内容加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    function handleActivityAction(item) {
      if (item.link_url) {
        utils_navigation.openFallbackUrl(item.link_url);
        return;
      }
      if ((item.link_label || "").includes("充值")) {
        utils_navigation.navigateTo(utils_appRoutes.USER_APP_ROUTES.meRecharge);
        return;
      }
      utils_navigation.showToast("当前活动暂未配置跳转入口");
    }
    common_vendor.onPullDownRefresh(async () => {
      await loadActivities();
      common_vendor.index.stopPullDownRefresh();
    });
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.contentActivity
      });
      void loadActivities();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.o(loadActivities, "33"),
        b: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: !common_vendor.unref(pageState).loading.value && common_vendor.unref(pageState).empty.value,
          ["empty-title"]: "暂无活动内容",
          ["empty-description"]: "当前还没有可展示的活动专题。"
        }),
        c: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value ? {
        d: common_vendor.f(items.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.summary || item.body || "暂无活动说明"),
            b: common_vendor.t(item.link_label || "查看活动"),
            c: common_vendor.o(($event) => handleActivityAction(item), item.id),
            d: item.id,
            e: "ec5c8c6c-2-" + i0 + ",ec5c8c6c-0",
            f: common_vendor.p({
              title: item.title,
              description: common_vendor.unref(types_userViews.formatDateTime)(item.publish_at || item.created_at || null),
              compact: true
            })
          };
        })
      } : {}, {
        e: common_vendor.p({
          title: "活动中心",
          subtitle: "查看当前可参与的活动专题和门店福利。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-ec5c8c6c"]]);
wx.createPage(MiniProgramPage);
