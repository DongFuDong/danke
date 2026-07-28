"use strict";
const common_vendor = require("../../common/vendor.js");
const api_messageApi = require("../../api/messageApi.js");
const api_contentApi = require("../../api/contentApi.js");
const constants_userContent = require("../../constants/userContent.js");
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
  __name: "index",
  setup(__props) {
    const pageState = hooks_usePageState.usePageState();
    const unreadCount = common_vendor.ref(0);
    const summary = common_vendor.ref({
      total: 0,
      announcement_count: 0,
      faq_count: 0,
      activity_count: 0
    });
    async function loadOverview() {
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const [overview, unread] = await Promise.all([
          api_contentApi.contentApi.overview(),
          api_messageApi.messageApi.unreadSummary().catch(() => null)
        ]);
        summary.value = overview.summary;
        unreadCount.value = (unread == null ? void 0 : unread.unreadCount) || 0;
        pageState.setEmpty(summary.value.total === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "内容中心加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.content
      });
      void loadOverview();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.o(loadOverview, "a3"),
        b: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: false
        }),
        c: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value ? {
        d: common_vendor.t(summary.value.total),
        e: common_vendor.t(summary.value.announcement_count),
        f: common_vendor.t(summary.value.faq_count),
        g: common_vendor.t(summary.value.activity_count),
        h: common_vendor.p({
          title: "内容概览",
          description: "这里展示当前可查看的公告、常见问题、活动和消息入口。"
        }),
        i: common_vendor.f(common_vendor.unref(constants_userContent.CONTENT_SHORTCUTS), (item, k0, i0) => {
          return common_vendor.e({
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.description),
            c: item.key === "messages" && unreadCount.value > 0
          }, item.key === "messages" && unreadCount.value > 0 ? {
            d: common_vendor.t(unreadCount.value)
          } : {}, {
            e: item.key,
            f: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(item.route), item.key)
          });
        }),
        j: common_vendor.p({
          title: "内容入口",
          description: common_vendor.unref(pageState).empty.value ? "当前暂时没有可展示内容，但页面入口已经准备好。" : "点击进入对应分组查看详情。"
        })
      } : {}, {
        k: common_vendor.p({
          title: "内容中心",
          subtitle: "文章公告、活动资讯、常见问题和消息提醒都在这里统一查看。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-148c4b58"]]);
wx.createPage(MiniProgramPage);
