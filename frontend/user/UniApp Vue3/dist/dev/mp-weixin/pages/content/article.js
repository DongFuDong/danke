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
  __name: "article",
  setup(__props) {
    const pageState = hooks_usePageState.usePageState();
    const items = common_vendor.ref([]);
    const expandedId = common_vendor.ref(null);
    async function loadArticles() {
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const response = await api_contentApi.contentApi.list({
          content_type: "announcement",
          placement_code: "announcement_center",
          page: 1,
          page_size: 50
        });
        items.value = response.items;
        pageState.setEmpty(items.value.length === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "文章公告加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    function toggleArticle(id) {
      expandedId.value = expandedId.value === id ? null : id;
    }
    async function copyArticle(item) {
      const text = [item.title, item.summary || "", item.body || ""].filter(Boolean).join("\n");
      const success = await utils_navigation.copyText(text);
      utils_navigation.showToast(success ? "内容已复制" : "复制失败");
    }
    common_vendor.onPullDownRefresh(async () => {
      await loadArticles();
      common_vendor.index.stopPullDownRefresh();
    });
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.contentArticle
      });
      void loadArticles();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.o(loadArticles, "8a"),
        b: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: !common_vendor.unref(pageState).loading.value && common_vendor.unref(pageState).empty.value,
          ["empty-title"]: "暂无文章公告",
          ["empty-description"]: "当前还没有可展示的文章或公告内容。"
        }),
        c: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value ? {
        d: common_vendor.f(items.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(expandedId.value === item.id ? item.body || item.summary || "暂无详细内容" : item.summary || "暂无内容摘要"),
            b: common_vendor.t(expandedId.value === item.id ? "收起" : "展开"),
            c: common_vendor.o(($event) => toggleArticle(item.id), item.id),
            d: common_vendor.o(($event) => copyArticle(item), item.id),
            e: item.id,
            f: "1563a1d1-2-" + i0 + ",1563a1d1-0",
            g: common_vendor.p({
              title: item.title,
              description: common_vendor.unref(types_userViews.formatDateTime)(item.publish_at || item.created_at || null),
              compact: true
            })
          };
        })
      } : {}, {
        e: common_vendor.p({
          title: "文章公告",
          subtitle: "查看平台公告、预约提醒和门店使用说明。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-1563a1d1"]]);
wx.createPage(MiniProgramPage);
