"use strict";
const common_vendor = require("../../common/vendor.js");
require("../../stores/index.js");
const hooks_useCurrentStoreContext = require("../../hooks/useCurrentStoreContext.js");
const hooks_usePermissionAccess = require("../../hooks/usePermissionAccess.js");
const utils_navigation = require("../../utils/navigation.js");
const stores_collabState = require("../../stores/collabState.js");
if (!Math) {
  (PermissionEmptyState + SectionCard + MerchantPageShell)();
}
const MerchantPageShell = () => "../../components/app/MerchantPageShell.js";
const PermissionEmptyState = () => "../../components/PermissionEmptyState.js";
const SectionCard = () => "../../components/SectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "visitor-detail",
  setup(__props) {
    const collabStore = stores_collabState.useCollabStateStore();
    const { currentStoreSummary } = hooks_useCurrentStoreContext.useCurrentStoreContext();
    const { hasPagePermission, hasActionPermission } = hooks_usePermissionAccess.usePermissionAccess();
    const visitorId = common_vendor.ref("");
    const pageMode = common_vendor.ref("edit");
    const form = common_vendor.reactive({
      name: "",
      mobile: "",
      note: ""
    });
    const canEditVisitors = common_vendor.computed(() => hasActionPermission("visitor.update") || hasActionPermission("member.update"));
    const isCreateMode = common_vendor.computed(() => pageMode.value === "create");
    const pageTitle = common_vendor.computed(() => isCreateMode.value ? "新增访客" : "访客详情");
    const pageSubtitle = common_vendor.computed(() => isCreateMode.value ? "新增私域访客后可返回列表继续维护" : "访客维护、访问日志和管理员设置统一落在协同域");
    const hasMoreLogs = common_vendor.computed(() => {
      const totalPages = Number(collabStore.visitorLogMeta.total_pages || 0);
      if (!totalPages) {
        return false;
      }
      return collabStore.visitorLogPage < totalPages;
    });
    const visitor = common_vendor.computed(() => {
      if (isCreateMode.value) {
        return null;
      }
      return collabStore.selectedVisitor || collabStore.visitorCards.find((item) => item.id === visitorId.value) || null;
    });
    const statusSummaryRows = common_vendor.computed(() => {
      var _a, _b, _c, _d;
      return [
        { label: "门禁", value: ((_a = visitor.value) == null ? void 0 : _a.doorName) || "-" },
        { label: "最近到店", value: ((_b = visitor.value) == null ? void 0 : _b.lastVisitAt) || "-" },
        { label: "管理员", value: ((_c = visitor.value) == null ? void 0 : _c.isAdmin) ? "是" : "否" },
        { label: "到店提醒", value: ((_d = visitor.value) == null ? void 0 : _d.isVisitPrompt) ? "已开启" : "已关闭" }
      ];
    });
    const visitorStatusText = common_vendor.computed(() => {
      var _a, _b, _c;
      if (isCreateMode.value) {
        return "新建访客默认加入当前门店，后续可在列表页继续维护状态。";
      }
      return [
        ((_a = visitor.value) == null ? void 0 : _a.adminStatusText) || "普通访客",
        ((_b = visitor.value) == null ? void 0 : _b.isBlacklist) ? "黑名单" : "正常访客",
        ((_c = visitor.value) == null ? void 0 : _c.isVisitPrompt) ? "到店提醒已开启" : "到店提醒已关闭"
      ].join(" / ");
    });
    function stopPullRefresh() {
      var _a;
      const runtime = globalThis.uni;
      (_a = runtime == null ? void 0 : runtime.stopPullDownRefresh) == null ? void 0 : _a.call(runtime);
    }
    function resetForm() {
      form.name = "";
      form.mobile = "";
      form.note = "";
    }
    function syncFormFromVisitor() {
      var _a, _b, _c;
      form.name = ((_a = visitor.value) == null ? void 0 : _a.name) || "";
      form.mobile = ((_b = visitor.value) == null ? void 0 : _b.mobile) || "";
      form.note = ((_c = visitor.value) == null ? void 0 : _c.note) || "";
    }
    async function refreshDetail(showSuccess = false) {
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        stopPullRefresh();
        return;
      }
      collabStore.setStoreId(storeId);
      try {
        if (isCreateMode.value || !visitorId.value) {
          collabStore.clearSelectedVisitorDetail();
          resetForm();
          if (showSuccess) {
            utils_navigation.showToast("访客表单已刷新");
          }
          return;
        }
        await collabStore.loadVisitorDetail(visitorId.value);
        syncFormFromVisitor();
        if (showSuccess) {
          utils_navigation.showToast("访客详情已刷新");
        }
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : isCreateMode.value ? "访客创建页加载失败" : "访客详情加载失败");
      } finally {
        stopPullRefresh();
      }
    }
    async function saveVisitor() {
      if (!canEditVisitors.value) {
        utils_navigation.showToast("当前账号没有修改访客权限");
        return;
      }
      const storeId = currentStoreSummary.value.storeId;
      if (!storeId) {
        utils_navigation.showToast("当前门店信息缺失");
        return;
      }
      if (!form.name.trim()) {
        utils_navigation.showToast("请输入访客姓名");
        return;
      }
      if (!form.mobile.trim()) {
        utils_navigation.showToast("请输入访客手机号");
        return;
      }
      try {
        if (isCreateMode.value) {
          await collabStore.saveVisitor({
            name: form.name.trim(),
            mobile: form.mobile.trim(),
            note: form.note.trim(),
            store_id: storeId
          });
          utils_navigation.showToast("访客已创建");
          utils_navigation.navigateBack();
          return;
        }
        await collabStore.updateVisitorRemark({
          id: visitorId.value || void 0,
          visitor_id: visitorId.value || void 0,
          name: form.name.trim(),
          mobile: form.mobile.trim(),
          note: form.note.trim(),
          store_id: storeId
        });
        await refreshDetail();
        utils_navigation.showToast("访客信息已保存");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "访客信息保存失败");
      }
    }
    async function saveVisitorName() {
      if (isCreateMode.value) {
        await saveVisitor();
        return;
      }
      if (!visitorId.value) {
        return;
      }
      if (!canEditVisitors.value) {
        utils_navigation.showToast("当前账号没有修改访客权限");
        return;
      }
      if (!form.name.trim()) {
        utils_navigation.showToast("请输入访客姓名");
        return;
      }
      try {
        await collabStore.updateVisitorRemark({
          visitor_id: visitorId.value,
          name: form.name.trim(),
          store_id: currentStoreSummary.value.storeId
        });
        await refreshDetail();
        utils_navigation.showToast("访客名称已更新");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "访客名称更新失败");
      }
    }
    async function toggleAdmin() {
      if (!visitor.value) {
        return;
      }
      if (!canEditVisitors.value) {
        utils_navigation.showToast("当前账号没有修改访客权限");
        return;
      }
      try {
        await collabStore.updateVisitorAdmin({
          visitor_id: visitor.value.id,
          is_admin: visitor.value.isAdmin ? 0 : 1,
          store_id: currentStoreSummary.value.storeId
        });
        await refreshDetail();
        utils_navigation.showToast("访客管理状态已更新");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "访客管理状态更新失败");
      }
    }
    async function toggleVisitorFlag(field) {
      if (!visitor.value) {
        return;
      }
      if (!canEditVisitors.value) {
        utils_navigation.showToast("当前账号没有修改访客权限");
        return;
      }
      try {
        await collabStore.saveVisitor({
          visitor_id: visitor.value.id,
          store_id: currentStoreSummary.value.storeId,
          isBlacklist: field === "isBlacklist" ? visitor.value.isBlacklist ? 0 : 1 : Number(visitor.value.isBlacklist),
          isVisitPrompt: field === "isVisitPrompt" ? visitor.value.isVisitPrompt ? 0 : 1 : Number(visitor.value.isVisitPrompt)
        });
        await refreshDetail();
        utils_navigation.showToast(field === "isBlacklist" ? "黑名单状态已更新" : "到店提醒状态已更新");
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "访客状态更新失败");
      }
    }
    async function loadMoreLogs() {
      if (!visitorId.value) {
        return;
      }
      try {
        await collabStore.loadMoreVisitorLogs(visitorId.value);
      } catch (error) {
        utils_navigation.showToast(error instanceof Error ? error.message : "更多访客日志加载失败");
      }
    }
    common_vendor.onLoad((query) => {
      const mode = typeof query.mode === "string" ? query.mode : "";
      pageMode.value = mode === "create" ? "create" : "edit";
      visitorId.value = typeof query.visitor_id === "string" ? query.visitor_id : "";
      if (pageMode.value === "create") {
        collabStore.clearSelectedVisitorDetail();
        resetForm();
      }
    });
    common_vendor.onShow(() => {
      void refreshDetail();
    });
    common_vendor.onPullDownRefresh(() => {
      void refreshDetail(true);
    });
    common_vendor.onReachBottom(() => {
      if (isCreateMode.value || !hasMoreLogs.value || collabStore.loadingMoreVisitorLogs) {
        return;
      }
      void loadMoreLogs();
    });
    return (_ctx, _cache) => {
      var _a, _b, _c, _d, _e;
      return common_vendor.e({
        a: !common_vendor.unref(hasPagePermission)("page.member")
      }, !common_vendor.unref(hasPagePermission)("page.member") ? {
        b: common_vendor.p({
          title: "无法访问访客详情",
          description: "当前账号没有查看访客详情页面的权限。"
        })
      } : !canEditVisitors.value && isCreateMode.value ? {
        d: common_vendor.p({
          title: "无法新增访客",
          description: "当前账号没有创建或编辑访客的权限。"
        })
      } : common_vendor.e({
        e: (_a = visitor.value) == null ? void 0 : _a.recognitionPhoto
      }, ((_b = visitor.value) == null ? void 0 : _b.recognitionPhoto) ? {
        f: visitor.value.recognitionPhoto
      } : {}, {
        g: form.name,
        h: common_vendor.o(($event) => form.name = $event.detail.value, "a3"),
        i: common_vendor.t(isCreateMode.value ? "保存信息" : "更新名称"),
        j: common_vendor.unref(collabStore).saving || !canEditVisitors.value,
        k: common_vendor.o(saveVisitorName, "c8"),
        l: form.mobile,
        m: common_vendor.o(($event) => form.mobile = $event.detail.value, "42"),
        n: form.note,
        o: common_vendor.o(($event) => form.note = $event.detail.value, "e4"),
        p: common_vendor.t(isCreateMode.value ? "创建访客" : "保存访客"),
        q: common_vendor.unref(collabStore).saving || !canEditVisitors.value,
        r: common_vendor.o(saveVisitor, "4f"),
        s: !isCreateMode.value
      }, !isCreateMode.value ? {
        t: common_vendor.t(((_c = visitor.value) == null ? void 0 : _c.isAdmin) ? "设为普通访客" : "设为管理员"),
        v: common_vendor.unref(collabStore).saving || !canEditVisitors.value,
        w: common_vendor.o(toggleAdmin, "b4")
      } : {}, {
        x: isCreateMode.value ? 1 : "",
        y: common_vendor.p({
          title: isCreateMode.value ? "访客信息" : "访客信息",
          subtitle: isCreateMode.value ? "创建后会自动返回访客列表" : void 0
        }),
        z: !isCreateMode.value
      }, !isCreateMode.value ? {
        A: common_vendor.f(statusSummaryRows.value, (item, k0, i0) => {
          return {
            a: common_vendor.t(item.label),
            b: common_vendor.t(item.value),
            c: item.label
          };
        }),
        B: common_vendor.t(((_d = visitor.value) == null ? void 0 : _d.isBlacklist) ? "移出黑名单" : "加入黑名单"),
        C: common_vendor.unref(collabStore).saving || !canEditVisitors.value,
        D: common_vendor.o(($event) => toggleVisitorFlag("isBlacklist"), "15"),
        E: common_vendor.t(((_e = visitor.value) == null ? void 0 : _e.isVisitPrompt) ? "关闭到店提醒" : "开启到店提醒"),
        F: common_vendor.unref(collabStore).saving || !canEditVisitors.value,
        G: common_vendor.o(($event) => toggleVisitorFlag("isVisitPrompt"), "db"),
        H: common_vendor.p({
          title: "访客状态",
          subtitle: visitorStatusText.value
        })
      } : {}, {
        I: !isCreateMode.value
      }, !isCreateMode.value ? common_vendor.e({
        J: common_vendor.unref(collabStore).visitorLogs.length === 0
      }, common_vendor.unref(collabStore).visitorLogs.length === 0 ? {} : {
        K: common_vendor.f(common_vendor.unref(collabStore).visitorLogs, (item, k0, i0) => {
          return common_vendor.e({
            a: common_vendor.t(item.visitorName),
            b: common_vendor.t(item.occurredAt),
            c: item.recognitionPhoto
          }, item.recognitionPhoto ? {
            d: item.recognitionPhoto
          } : {}, {
            e: common_vendor.t(item.doorName || "-"),
            f: common_vendor.t(item.note || "无备注"),
            g: common_vendor.t(item.isBlacklist ? "黑名单" : "正常访客"),
            h: common_vendor.t(item.isVisitPrompt ? "到店提醒开启" : "到店提醒关闭"),
            i: item.key
          });
        }),
        L: common_vendor.t(common_vendor.unref(collabStore).loadingMoreVisitorLogs ? "加载中..." : hasMoreLogs.value ? "加载更多日志" : "没有更多日志了"),
        M: !hasMoreLogs.value || common_vendor.unref(collabStore).loadingMoreVisitorLogs,
        N: common_vendor.o(loadMoreLogs, "c9")
      }, {
        O: common_vendor.p({
          title: "访客日志"
        })
      }) : {}), {
        c: !canEditVisitors.value && isCreateMode.value,
        P: common_vendor.p({
          title: pageTitle.value,
          subtitle: pageSubtitle.value
        })
      });
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-03a93b69"]]);
wx.createPage(MiniProgramPage);
