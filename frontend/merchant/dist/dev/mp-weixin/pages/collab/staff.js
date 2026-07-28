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
  __name: "staff",
  setup(__props) {
    const collabStore = stores_collabState.useCollabStateStore();
    const { currentStoreSummary, visibleStores } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { syncStore } = hooks_useMerchantOperationContext.useMerchantOperationContext();
    const { hasActionPermission, hasPagePermission } = hooks_usePermissionAccess.usePermissionAccess();
    const statusOptions = [
      { key: "all", label: "全部" },
      { key: "1", label: "正常" },
      { key: "2", label: "冻结" }
    ];
    const dialogVisible = common_vendor.ref(false);
    const editingStaffId = common_vendor.ref("");
    const form = common_vendor.reactive({
      cleaningName: "",
      userName: "",
      sex: "1",
      password: "",
      status: "1"
    });
    const canEditStaff = common_vendor.computed(() => hasActionPermission("member.update") || hasActionPermission("cleaning.task.assign"));
    const filteredStaffCards = common_vendor.computed(() => collabStore.filteredStaffCards);
    const selectedStaffSummary = common_vendor.computed(() => {
      const detail = collabStore.selectedStaffDetail || {};
      return {
        cleaningName: String(detail.cleaningName || detail.name || ""),
        userName: String(detail.userName || detail.mobile || ""),
        sex: String(detail.sex || "1"),
        password: "",
        status: String(detail.status || "1")
      };
    });
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    async function loadBundle() {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        return;
      }
      collabStore.setStoreId(storeId);
      await collabStore.loadBundle();
    }
    async function refreshBundle(showSuccess = false) {
      try {
        await loadBundle();
        if (showSuccess && !collabStore.error) {
          utils_navigation.showToast("员工协同已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "员工协同加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    function handleKeywordInput(event) {
      var _a;
      const inputEvent = event;
      collabStore.setStaffKeyword(((_a = inputEvent.detail) == null ? void 0 : _a.value) || "");
    }
    async function handleSelectStore(store) {
      try {
        await syncStore(store);
        await refreshBundle();
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "切换门店失败");
      }
    }
    function resetForm() {
      form.cleaningName = "";
      form.userName = "";
      form.sex = "1";
      form.password = "";
      form.status = "1";
    }
    async function startCreate() {
      editingStaffId.value = "";
      collabStore.selectedStaffDetail = null;
      resetForm();
      dialogVisible.value = true;
    }
    async function editStaff(id) {
      try {
        editingStaffId.value = id;
        await collabStore.loadStaffDetail(id);
        Object.assign(form, selectedStaffSummary.value);
        dialogVisible.value = true;
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "员工详情加载失败");
      }
    }
    async function toggleStaffStatus(id, currentStatusText) {
      try {
        await collabStore.loadStaffDetail(id);
        const detail = collabStore.selectedStaffDetail || {};
        const nextStatus = currentStatusText.includes("冻结") ? "1" : "2";
        await collabStore.saveStaff({
          ...detail,
          id,
          status: nextStatus,
          storeId: currentStoreSummary.value.storeId,
          store_id: currentStoreSummary.value.storeId
        });
        utils_navigation.showToast(nextStatus === "1" ? "员工已恢复正常" : "员工已冻结");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "员工状态更新失败");
      }
    }
    async function saveStaff() {
      try {
        await collabStore.saveStaff({
          id: editingStaffId.value || void 0,
          cleaningName: form.cleaningName,
          userName: form.userName,
          sex: form.sex,
          password: form.password || void 0,
          status: form.status,
          storeId: currentStoreSummary.value.storeId,
          store_id: currentStoreSummary.value.storeId
        });
        dialogVisible.value = false;
        utils_navigation.showToast(editingStaffId.value ? "员工信息已更新" : "员工账号已创建");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "员工保存失败");
      }
    }
    function closeDialog() {
      dialogVisible.value = false;
    }
    common_vendor.onShow(() => {
      void refreshBundle();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshBundle(true);
    });
    return (_ctx, _cache) => {
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.member")
      }, !common_vendor.unref(hasPagePermission)("page.member") ? {
        b: common_vendor.p({
          title: "无法访问员工协同",
          description: "当前账号没有查看员工协同页的权限。"
        })
      } : common_vendor.e({
        c: common_vendor.o(handleSelectStore, "d3"),
        d: common_vendor.p({
          ["current-store-id"]: common_vendor.unref(currentStoreSummary).storeId,
          ["visible-stores"]: common_vendor.unref(visibleStores)
        }),
        e: common_vendor.unref(collabStore).staffFilters.keyword,
        f: common_vendor.o(handleKeywordInput, "e7"),
        g: common_vendor.f(statusOptions, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: item.key,
            c: common_vendor.unref(collabStore).staffFilters.status === item.key ? 1 : "",
            d: common_vendor.o(($event) => common_vendor.unref(collabStore).setStaffStatus(item.key), item.key)
          };
        }),
        h: common_vendor.p({
          title: "员工筛选",
          subtitle: common_vendor.unref(currentStoreSummary).storeName || "当前门店"
        }),
        i: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(common_vendor.unref(utils_merchantRoutes.MERCHANT_APP_ROUTES).collabVisitors), "c9"),
        j: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(common_vendor.unref(utils_merchantRoutes.MERCHANT_APP_ROUTES).collabReminders), "fa"),
        k: canEditStaff.value
      }, canEditStaff.value ? {
        l: common_vendor.o(startCreate, "ec")
      } : {}, {
        m: common_vendor.unref(collabStore).loading
      }, common_vendor.unref(collabStore).loading ? {} : common_vendor.unref(collabStore).error ? {
        o: common_vendor.t(common_vendor.unref(collabStore).error),
        p: common_vendor.o(($event) => refreshBundle(), "d4")
      } : filteredStaffCards.value.length === 0 ? {} : {
        r: common_vendor.f(filteredStaffCards.value, (item, k0, i0) => {
          return common_vendor.e({
            a: common_vendor.t(item.name),
            b: common_vendor.t(item.statusText),
            c: common_vendor.n(item.statusText.includes("冻结") ? "status-tag--warning" : "status-tag--success"),
            d: common_vendor.t(item.roleText),
            e: common_vendor.t(item.accountName),
            f: common_vendor.t(item.mobile),
            g: common_vendor.t(item.permissionSummary)
          }, canEditStaff.value ? {
            h: common_vendor.o(($event) => editStaff(item.id), item.id),
            i: common_vendor.t(item.statusText.includes("冻结") ? "恢复" : "冻结"),
            j: common_vendor.o(($event) => toggleStaffStatus(item.id, item.statusText), item.id)
          } : {}, {
            k: item.id
          });
        }),
        s: canEditStaff.value
      }, {
        n: common_vendor.unref(collabStore).error,
        q: filteredStaffCards.value.length === 0,
        t: common_vendor.p({
          title: "员工账号"
        }),
        v: dialogVisible.value
      }, dialogVisible.value ? {
        w: form.cleaningName,
        x: common_vendor.o(($event) => form.cleaningName = $event.detail.value, "47"),
        y: form.userName,
        z: common_vendor.o(($event) => form.userName = $event.detail.value, "71"),
        A: form.sex === "1" ? 1 : "",
        B: common_vendor.o(($event) => form.sex = "1", "b9"),
        C: form.sex === "2" ? 1 : "",
        D: common_vendor.o(($event) => form.sex = "2", "a1"),
        E: form.password,
        F: common_vendor.o(($event) => form.password = $event.detail.value, "d9"),
        G: form.status === "1" ? 1 : "",
        H: common_vendor.o(($event) => form.status = "1", "07"),
        I: form.status === "2" ? 1 : "",
        J: common_vendor.o(($event) => form.status = "2", "37"),
        K: common_vendor.unref(collabStore).saving,
        L: common_vendor.o(closeDialog, "f1"),
        M: common_vendor.unref(collabStore).saving,
        N: common_vendor.o(saveStaff, "cb"),
        O: common_vendor.p({
          title: editingStaffId.value ? "编辑员工" : "新增员工"
        })
      } : {}), {
        P: common_vendor.p({
          title: "员工协同",
          subtitle: "员工账号、筛选、编辑和协同入口统一跟随当前门店"
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-3ae45254"]]);
wx.createPage(MiniProgramPage);
