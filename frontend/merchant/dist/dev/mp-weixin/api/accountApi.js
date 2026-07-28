"use strict";
const api_http = require("./http.js");
const accountApi = {
  getCurrentContext(options = {}) {
    return api_http.http.get("/me/context", options);
  }
};
exports.accountApi = accountApi;
