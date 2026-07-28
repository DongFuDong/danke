"use strict";
const api_compat_memberCompat = require("./compat/memberCompat.js");
const api_http = require("./http.js");
function persistSession(session) {
  if (session.token || session.refreshToken || session.sessionId || session.userId || session.mobile || session.requires_bind_mobile || session.requiresBindMobile) {
    api_http.saveUserSession({
      ...session,
      token: session.token || "",
      refreshToken: session.refreshToken || "",
      requires_bind_mobile: session.requires_bind_mobile
    });
  }
  if (session.profile) {
    api_http.saveCachedUserProfile(session.profile);
  }
  return session;
}
const authApi = {
  wechatLogin(payload, options = {}) {
    return api_http.http.post("/auth/wechat-login", api_compat_memberCompat.adaptLegacyWechatLoginPayload(payload), {
      ...options,
      skipAuthFailureHandling: false
    }).then(api_compat_memberCompat.normalizeAuthSession).then(persistSession);
  },
  bindMobile(payload, options = {}) {
    return api_http.http.post("/auth/bind-mobile", api_compat_memberCompat.adaptLegacyBindMobilePayload(payload), {
      ...options,
      skipAuthFailureHandling: false
    }).then(api_compat_memberCompat.normalizeAuthSession).then(persistSession);
  },
  logout() {
    api_http.clearUserSession();
    api_http.clearCachedUserProfile();
  }
};
exports.authApi = authApi;
