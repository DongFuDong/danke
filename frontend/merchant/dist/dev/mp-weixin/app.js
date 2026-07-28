"use strict";
Object.defineProperty(exports, Symbol.toStringTag, { value: "Module" });
const common_vendor = require("./common/vendor.js");
const stores_index = require("./stores/index.js");
const stores_bootstrap = require("./stores/bootstrap.js");
if (!Math) {
  "./pages/auth/login.js";
  "./pages/home/index.js";
  "./pages/board/index.js";
  "./pages/board/detail.js";
  "./pages/order/index.js";
  "./pages/order/detail.js";
  "./pages/me/index.js";
  "./pages/store/switch.js";
  "./pages/store/index.js";
  "./pages/store/profile.js";
  "./pages/store/business.js";
  "./pages/store/rooms.js";
  "./pages/store/pricing.js";
  "./pages/wallet/index.js";
  "./pages/wallet/withdraw.js";
  "./pages/wallet/ledger.js";
  "./pages/wallet/withdraw-records.js";
  "./pages/cleaning/index.js";
  "./pages/cleaning/detail.js";
  "./pages/device/index.js";
  "./pages/device/public.js";
  "./pages/device/video.js";
  "./pages/device/access.js";
  "./pages/device/room-debug.js";
  "./pages/device/projector-remote.js";
  "./pages/device/monitor-view.js";
  "./pages/statistic/index.js";
  "./pages/statistic/orders.js";
  "./pages/statistic/store-ranking.js";
  "./pages/collab/staff.js";
  "./pages/collab/visitors.js";
  "./pages/collab/visitor-detail.js";
  "./pages/collab/reminders.js";
}
const _sfc_main = {
  onLaunch() {
    console.log("supereggshell merchant app launched");
  }
};
function createApp() {
  const app = common_vendor.createSSRApp(_sfc_main);
  app.use(stores_index.pinia);
  void stores_bootstrap.bootstrapMerchantApp(stores_index.pinia);
  return {
    app
  };
}
createApp().app.mount("#app");
exports.createApp = createApp;
