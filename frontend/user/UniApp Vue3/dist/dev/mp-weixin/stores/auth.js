"use strict";
const common_vendor = require("../common/vendor.js");
const api_authApi = require("../api/authApi.js");
const api_profileApi = require("../api/profileApi.js");
const api_http = require("../api/http.js");
const useAuthStore = common_vendor.defineStore("user-auth", {
  state: () => ({
    session: null,
    profile: null,
    requiresBindMobile: false,
    initialized: false
  }),
  getters: {
    isLoggedIn: (state) => {
      var _a;
      return Boolean((_a = state.session) == null ? void 0 : _a.token);
    },
    token: (state) => {
      var _a;
      return typeof ((_a = state.session) == null ? void 0 : _a.token) === "string" ? state.session.token : "";
    }
  },
  actions: {
    hydrate() {
      const session = api_http.readUserSession();
      const profile = api_http.readCachedUserProfile();
      this.session = Object.keys(session).length > 0 ? session : null;
      this.profile = profile;
      this.requiresBindMobile = Boolean(session.requires_bind_mobile || session.requiresBindMobile || (profile == null ? void 0 : profile.requiresBindMobile));
      this.initialized = true;
    },
    applySession(session, profile = null) {
      var _a;
      this.session = session;
      this.profile = profile ?? this.profile;
      this.requiresBindMobile = Boolean(
        (session == null ? void 0 : session.requires_bind_mobile) || (session == null ? void 0 : session.requiresBindMobile) || ((_a = this.profile) == null ? void 0 : _a.requiresBindMobile)
      );
    },
    async refreshProfile() {
      const profile = await api_profileApi.profileApi.getProfile();
      this.profile = profile;
      this.requiresBindMobile = Boolean(profile.requiresBindMobile || profile.requires_bind_mobile);
      return profile;
    },
    async login(payload) {
      const session = await api_authApi.authApi.wechatLogin(payload);
      this.applySession(session, session.profile ?? null);
      return session;
    },
    async bindMobile(payload) {
      const session = await api_authApi.authApi.bindMobile(payload);
      this.applySession(session, session.profile ?? null);
      return session;
    },
    logout() {
      api_authApi.authApi.logout();
      api_http.clearUserSession();
      api_http.clearCachedUserProfile();
      this.session = null;
      this.profile = null;
      this.requiresBindMobile = false;
    }
  }
});
exports.useAuthStore = useAuthStore;
