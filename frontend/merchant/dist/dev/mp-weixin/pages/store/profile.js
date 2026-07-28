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
  __name: "profile",
  setup(__props) {
    const storeConfigStore = stores_storeConfigState.useStoreConfigStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const form = common_vendor.reactive({
      store_name: "",
      address: "",
      contact_phone: ""
    });
    const mediaForm = common_vendor.reactive({
      imageUrls: [],
      newImageUrl: ""
    });
    const canEdit = common_vendor.computed(() => hasActionPermission("store.update") || hasActionPermission("merchant.super"));
    const imageSummary = common_vendor.computed(() => {
      var _a, _b;
      return ((_b = (_a = storeConfigStore.profile) == null ? void 0 : _a.imageUrls) == null ? void 0 : _b.length) || 0;
    });
    const imageList = common_vendor.computed(() => mediaForm.imageUrls.filter((item) => item.trim() !== ""));
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    function syncForm() {
      var _a, _b, _c, _d;
      form.store_name = ((_a = storeConfigStore.profile) == null ? void 0 : _a.storeName) || "";
      form.address = ((_b = storeConfigStore.profile) == null ? void 0 : _b.address) || "";
      form.contact_phone = ((_c = storeConfigStore.profile) == null ? void 0 : _c.contactPhone) || "";
      mediaForm.imageUrls = [...((_d = storeConfigStore.profile) == null ? void 0 : _d.imageUrls) || []];
      mediaForm.newImageUrl = "";
    }
    async function loadProfile() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        return;
      }
      storeConfigStore.setStoreId(storeId);
      await storeConfigStore.loadStoreBundle(storeId);
      syncForm();
    }
    async function refreshProfile(showSuccess = false) {
      try {
        await loadProfile();
        if (showSuccess && !storeConfigStore.error) {
          utils_navigation.showToast("门店资料已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "门店资料加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshProfile();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    async function submitProfile() {
      if (!canEdit.value) {
        utils_navigation.showToast("当前角色没有编辑门店资料的权限");
        return;
      }
      try {
        await storeConfigStore.updateProfile({
          store_name: form.store_name,
          address: form.address,
          contact_phone: form.contact_phone
        });
        utils_navigation.showToast("门店资料已更新");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "门店资料更新失败");
      }
    }
    function addImageUrl() {
      const value = mediaForm.newImageUrl.trim();
      if (!value) {
        utils_navigation.showToast("请输入图片地址");
        return;
      }
      mediaForm.imageUrls = [...mediaForm.imageUrls, value];
      mediaForm.newImageUrl = "";
    }
    function removeImageUrl(index) {
      mediaForm.imageUrls = mediaForm.imageUrls.filter((_, itemIndex) => itemIndex !== index);
    }
    async function submitMedia() {
      if (!canEdit.value) {
        utils_navigation.showToast("当前角色没有编辑门店媒体的权限");
        return;
      }
      try {
        await storeConfigStore.updateStoreMedia({
          images: imageList.value.map((url, index) => ({
            url,
            type: index === 0 ? "cover" : "gallery",
            sort: index,
            isCover: index === 0
          }))
        });
        syncForm();
        utils_navigation.showToast("门店媒体已更新");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "门店媒体更新失败");
      }
    }
    common_vendor.onShow(() => {
      void refreshProfile();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshProfile(true);
    });
    return (_ctx, _cache) => {
      var _a;
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.store")
      }, !common_vendor.unref(hasPagePermission)("page.store") ? {
        b: common_vendor.p({
          title: "无法访问门店资料",
          description: "当前账号没有查看门店资料页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "33"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.unref(storeConfigStore).loading && !common_vendor.unref(storeConfigStore).profile
      }, common_vendor.unref(storeConfigStore).loading && !common_vendor.unref(storeConfigStore).profile ? {} : common_vendor.unref(storeConfigStore).error && !common_vendor.unref(storeConfigStore).profile ? {
        g: common_vendor.t(common_vendor.unref(storeConfigStore).error),
        h: common_vendor.o(($event) => refreshProfile(), "38")
      } : {
        i: !canEdit.value,
        j: form.store_name,
        k: common_vendor.o(($event) => form.store_name = $event.detail.value, "88"),
        l: !canEdit.value,
        m: form.address,
        n: common_vendor.o(($event) => form.address = $event.detail.value, "cb"),
        o: !canEdit.value,
        p: form.contact_phone,
        q: common_vendor.o(($event) => form.contact_phone = $event.detail.value, "32"),
        r: !canEdit.value || common_vendor.unref(storeConfigStore).saving,
        s: common_vendor.o(submitProfile, "65")
      }, {
        f: common_vendor.unref(storeConfigStore).error && !common_vendor.unref(storeConfigStore).profile,
        t: common_vendor.p({
          title: "基础资料"
        }),
        v: !canEdit.value,
        w: mediaForm.newImageUrl,
        x: common_vendor.o(($event) => mediaForm.newImageUrl = $event.detail.value, "8a"),
        y: !canEdit.value,
        z: common_vendor.o(addImageUrl, "97"),
        A: !canEdit.value || common_vendor.unref(storeConfigStore).saving,
        B: common_vendor.o(submitMedia, "52"),
        C: imageList.value.length === 0
      }, imageList.value.length === 0 ? {} : {
        D: common_vendor.f(imageList.value, (item, index, i0) => {
          return {
            a: item,
            b: common_vendor.t(index === 0 ? "封面图" : `图片 ${index + 1}`),
            c: common_vendor.t(item),
            d: common_vendor.o(($event) => removeImageUrl(index), `${item}-${index}`),
            e: `${item}-${index}`
          };
        }),
        E: !canEdit.value
      }, {
        F: common_vendor.p({
          title: "门店媒体",
          subtitle: "门店展示图、封面图和补充图片统一来自 store API"
        }),
        G: common_vendor.t(imageSummary.value),
        H: common_vendor.t(((_a = common_vendor.unref(storeConfigStore).profile) == null ? void 0 : _a.authSummaryText) || "-"),
        I: common_vendor.p({
          title: "权限摘要"
        })
      }), {
        J: common_vendor.p({
          title: "门店资料",
          subtitle: "资料编辑跟随当前门店，员工默认只读"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-627b9f83"]]);
wx.createPage(MiniProgramPage);
