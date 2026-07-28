"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useMerchantRole = require("../../hooks/useMerchantRole.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_merchantOperationNavigation = require("../../utils/merchantOperationNavigation.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_merchantSession = require("../../stores/merchantSession.js");
const stores_storeContext = require("../../stores/storeContext.js");
const stores_walletState = require("../../stores/walletState.js");
if (!Math) {
  (PermissionEmptyState + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    const sessionStore = stores_merchantSession.useMerchantSessionStore();
    const storeContextStore = stores_storeContext.useMerchantStoreContextStore();
    const walletStore = stores_walletState.useWalletStateStore();
    const { currentRole } = hooks_useMerchantRole.useMerchantRole();
    const { hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const roleLabelMap = {
      franchisee: "加盟商",
      manager: "店长",
      staff: "员工",
      cleaner: "保洁"
    };
    const profileSummary = common_vendor.computed(() => {
      var _a, _b;
      return {
        accountName: ((_a = sessionStore.session) == null ? void 0 : _a.accountName) || "未登录账号",
        phone: ((_b = sessionStore.session) == null ? void 0 : _b.phone) || "未绑定手机号"
      };
    });
    const quickLinks = common_vendor.computed(
      () => {
        var _a, _b, _c;
        return utils_merchantOperationNavigation.buildMerchantOperationSections({
          menuPermissions: ((_a = sessionStore.session) == null ? void 0 : _a.menuPermissions) || [],
          pagePermissions: ((_b = sessionStore.session) == null ? void 0 : _b.pagePermissions) || [],
          actionPermissions: ((_c = sessionStore.session) == null ? void 0 : _c.actionPermissions) || [],
          includeCore: false
        }).flatMap((section) => section.entries).slice(0, 4);
      }
    );
    async function loadWallet() {
      if (!sessionStore.isLoggedIn) {
        return;
      }
      try {
        walletStore.setStoreId(storeContextStore.currentStoreId || "");
        await walletStore.loadWalletBundle();
      } catch {
        utils_navigation.showToast("钱包摘要加载失败");
      }
    }
    function logout() {
      sessionStore.logout();
      storeContextStore.clear();
      utils_navigation.showToast("已退出登录");
    }
    common_vendor.onMounted(() => {
      void loadWallet();
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.me")
      }, !common_vendor.unref(hasPagePermission)("page.me") ? {
        b: common_vendor.p({
          title: "无法访问个人中心",
          description: "当前账号没有查看个人中心的权限。"
        })
      } : {
        c: common_vendor.t(common_vendor.unref(walletStore).balanceText),
        d: common_vendor.t(profileSummary.value.accountName),
        e: common_vendor.t(profileSummary.value.phone),
        f: common_vendor.t(roleLabelMap[common_vendor.unref(currentRole)] || "商户"),
        g: common_vendor.t(common_vendor.unref(storeContextStore).currentStoreName || "未选择门店"),
        h: common_vendor.p({
          title: "账号信息"
        }),
        i: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)("/pages/wallet/index"), "a1"),
        j: common_vendor.f(quickLinks.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title.slice(0, 2)),
            b: common_vendor.t(item.title),
            c: item.key,
            d: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(item.route), item.key)
          };
        }),
        k: common_vendor.p({
          title: "常用入口"
        }),
        l: common_vendor.o(logout, "f3")
      }, {
        m: common_vendor.p({
          title: "个人中心",
          ["show-back"]: true
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-b21a492e"]]);
wx.createPage(MiniProgramPage);
