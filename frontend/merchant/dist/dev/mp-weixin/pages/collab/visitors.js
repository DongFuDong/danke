"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_merchantRoutes = require("../../utils/merchantRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_collabState = require("../../stores/collabState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "visitors",
  setup(__props) {
    const collabStore = stores_collabState.useCollabStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission, hasActionPermission } = hooks_usePermissionAccess.usePermissionAccess();
    const filters = common_vendor.reactive({
      keyword: "",
      scope: "all"
    });
    const hasMore = common_vendor.computed(() => {
      const totalPages = Number(collabStore.visitorMeta.total_pages || 0);
      if (!totalPages) {
        return false;
      }
      return collabStore.visitorPage < totalPages;
    });
    const canEditVisitors = common_vendor.computed(() => hasActionPermission("visitor.update") || hasActionPermission("member.update"));
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshVisitors(showSuccess = false) {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        stopPullRefresh();
        return;
      }
      collabStore.setStoreId(storeId);
      collabStore.setVisitorKeyword(filters.keyword);
      collabStore.setVisitorScope(filters.scope);
      try {
        await collabStore.loadVisitors();
        if (showSuccess) {
          utils_navigation.showToast("访客列表已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "访客列表加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshVisitors();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    async function applyFilters() {
      await refreshVisitors();
    }
    function setScope(scope) {
      filters.scope = scope;
      void refreshVisitors().catch((error) => {
        utils_navigation.showToast(error instanceof Error ? error.message : "访客筛选更新失败");
      });
    }
    async function loadMore() {
      try {
        await collabStore.loadMoreVisitors();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "更多访客加载失败");
      }
    }
    function openDetail(id) {
      utils_navigation.navigateTo(utils_merchantRoutes.buildVisitorDetailRoute(id, "edit"));
    }
    function createVisitor() {
      collabStore.clearSelectedVisitorDetail();
      utils_navigation.navigateTo(utils_merchantRoutes.buildVisitorDetailRoute(void 0, "create"));
    }
    async function toggleAdmin(item) {
      if (!canEditVisitors.value) {
        utils_navigation.showToast("当前账号没有修改访客权限");
        return;
      }
      const confirmed = await utils_navigation.showConfirm(
        item.isAdmin ? "取消管理员" : "设为管理员",
        item.isAdmin ? "确认将当前访客调整为普通访客吗？" : "确认将当前访客调整为管理员吗？"
      );
      if (!confirmed) {
        return;
      }
      try {
        await collabStore.updateVisitorAdmin({
          visitor_id: item.id,
          is_admin: item.isAdmin ? 0 : 1,
          store_id: currentStoreSummary.value.storeId
        });
        utils_navigation.showToast(item.isAdmin ? "已取消管理员" : "已设为管理员");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "管理员状态更新失败");
      }
    }
    async function toggleFlag(item, field) {
      if (!canEditVisitors.value) {
        utils_navigation.showToast("当前账号没有修改访客状态");
        return;
      }
      const title = field === "isBlacklist" ? item.isBlacklist ? "移出黑名单" : "加入黑名单" : item.isVisitPrompt ? "关闭到店提醒" : "开启到店提醒";
      const content = field === "isBlacklist" ? item.isBlacklist ? "确认将当前访客移出黑名单吗？" : "确认将当前访客加入黑名单吗？" : item.isVisitPrompt ? "确认关闭当前访客的到店提醒吗？" : "确认开启当前访客的到店提醒吗？";
      const confirmed = await utils_navigation.showConfirm(title, content);
      if (!confirmed) {
        return;
      }
      try {
        await collabStore.saveVisitor({
          visitor_id: item.id,
          store_id: currentStoreSummary.value.storeId,
          isBlacklist: field === "isBlacklist" ? item.isBlacklist ? 0 : 1 : Number(item.isBlacklist),
          isVisitPrompt: field === "isVisitPrompt" ? item.isVisitPrompt ? 0 : 1 : Number(item.isVisitPrompt)
        });
        utils_navigation.showToast(field === "isBlacklist" ? "黑名单状态已更新" : "到店提醒状态已更新");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "访客状态更新失败");
      }
    }
    common_vendor.onShow(() => {
      void refreshVisitors();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshVisitors(true);
    });
    common_vendor.onReachBottom(() => {
      if (!hasMore.value || collabStore.loading || collabStore.loadingMoreVisitors) {
        return;
      }
      void loadMore();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.member")
      }, !common_vendor.unref(hasPagePermission)("page.member") ? {
        b: common_vendor.p({
          title: "无法访问访客维护",
          description: "当前账号没有查看访客维护页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "4e"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.o(applyFilters, "bc"),
        f: filters.keyword,
        g: common_vendor.o(($event) => filters.keyword = $event.detail.value, "86"),
        h: filters.scope === "all" ? 1 : "",
        i: common_vendor.o(($event) => setScope("all"), "30"),
        j: filters.scope === "blacklist" ? 1 : "",
        k: common_vendor.o(($event) => setScope("blacklist"), "10"),
        l: filters.scope === "prompt" ? 1 : "",
        m: common_vendor.o(($event) => setScope("prompt"), "51"),
        n: common_vendor.unref(collabStore).loading,
        o: common_vendor.o(applyFilters, "87"),
        p: common_vendor.p({
          title: "筛选条件",
          subtitle: "支持关键词、黑名单和到店提醒维度过滤"
        }),
        q: canEditVisitors.value
      }, canEditVisitors.value ? {
        r: common_vendor.unref(collabStore).loading,
        s: common_vendor.o(createVisitor, "53")
      } : {}, {
        t: common_vendor.unref(collabStore).loading
      }, common_vendor.unref(collabStore).loading ? {} : common_vendor.unref(collabStore).error ? {
        w: common_vendor.t(common_vendor.unref(collabStore).error),
        x: common_vendor.o(applyFilters, "f8")
      } : common_vendor.unref(collabStore).filteredVisitorCards.length === 0 ? {} : {
        z: common_vendor.f(common_vendor.unref(collabStore).filteredVisitorCards, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.name),
            b: common_vendor.t(item.mobile),
            c: common_vendor.t(item.adminStatusText),
            d: common_vendor.t(item.isBlacklist ? "黑名单" : "正常访客"),
            e: common_vendor.t(item.isVisitPrompt ? "已开启" : "已关闭"),
            f: common_vendor.t(item.doorName || "-"),
            g: common_vendor.t(item.note || "无备注"),
            h: common_vendor.t(item.lastVisitAt),
            i: common_vendor.o(($event) => openDetail(item.id), item.id),
            j: common_vendor.o(($event) => openDetail(item.id), item.id),
            k: common_vendor.t(item.isAdmin ? "取消管理员" : "设为管理员"),
            l: common_vendor.o(($event) => toggleAdmin(item), item.id),
            m: common_vendor.t(item.isBlacklist ? "移出黑名单" : "加入黑名单"),
            n: common_vendor.o(($event) => toggleFlag(item, "isBlacklist"), item.id),
            o: common_vendor.t(item.isVisitPrompt ? "关闭提醒" : "开启提醒"),
            p: common_vendor.o(($event) => toggleFlag(item, "isVisitPrompt"), item.id),
            q: item.id
          };
        }),
        A: !canEditVisitors.value,
        B: !canEditVisitors.value,
        C: !canEditVisitors.value,
        D: common_vendor.t(common_vendor.unref(collabStore).loadingMoreVisitors ? "加载中..." : hasMore.value ? "加载更多" : "没有更多了"),
        E: !hasMore.value || common_vendor.unref(collabStore).loadingMoreVisitors,
        F: common_vendor.o(loadMore, "88")
      }, {
        v: common_vendor.unref(collabStore).error,
        y: common_vendor.unref(collabStore).filteredVisitorCards.length === 0,
        G: common_vendor.p({
          title: "访客列表",
          subtitle: common_vendor.unref(currentStoreSummary).storeName || "当前门店"
        })
      }), {
        H: common_vendor.p({
          title: "访客维护",
          subtitle: "私域客户与访客入口统一收口到协同域，并支持筛选和分页加载"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-6d17b859"]]);
wx.createPage(MiniProgramPage);
