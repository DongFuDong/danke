"use strict";
Object.defineProperty(exports, Symbol.toStringTag, { value: "Module" });
const common_vendor = require("./common/vendor.js");
const stores_index = require("./stores/index.js");
const stores_bootstrap = require("./stores/bootstrap.js");
if (!Math) {
  "./pages/home/index.js";
  "./pages/store/index.js";
  "./pages/store/detail.js";
  "./pages/order/index.js";
  "./pages/order/detail.js";
  "./pages/order/renewal.js";
  "./pages/me/index.js";
  "./pages/me/profile.js";
  "./pages/me/coupons.js";
  "./pages/me/member-cards.js";
  "./pages/me/wallet-flows.js";
  "./pages/me/points-flows.js";
  "./pages/me/recharge.js";
  "./pages/me/recharge-orders.js";
  "./pages/me/benefit-orders.js";
  "./pages/auth/login.js";
  "./pages/booking/index.js";
  "./pages/booking/confirm.js";
  "./pages/booking/result.js";
  "./pages/content/index.js";
  "./pages/content/article.js";
  "./pages/content/activity.js";
  "./pages/content/faq.js";
  "./pages/content/messages.js";
  "./pages/media/index.js";
  "./pages/media/share-visitors.js";
}
const _sfc_main = {
  onLaunch() {
    console.log("supereggshell user app launched");
  }
};
function createApp() {
  const app = common_vendor.createSSRApp(_sfc_main);
  app.use(stores_index.pinia);
  void stores_bootstrap.bootstrapUserApp(stores_index.pinia);
  return {
    app
  };
}
createApp().app.mount("#app");
exports.createApp = createApp;
