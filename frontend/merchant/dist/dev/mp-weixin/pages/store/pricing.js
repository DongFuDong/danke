"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_useMerchantOperationContext = require("../../hooks/useMerchantOperationContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_storeConfigState = require("../../stores/storeConfigState.js");
if (!Math) {
  (PermissionEmptyState + StoreSwitchBar + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const StoreSwitchBar = () => "../../components/StoreSwitchBar.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "pricing",
  setup(__props) {
    const storeConfigStore = stores_storeConfigState.useStoreConfigStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const filters = common_vendor.reactive({
      ruleKind: "all",
      categoryId: "all"
    });
    const ruleTypeOptions = [
      { key: "all", label: "全部规则" },
      { key: "package", label: "套餐价" },
      { key: "segment", label: "分时规则" }
    ];
    const categoryOptions = common_vendor.computed(() => {
      const items = storeConfigStore.roomCategories.map((item) => ({
        key: String(item.categoryId ?? item.category_id ?? item.id ?? ""),
        label: item.categoryName || item.category_name || item.cateName || item.cate_name || "未命名房型"
      })).filter((item, index, list) => item.key && list.findIndex((candidate) => candidate.key === item.key) === index);
      return [{ key: "all", label: "全部房型" }, ...items];
    });
    const filterSummaryText = common_vendor.computed(() => {
      var _a, _b;
      const ruleLabel = ((_a = ruleTypeOptions.find((item) => item.key === filters.ruleKind)) == null ? void 0 : _a.label) || "全部规则";
      if (filters.ruleKind === "package") {
        return ruleLabel;
      }
      const categoryLabel = ((_b = categoryOptions.value.find((item) => item.key === filters.categoryId)) == null ? void 0 : _b.label) || "全部房型";
      return `${ruleLabel} / ${categoryLabel}`;
    });
    const filteredCards = common_vendor.computed(() => {
      if (filters.ruleKind === "package") {
        return storeConfigStore.packagePricingCards;
      }
      if (filters.ruleKind === "segment") {
        return storeConfigStore.segmentPricingCards.filter(
          (item) => filters.categoryId === "all" || item.categoryId === filters.categoryId
        );
      }
      return storeConfigStore.pricingCards.filter(
        (item) => item.kind === "package" || filters.categoryId === "all" || item.categoryId === filters.categoryId
      );
    });
    const overviewRows = common_vendor.computed(() => [
      {
        label: "当前门店",
        value: currentStoreSummary.value.storeName || "未选择门店"
      },
      {
        label: "套餐规则",
        value: `${storeConfigStore.packagePricingCards.length} 条`
      },
      {
        label: "分时规则",
        value: `${storeConfigStore.segmentPricingCards.length} 条`
      },
      {
        label: "覆盖房型",
        value: `${Math.max(storeConfigStore.pricingCategoryCount, storeConfigStore.roomCategories.length)} 类`
      },
      {
        label: "当前筛选",
        value: filterSummaryText.value
      }
    ]);
    const emptyText = common_vendor.computed(() => {
      var _a;
      if (filters.ruleKind === "segment" && filters.categoryId !== "all") {
        const categoryLabel = ((_a = categoryOptions.value.find((item) => item.key === filters.categoryId)) == null ? void 0 : _a.label) || "当前房型";
        return `${categoryLabel} 暂无分时规则。`;
      }
      if (filters.ruleKind === "package") {
        return "当前门店暂无套餐价规则。";
      }
      if (filters.ruleKind === "segment") {
        return "当前门店暂无分时规则。";
      }
      return "当前门店暂无套餐价或分时规则。";
    });
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function loadPricing() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        return;
      }
      storeConfigStore.setStoreId(storeId);
      await storeConfigStore.loadStoreBundle(storeId);
    }
    async function refreshPricing(showSuccess = false) {
      try {
        await loadPricing();
        if (showSuccess && !storeConfigStore.error) {
          utils_navigation.showToast("价格规则已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "价格规则加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        filters.ruleKind = "all";
        filters.categoryId = "all";
        await refreshPricing();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    function selectRuleKind(ruleKind) {
      filters.ruleKind = ruleKind;
      if (ruleKind === "package") {
        filters.categoryId = "all";
      }
    }
    function isSegmentRule(item) {
      return item.kind === "segment";
    }
    common_vendor.onShow(() => {
      void refreshPricing();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshPricing(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.pricing") && !common_vendor.unref(hasPagePermission)("page.store")
      }, !common_vendor.unref(hasPagePermission)("page.pricing") && !common_vendor.unref(hasPagePermission)("page.store") ? {
        b: common_vendor.p({
          title: "无法访问价格规则",
          description: "当前账号没有查看价格规则页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "0e"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.f(overviewRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label
          };
        }),
        f: common_vendor.p({
          title: "规则总览",
          subtitle: "门店套餐价和分时规则统一跟随当前门店切换"
        }),
        g: common_vendor.f(ruleTypeOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.key,
            c: filters.ruleKind === item.key ? 1 : "",
            d: common_vendor.o(($event) => selectRuleKind(item.key), item.key)
          };
        }),
        h: filters.ruleKind !== "package"
      }, filters.ruleKind !== "package" ? {
        i: common_vendor.f(categoryOptions.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.key,
            c: filters.categoryId === item.key ? 1 : "",
            d: common_vendor.o(($event) => filters.categoryId = item.key, item.key)
          };
        })
      } : {}, {
        j: common_vendor.p({
          title: "规则筛选",
          subtitle: "先按规则类型查看，再按房型收窄分时规则范围"
        }),
        k: common_vendor.unref(storeConfigStore).loading
      }, common_vendor.unref(storeConfigStore).loading ? {} : common_vendor.unref(storeConfigStore).error ? {
        m: common_vendor.t(common_vendor.unref(storeConfigStore).error),
        n: common_vendor.o(($event) => refreshPricing(), "ab")
      } : filteredCards.value.length === 0 ? {
        p: common_vendor.t(emptyText.value)
      } : {
        q: common_vendor.f(filteredCards.value, (item, k0, i0) => {
          return common_vendor.e({
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.subtitle),
            c: common_vendor.t(item.kindText),
            d: common_vendor.n(`rule-chip--${item.kind}`),
            e: common_vendor.t(item.amountText),
            f: common_vendor.t(item.durationText),
            g: item.badgeTexts.length > 0
          }, item.badgeTexts.length > 0 ? {
            h: common_vendor.f(item.badgeTexts, (badge, k1, i1) => {
              return {
                a: common_vendor.t(badge),
                b: `${item.key}-${badge}`
              };
            })
          } : {}, {
            i: common_vendor.t(item.categoryName),
            j: isSegmentRule(item)
          }, isSegmentRule(item) ? {
            k: common_vendor.t(item.depositText),
            l: common_vendor.t(item.minimumChargeText)
          } : {}, {
            m: isSegmentRule(item)
          }, isSegmentRule(item) ? {
            n: common_vendor.t(item.segmentCount)
          } : {}, {
            o: item.segments.length > 0
          }, item.segments.length > 0 ? {
            p: common_vendor.f(item.segments, (segment, k1, i1) => {
              return {
                a: common_vendor.t(segment.timeRangeText),
                b: common_vendor.t(segment.priceText),
                c: common_vendor.t(segment.depositText),
                d: common_vendor.t(segment.minimumChargeText),
                e: common_vendor.t(segment.cadenceText),
                f: segment.key
              };
            })
          } : {}, {
            q: item.key
          });
        })
      }, {
        l: common_vendor.unref(storeConfigStore).error,
        o: filteredCards.value.length === 0,
        r: common_vendor.p({
          title: "价格规则列表",
          subtitle: filterSummaryText.value
        })
      }), {
        s: common_vendor.p({
          title: "价格规则",
          subtitle: "套餐价、分时规则和房型适用范围统一跟随当前门店"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-c7f5930f"]]);
wx.createPage(MiniProgramPage);
