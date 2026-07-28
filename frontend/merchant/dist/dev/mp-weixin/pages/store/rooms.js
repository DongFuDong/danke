"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const types_mappers = require("../../types/mappers.js");
const utils_merchantRoutes = require("../../utils/merchantRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_storeConfigState = require("../../stores/storeConfigState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + SectionCard + BoardRoomCardPanel + MerchantPageShell)();
}
const BoardRoomCardPanel = () => "../../components/BoardRoomCard.js";
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "rooms",
  setup(__props) {
    const storeConfigStore = stores_storeConfigState.useStoreConfigStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const filters = common_vendor.reactive({
      categoryId: "all"
    });
    const categoryOptions = common_vendor.computed(() => [
      { key: "all", label: "全部房型" },
      ...storeConfigStore.roomCategories.map((item) => ({
        key: String(item.categoryId ?? item.category_id ?? item.id ?? ""),
        label: item.categoryName || item.category_name || item.cateName || item.cate_name || "未命名房型"
      }))
    ].filter((item, index, list) => item.key && list.findIndex((candidate) => candidate.key === item.key) === index));
    const filteredRawRooms = common_vendor.computed(() => {
      if (filters.categoryId === "all") {
        return storeConfigStore.rawRooms;
      }
      return storeConfigStore.rawRooms.filter(
        (room) => String(room.categoryId ?? room.category_id ?? "") === filters.categoryId
      );
    });
    const roomCards = common_vendor.computed(
      () => filteredRawRooms.value.map(
        (room) => types_mappers.toBoardRoomCard({
          id: room.id ?? room.roomId ?? room.room_id,
          room_id: room.room_id ?? room.roomId ?? room.id,
          room_name: room.room_name,
          carportName: room.carportName || room.roomName || room.room_name,
          status: String(room.roomState || room.room_state || ""),
          status_text: room.roomStateText || room.room_state_text || "",
          statusText: room.roomStateText || room.room_state_text || "",
          categoryName: room.categoryName || room.cateName || "",
          orderNo: "",
          reservationNo: "",
          available_actions: room.availableActions || [],
          legacy: {
            id: room.id ?? room.roomId ?? room.room_id,
            carportId: room.id ?? room.roomId ?? room.room_id,
            carportName: room.carportName || room.roomName || room.room_name,
            status: String(room.roomState || room.room_state || ""),
            statusText: room.roomStateText || room.room_state_text || "",
            categoryName: room.categoryName || room.cateName || ""
          }
        })
      )
    );
    const roomSummaryRows = common_vendor.computed(() => {
      const source = filteredRawRooms.value;
      const stateCountMap = /* @__PURE__ */ new Map();
      source.forEach((room) => {
        const stateText = room.roomStateText || room.room_state_text || "未知状态";
        stateCountMap.set(stateText, (stateCountMap.get(stateText) || 0) + 1);
      });
      return [
        {
          label: "当前门店",
          value: currentStoreSummary.value.storeName || "未选择门店"
        },
        {
          label: "房间数量",
          value: `${source.length} 间`
        },
        {
          label: "房型数量",
          value: `${categoryOptions.value.length > 0 ? categoryOptions.value.length - 1 : 0} 类`
        },
        {
          label: "状态摘要",
          value: Array.from(stateCountMap.entries()).map(([key, count]) => `${key} ${count}`).join(" / ") || "暂无房间状态"
        }
      ];
    });
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function refreshRooms(showSuccess = false) {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        stopPullRefresh();
        return;
      }
      storeConfigStore.setStoreId(storeId);
      try {
        await storeConfigStore.loadStoreBundle(storeId);
        if (showSuccess) {
          utils_navigation.showToast("房间列表已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "房间列表加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        filters.categoryId = "all";
        await refreshRooms();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    function openRoom(item) {
      utils_navigation.navigateTo(utils_merchantRoutes.buildBoardDetailRoute(item.id));
    }
    function retryLoad() {
      void refreshRooms();
    }
    common_vendor.onShow(() => {
      void refreshRooms();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshRooms(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.store")
      }, !common_vendor.unref(hasPagePermission)("page.store") ? {
        b: common_vendor.p({
          title: "无法访问房间列表",
          description: "当前账号没有查看房间列表页面的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "0d"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.f(roomSummaryRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label
          };
        }),
        f: common_vendor.p({
          title: "房间总览",
          subtitle: "当前门店房间和房型摘要"
        }),
        g: common_vendor.f(categoryOptions.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.key,
            c: filters.categoryId === item.key ? 1 : "",
            d: common_vendor.o(($event) => filters.categoryId = item.key, item.key)
          };
        }),
        h: common_vendor.p({
          title: "房型筛选",
          subtitle: "按当前门店房型快速过滤房间列表"
        }),
        i: common_vendor.unref(storeConfigStore).loading
      }, common_vendor.unref(storeConfigStore).loading ? {} : common_vendor.unref(storeConfigStore).error ? {
        k: common_vendor.t(common_vendor.unref(storeConfigStore).error),
        l: common_vendor.o(retryLoad, "1f")
      } : roomCards.value.length === 0 ? {} : {
        n: common_vendor.f(roomCards.value, (item, k0, i0) => {
          return {
            a: item.id,
            b: common_vendor.o(openRoom, item.id),
            c: "33bb7ca6-6-" + i0 + ",33bb7ca6-5",
            d: common_vendor.p({
              item
            })
          };
        })
      }, {
        j: common_vendor.unref(storeConfigStore).error,
        m: roomCards.value.length === 0,
        o: common_vendor.p({
          title: "房间列表"
        })
      }), {
        p: common_vendor.p({
          title: "房间列表",
          subtitle: "房型筛选、房间状态摘要和详情入口统一绑定当前门店"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-33bb7ca6"]]);
wx.createPage(MiniProgramPage);
