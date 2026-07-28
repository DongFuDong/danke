"use strict";
const common_vendor = require("../common/vendor.js");
const api_profileApi = require("../api/profileApi.js");
const api_walletApi = require("../api/walletApi.js");
const api_benefitApi = require("../api/benefitApi.js");
const api_pointsApi = require("../api/pointsApi.js");
const types_userViews = require("../types/userViews.js");
function createDefaultSummary() {
  return {
    nickname: "未登录用户",
    avatar: "",
    couponCount: 0,
    points: 0,
    balanceText: "¥0.00",
    levelName: "普通会员",
    memberCardCount: 0
  };
}
const useMemberAssetStore = common_vendor.defineStore("user-member-asset", {
  state: () => ({
    summary: createDefaultSummary(),
    signInStreakDays: 0,
    walletBalance: 0,
    memberCardCount: 0,
    loaded: false
  }),
  actions: {
    applyProfile(profile) {
      this.summary = types_userViews.toMemberAssetCard(profile, {
        balance: this.walletBalance,
        memberCardCount: this.memberCardCount
      });
      this.loaded = true;
    },
    async refresh() {
      const [profile, wallet, points, memberCards] = await Promise.all([
        api_profileApi.profileApi.getProfile(),
        api_walletApi.walletApi.getWalletSummary().catch(() => null),
        api_pointsApi.pointsApi.getPointsAccount().catch(() => null),
        api_benefitApi.benefitApi.listMemberCards({
          page_size: 20,
          status: "ACTIVE"
        }).catch(() => ({ items: [] }))
      ]);
      this.walletBalance = (wallet == null ? void 0 : wallet.balance) ?? 0;
      this.memberCardCount = memberCards.items.length;
      const summary = types_userViews.toMemberAssetCard(profile, {
        balance: this.walletBalance,
        memberCardCount: this.memberCardCount
      });
      if (points) {
        summary.points = points.points;
        this.signInStreakDays = points.signInStreakDays;
      }
      this.summary = summary;
      this.loaded = true;
      return summary;
    },
    reset() {
      this.summary = createDefaultSummary();
      this.signInStreakDays = 0;
      this.walletBalance = 0;
      this.memberCardCount = 0;
      this.loaded = false;
    }
  }
});
exports.useMemberAssetStore = useMemberAssetStore;
