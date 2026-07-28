"use strict";
const common_vendor = require("../../common/vendor.js");
const api_messageApi = require("../../api/messageApi.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
require("../../stores/index.js");
const hooks_usePageState = require("../../hooks/usePageState.js");
if (!Math) {
  (PageSectionCard + PageListStatus + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const PageListStatus = () => "../../components/PageListStatus.js";
const PageSectionCard = () => "../../components/PageSectionCard.js";
const pageSize = 20;
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "messages",
  setup(__props) {
    const pageState = hooks_usePageState.usePageState();
    const items = common_vendor.ref([]);
    const page = common_vendor.ref(1);
    const hasMore = common_vendor.ref(false);
    async function loadMessages(reset = false) {
      if (reset) {
        page.value = 1;
      }
      pageState.setLoading(true);
      pageState.setError("");
      try {
        const response = await api_messageApi.messageApi.list({
          page: page.value,
          page_size: pageSize
        });
        const nextItems = response.items.map((item) => ({
          id: String(item.id || ""),
          title: item.title,
          content: item.content,
          createdAtText: item.createdAtText || item.createdAt || "时间待确认",
          readText: item.isRead ? "已读" : "未读",
          isRead: item.isRead
        }));
        items.value = reset ? nextItems : [...items.value, ...nextItems];
        hasMore.value = Number(response.meta.total_pages || 0) > page.value;
        pageState.setEmpty(items.value.length === 0);
      } catch (error) {
        pageState.setError(error instanceof Error ? error.message : "消息加载失败");
      } finally {
        pageState.setLoading(false);
      }
    }
    async function clearAllMessages() {
      try {
        await api_messageApi.messageApi.clearAll();
        utils_navigation.showToast("消息已清空", "success");
        await loadMessages(true);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "清空消息失败");
      }
    }
    function loadMore() {
      if (!hasMore.value || pageState.loading.value) {
        return;
      }
      page.value += 1;
      void loadMessages();
    }
    common_vendor.onPullDownRefresh(async () => {
      await loadMessages(true);
      common_vendor.index.stopPullDownRefresh();
    });
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.contentMessages
      });
      void loadMessages(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: common_vendor.o(clearAllMessages, "ef"),
        b: common_vendor.p({
          title: "消息操作",
          description: "支持分页查看、下拉刷新和一键清空。"
        }),
        c: common_vendor.o(($event) => loadMessages(true), "62"),
        d: common_vendor.p({
          loading: common_vendor.unref(pageState).loading.value,
          error: common_vendor.unref(pageState).error.value,
          empty: !common_vendor.unref(pageState).loading.value && common_vendor.unref(pageState).empty.value,
          ["empty-title"]: "暂无消息",
          ["empty-description"]: "当前账号还没有可展示的消息。"
        }),
        e: !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value
      }, !common_vendor.unref(pageState).loading.value && !common_vendor.unref(pageState).error.value && !common_vendor.unref(pageState).empty.value ? common_vendor.e({
        f: common_vendor.f(items.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.content),
            b: common_vendor.t(item.readText),
            c: item.id,
            d: "690a08e4-3-" + i0 + ",690a08e4-0",
            e: common_vendor.p({
              title: item.title,
              description: item.createdAtText,
              compact: true
            })
          };
        }),
        g: hasMore.value
      }, hasMore.value ? {
        h: common_vendor.o(loadMore, "96")
      } : {}) : {}, {
        i: common_vendor.p({
          title: "消息中心",
          subtitle: "统一查看系统通知、订单提醒和活动消息。"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-690a08e4"]]);
wx.createPage(MiniProgramPage);
