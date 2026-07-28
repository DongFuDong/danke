"use strict";
const api_http = require("./http.js");
const merchantReservationApi = {
  cancelReservation(prebookIdOrReservationNo, payload = {}, options = {}) {
    const normalizedPayload = {
      ...payload
    };
    if (typeof prebookIdOrReservationNo === "number" || /^\d+$/.test(String(prebookIdOrReservationNo))) {
      normalizedPayload.p_id = payload.p_id ?? payload.prebook_id ?? prebookIdOrReservationNo;
      normalizedPayload.prebook_id = payload.prebook_id ?? prebookIdOrReservationNo;
    } else {
      normalizedPayload.reservation_no = payload.reservation_no ?? String(prebookIdOrReservationNo);
    }
    return api_http.http.post("/api/alliance/cancelPrebook", normalizedPayload, {
      ...options,
      successCodes: [0, 200],
      unwrapData: false
    });
  }
};
exports.merchantReservationApi = merchantReservationApi;
