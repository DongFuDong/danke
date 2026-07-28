"use strict";
const common_vendor = require("../../common/vendor.js");
const constants_userContent = require("../../constants/userContent.js");
const utils_appRoutes = require("../../utils/appRoutes.js");
const utils_navigation = require("../../utils/navigation.js");
const utils_telemetry = require("../../utils/telemetry.js");
if (!Math) {
  (PageSectionCard + AppPageShell)();
}
const AppPageShell = () => "../../components/app/AppPageShell.js";
const PageSectionCard = () => "../../components/PageSectionCard.js";
const _sfc_main = /* @__PURE__ */ common_vendor.defineComponent({
  __name: "index",
  setup(__props) {
    common_vendor.onMounted(() => {
      utils_telemetry.trackEvent("page_view", {
        pageRoute: utils_appRoutes.USER_APP_ROUTES.media
      });
    });
    return (_ctx, _cache) => {
      return {
        a: common_vendor.p({
          title: "模块说明",
          description: "当前用户端仅保留与订单关联的分享访客能力。"
        }),
        b: common_vendor.f(common_vendor.unref(constants_userContent.MEDIA_ENTRY_CARDS), (item, k0, i0) => {
          return {
            a: common_vendor.t(item.title),
            b: common_vendor.t(item.badge),
            c: common_vendor.t(item.description),
            d: item.key,
            e: common_vendor.o(($event) => common_vendor.unref(utils_navigation.navigateTo)(item.route), item.key)
          };
        }),
        c: common_vendor.p({
          title: "页面入口",
          description: "统一收口分享访客相关入口，便于后续继续扩展。"
        }),
        d: common_vendor.p({
          title: "分享访客",
          subtitle: "当前媒体与增值服务模块只保留分享访客入口。"
        })
      };
    };
  }
});
const MiniProgramPage = /* @__PURE__ */ common_vendor._export_sfc(_sfc_main, [["__scopeId", "data-v-399f129e"]]);
wx.createPage(MiniProgramPage);
