"use strict";const t=require("./http.js"),e={getCurrentContext:(e={})=>t.http.get("/me/context",e)};exports.accountApi=e;
