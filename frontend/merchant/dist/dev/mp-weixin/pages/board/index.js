"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_boardState = require("../../stores/boardState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + BoardRoomCardPanel + DeviceActionPanel + MerchantPageShell)();
}
const BoardRoomCardPanel = () => "../../components/BoardRoomCard.js";
const DeviceActionPanel = () => "../../components/DeviceActionPanel.js";
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const boardStore = stores_boardState.useBoardStateStore();
    const { currentStoreSummary, visibleStores, currentStore } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { refreshBoard, syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const statusOptions = [
      { label: "全部", value: "" },
      { label: "空闲中", value: "IDLE" },
      { label: "消费中", value: "IN_USE" },
      { label: "打扫中", value: "WAIT_CLEAN" },
      { label: "维修中", value: "MAINTENANCE" }
    ];
    const categoryOptions = common_vendor.computed(() => [
      { label: "全部", value: "" },
      ...boardStore.categories.map((item) => ({
        label: item.categoryName || item.cateName || "未分类",
        value: String(item.categoryId || item.category_id || item.id || "")
      }))
    ]);
    const boardActions = common_vendor.computed(() => {
      const actions = ["门锁", "窗帘", "灯光", "插座"];
      return hasActionPermission("device.public.operate") ? actions : [];
    });
    const roomStats = common_vendor.computed(() => {
      const rooms = boardStore.rooms;
      return {
        total: rooms.length,
        inUse: rooms.filter((item) => item.roomState.toUpperCase() === "IN_USE").length,
        cleaning: rooms.filter((item) => ["WAIT_CLEAN", "CLEANING", "PENDING_CLEANING"].includes(item.roomState.toUpperCase())).length
      };
    });
    async function loadBoard() {
      await refreshBoard(currentStore.value);
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshBoard(store);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "房态刷新失败");
      }
    }
    async function applyCategory(categoryId) {
      var _a, _b, _c;
      boardStore.setCategory(categoryId);
      try {
        await boardStore.loadRooms(String(((_a = currentStore.value) == null ? void 0 : _a.storeId) || ((_b = currentStore.value) == null ? void 0 : _b.store_id) || ((_c = currentStore.value) == null ? void 0 : _c.id) || ""));
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "房态筛选失败");
      }
    }
    async function applyStatus(status) {
      var _a, _b, _c;
      boardStore.setStatus(status);
      try {
        await boardStore.loadRooms(String(((_a = currentStore.value) == null ? void 0 : _a.storeId) || ((_b = currentStore.value) == null ? void 0 : _b.store_id) || ((_c = currentStore.value) == null ? void 0 : _c.id) || ""));
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "房态筛选失败");
      }
    }
    function openDetail(roomId) {
      utils_navigation.navigateTo(`/pages/board/detail?room_id=${encodeURIComponent(roomId)}`);
    }
    common_vendor.onShow(() => {
      void loadBoard().catch((error) => {
        utils_navigation.showToast(error instanceof Error ? error.message : "房态加载失败");
      });
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.board")
      }, !common_vendor.unref(hasPagePermission)("page.board") ? {
        b: common_vendor.p({
          title: "无法访问房态看板",
          description: "当前账号没有查看房态页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "1c"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.t(roomStats.value.total),
        f: common_vendor.t(roomStats.value.inUse),
        g: common_vendor.t(roomStats.value.cleaning),
        h: common_vendor.f(categoryOptions.value.slice(0, 4), (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value || "all-category",
            c: common_vendor.unref(boardStore).selectedCategoryId === item.value ? 1 : "",
            d: common_vendor.o(($event) => applyCategory(item.value), item.value || "all-category")
          };
        }),
        i: common_vendor.f(statusOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.value || "all-status",
            c: common_vendor.unref(boardStore).selectedStatus === item.value ? 1 : "",
            d: common_vendor.o(($event) => applyStatus(item.value), item.value || "all-status")
          };
        }),
        j: common_vendor.unref(boardStore).loading
      }, common_vendor.unref(boardStore).loading ? {} : common_vendor.unref(boardStore).error ? {
        l: common_vendor.t(common_vendor.unref(boardStore).error)
      } : common_vendor.unref(boardStore).rooms.length === 0 ? {} : {
        n: common_vendor.f(common_vendor.unref(boardStore).rooms, (item, k0, i0) => {
          return {
            a: item.id,
            b: common_vendor.o(($event) => openDetail(item.id), item.id),
            c: "7464bbe9-3-" + i0 + ",7464bbe9-0",
            d: common_vendor.p({
              item
            })
          };
        })
      }, {
        k: common_vendor.unref(boardStore).error,
        m: common_vendor.unref(boardStore).rooms.length === 0,
        o: boardActions.value.length > 0
      }, boardActions.value.length > 0 ? {
        p: common_vendor.p({
          actions: boardActions.value,
          title: "公区设备"
        })
      } : {}), {
        q: common_vendor.p({
          title: "房间"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-7464bbe9"]]);
wx.createPage(MiniProgramPage);
