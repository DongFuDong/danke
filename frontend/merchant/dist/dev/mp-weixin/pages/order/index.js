"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_merchantOrderState = require("../../stores/merchantOrderState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + MerchantOrderCardPanel + MerchantPageShell)();
}
const MerchantOrderCardPanel = () => "../../components/MerchantOrderCard.js";
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const orderStore = stores_merchantOrderState.useMerchantOrderStateStore();
    const { currentStoreSummary, visibleStores, currentStore } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { refreshOrders, syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const searchForm = common_vendor.reactive({
      keyword: ""
    });
    const statusOptions = [
      { label: "全部", value: "" },
      { label: "待支付", value: "PENDING_PAYMENT" },
      { label: "待使用", value: "WAIT_USE" },
      { label: "使用中", value: "IN_USE" },
      { label: "已完成", value: "COMPLETED" },
      { label: "已取消", value: "CANCELLED" }
    ];
    async function loadOrders() {
      await refreshOrders(currentStore.value);
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshOrders(store);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "订单刷新失败");
      }
    }
    async function applyStatus(status) {
      orderStore.setStatus(status);
      try {
        await loadOrders();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "订单筛选失败");
      }
    }
    async function applyKeyword() {
      orderStore.setKeyword(searchForm.keyword.trim());
      try {
        await loadOrders();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "订单搜索失败");
      }
    }
    async function changePage(step) {
      const currentPage = orderStore.meta.current_page || 1;
      const totalPages = orderStore.meta.total_pages || 1;
      const targetPage = currentPage + step;
      if (targetPage < 1 || targetPage > totalPages) {
        return;
      }
      orderStore.setPage(targetPage);
      try {
        await loadOrders();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "分页加载失败");
      }
    }
    function openDetail(item) {
      utils_navigation.navigateTo(item.detailRoute);
    }
    common_vendor.onShow(() => {
      if (!searchForm.keyword && orderStore.keyword) {
        searchForm.keyword = orderStore.keyword;
      }
      void loadOrders().catch((error) => {
        utils_navigation.showToast(error instanceof Error ? error.message : "订单加载失败");
      });
    });
    common_vendor.onMounted(() => {
      if (!searchForm.keyword && orderStore.keyword) {
        searchForm.keyword = orderStore.keyword;
      }
      void loadOrders().catch((error) => {
        utils_navigation.showToast(error instanceof Error ? error.message : "?????????");
      });
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.order")
      }, !common_vendor.unref(hasPagePermission)("page.order") ? {
        b: common_vendor.p({
          title: "无法访问订单页",
          description: "当前账号没有查看订单页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "a2"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.f(statusOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value || "all-status",
            c: common_vendor.unref(orderStore).status === item.value ? 1 : "",
            d: common_vendor.o(($event) => applyStatus(item.value), item.value || "all-status"),
            e: common_vendor.o(($event) => applyStatus(item.value), item.value || "all-status")
          };
        }),
        f: searchForm.keyword,
        g: common_vendor.o(($event) => searchForm.keyword = $event.detail.value, "8d"),
        h: common_vendor.o(applyKeyword, "3d"),
        i: common_vendor.o(applyKeyword, "8b"),
        j: common_vendor.t(common_vendor.unref(currentStoreSummary).storeName || "未选择门店"),
        k: common_vendor.t(common_vendor.unref(orderStore).pendingCount),
        l: common_vendor.t(common_vendor.unref(orderStore).meta.current_page || 1),
        m: common_vendor.t(common_vendor.unref(orderStore).meta.total_pages || 1),
        n: common_vendor.unref(orderStore).loading
      }, common_vendor.unref(orderStore).loading ? {} : common_vendor.unref(orderStore).error ? {
        p: common_vendor.t(common_vendor.unref(orderStore).error)
      } : common_vendor.unref(orderStore).items.length === 0 ? {} : {
        r: common_vendor.f(common_vendor.unref(orderStore).items, (item, k0, i0) => {
          return {
            a: item.orderNo,
            b: common_vendor.o(openDetail, item.orderNo),
            c: "a4b7abaf-3-" + i0 + ",a4b7abaf-0",
            d: common_vendor.p({
              item
            })
          };
        })
      }, {
        o: common_vendor.unref(orderStore).error,
        q: common_vendor.unref(orderStore).items.length === 0,
        s: (common_vendor.unref(orderStore).meta.current_page || 1) <= 1,
        t: common_vendor.o(($event) => changePage(-1), "96"),
        v: common_vendor.o(($event) => changePage(-1), "43"),
        w: (common_vendor.unref(orderStore).meta.current_page || 1) >= (common_vendor.unref(orderStore).meta.total_pages || 1),
        x: common_vendor.o(($event) => changePage(1), "9f"),
        y: common_vendor.o(($event) => changePage(1), "f9")
      }), {
        z: common_vendor.p({
          title: "订单管理",
          subtitle: "按当前门店查看订单、支付状态与处理入口"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-a4b7abaf"]]);
wx.createPage(MiniProgramPage);
