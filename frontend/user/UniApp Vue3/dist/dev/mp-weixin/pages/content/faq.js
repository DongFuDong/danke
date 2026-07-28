"use strict";
const common_vendor = require("../../common/vendor.js");
const api_contentApi = require("../../api/contentApi.js");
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
  __name: "faq",
  setup(__props) {
    const pageState = hooks_usePageState.usePageState();
    const items = common_vendor.ref([]);
    const openedId = common_vendor.ref(null);
    async function loadFaqs() {
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const response = await api_contentApi.contentApi.list({
          content_type: "faq",
          placement_code: "faq_center",
          page: 1,
          page_size: 50
        });
        items.value = response.items;
        pageState.setEmpty(items.value.length === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "常见问题加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    function toggleFaq(id) {
      openedId.value = openedId.value === id ? null : id;
    }
    async function copyAnswer(item) {
      const success = await utils_navigation.copyText(`${item.title}
${item.body || item.summary || ""}`);
      utils_navigation.showToast(success ? "问题说明已复制" : "复制失败");
    }
    common_vendor.onPullDownRefresh(async () => {
      await loadFaqs();
      common_vendor.index.stopPullDownRefresh();
    });
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.contentFaq
      });
      void loadFaqs();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.o(loadFaqs, "36"),
        b: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: !common_vendor.unref(pageState).loading.value && common_vendor.unref(pageState).empty.value,
          ["empty-title"]: "暂无常见问题",
          ["empty-description"]: "content_items 表里当前还没有已发布的 FAQ 内容。"
        }),
        c: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value ? {
        d: common_vendor.f(items.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(openedId.value === item.id ? item.body || item.summary || "暂无答案内容" : item.summary || "点击展开查看详情"),
            b: common_vendor.t(openedId.value === item.id ? "收起答案" : "展开答案"),
            c: common_vendor.o(($event) => toggleFaq(item.id), item.id),
            d: common_vendor.o(($event) => copyAnswer(item), item.id),
            e: item.id,
            f: "7d68b581-2-" + i0 + ",7d68b581-0",
            g: common_vendor.p({
              title: item.title,
              description: item.tags.join(" / ") || "FAQ",
              compact: true
            })
          };
        })
      } : {}, {
        e: common_vendor.p({
          title: "常见问题",
          subtitle: "统一展示管理后台发布的 FAQ 内容。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-7d68b581"]]);
wx.createPage(MiniProgramPage);
