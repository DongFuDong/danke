"use strict";
const api_compat_memberCompat = require("./compat/memberCompat.js");
const api_http = require("./http.js");
function persistProfile(profile) {
  api_http.saveCachedUserProfile(profile);
  return profile;
}
const profileApi = {
  getProfile(options = {}) {
    return api_http.http.get("/profile", options).then(api_compat_memberCompat.normalizeUserProfile).then(persistProfile);
  },
  updateProfile(payload, options = {}) {
    return api_http.http.put("/profile", api_compat_memberCompat.adaptLegacyProfileUpdatePayload(payload), options).then(api_compat_memberCompat.normalizeUserProfile).then(persistProfile);
  }
};
exports.profileApi = profileApi;
