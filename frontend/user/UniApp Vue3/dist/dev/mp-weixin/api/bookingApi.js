"use strict";
const api_compat_bookingCompat = require("./compat/bookingCompat.js");
const api_http = require("./http.js");
const api_priceApi = require("./priceApi.js");
const api_roomApi = require("./roomApi.js");
const BOOKING_SHARE_CONTEXT_STORAGE_KEY = "supereggshell-booking-share-context";
const SHARE_TOKEN_HEADER = "X-Share-Token";
const READONLY_SHARE_ERROR_CODE = 46051;
function getUniRuntime() {
  return globalThis.uni;
}
function isRecord(payload) {
  return typeof payload === "object" && payload !== null;
}
function readStorage(key) {
  const uniRuntime = getUniRuntime();
  if (uniRuntime == null ? void 0 : uniRuntime.getStorageSync) {
    try {
      return uniRuntime.getStorageSync(key);
    } catch (error) {
      console.warn(`Failed to read "${key}" from UniApp storage.`, error);
    }
  }
  if (typeof globalThis.localStorage !== "undefined") {
    try {
      return globalThis.localStorage.getItem(key);
    } catch (error) {
      console.warn(`Failed to read "${key}" from localStorage.`, error);
    }
  }
  return null;
}
function writeStorage(key, value) {
  const uniRuntime = getUniRuntime();
  if (uniRuntime == null ? void 0 : uniRuntime.setStorageSync) {
    try {
      uniRuntime.setStorageSync(key, value);
      return;
    } catch (error) {
      console.warn(`Failed to write "${key}" into UniApp storage.`, error);
    }
  }
  if (typeof globalThis.localStorage !== "undefined") {
    try {
      const normalized = typeof value === "string" ? value : JSON.stringify(value);
      globalThis.localStorage.setItem(key, normalized);
    } catch (error) {
      console.warn(`Failed to write "${key}" into localStorage.`, error);
    }
  }
}
function removeStorage(key) {
  const uniRuntime = getUniRuntime();
  if (uniRuntime == null ? void 0 : uniRuntime.removeStorageSync) {
    try {
      uniRuntime.removeStorageSync(key);
      return;
    } catch (error) {
      console.warn(`Failed to remove "${key}" from UniApp storage.`, error);
    }
  }
  if (typeof globalThis.localStorage !== "undefined") {
    try {
      globalThis.localStorage.removeItem(key);
    } catch (error) {
      console.warn(`Failed to remove "${key}" from localStorage.`, error);
    }
  }
}
function readString(...values) {
  for (const value of values) {
    if (typeof value === "string" && value.trim() !== "") {
      return value.trim();
    }
  }
  return "";
}
function readNullableString(...values) {
  const value = readString(...values);
  return value === "" ? null : value;
}
function readNumber(...values) {
  for (const value of values) {
    if (typeof value === "number" && Number.isFinite(value)) {
      return value;
    }
    if (typeof value === "string" && value.trim() !== "") {
      const numeric = Number(value);
      if (Number.isFinite(numeric)) {
        return numeric;
      }
    }
  }
  return 0;
}
function readReservationNoFromPayload(payload) {
  if (!isRecord(payload)) {
    return null;
  }
  return readNullableString(
    payload.reservation_no,
    payload.reservationNo,
    isRecord(payload.reservation) ? payload.reservation.reservation_no : null,
    isRecord(payload.reservation) ? payload.reservation.reservationNo : null,
    isRecord(payload.detail) && isRecord(payload.detail.reservation) ? payload.detail.reservation.reservation_no : null,
    isRecord(payload.detail) && isRecord(payload.detail.reservation) ? payload.detail.reservation.reservationNo : null
  );
}
function toShareContext(payload) {
  if (!isRecord(payload)) {
    return null;
  }
  const shareToken = readString(payload.shareToken, payload.share_token);
  if (!shareToken) {
    return null;
  }
  return {
    shareToken,
    shareCode: readNullableString(payload.shareCode, payload.share_code),
    reservationNo: readReservationNoFromPayload(payload),
    resourceType: readString(payload.resourceType, payload.resource_type) || "booking",
    readonly: payload.readonly !== false
  };
}
function mergeShareSummary(detail, shareLink) {
  if (!shareLink) {
    return detail;
  }
  return {
    ...detail,
    share_summary: {
      ...detail.share_summary,
      readonly: shareLink.readonly || detail.share_summary.readonly,
      shareCode: shareLink.shareCode ?? detail.share_summary.shareCode ?? null,
      share_code: shareLink.share_code ?? detail.share_summary.share_code ?? null,
      shareToken: shareLink.shareToken ?? detail.share_summary.shareToken ?? null,
      share_token: shareLink.share_token ?? detail.share_summary.share_token ?? null,
      sharePath: shareLink.sharePath ?? detail.share_summary.sharePath ?? null,
      share_path: shareLink.share_path ?? detail.share_summary.share_path ?? null
    }
  };
}
function paymentIntentPayload(resourceType, resourceNo, payload = {}) {
  const adapted = api_compat_bookingCompat.adaptLegacyBookingPaymentPayload(payload);
  return {
    scene: resourceType === "booking_renewal" ? "reservation_renewal" : "reservation",
    resource_type: resourceType,
    resource_no: resourceNo,
    channel: adapted.channel,
    payer_id: adapted.payer_id,
    wallet_amount: adapted.wallet_amount,
    member_card_id: adapted.member_card_id,
    card_id: adapted.card_id
  };
}
function resolveShareToken(options = {}, reservationNo) {
  const explicitToken = readNullableString(options.shareToken);
  if (explicitToken) {
    return explicitToken;
  }
  const shareContext = readBookingShareContext();
  if (!(shareContext == null ? void 0 : shareContext.shareToken)) {
    return null;
  }
  if (reservationNo && shareContext.reservationNo && String(shareContext.reservationNo) !== String(reservationNo)) {
    return null;
  }
  return shareContext.shareToken;
}
function withShareToken(options = {}, reservationNo) {
  const shareToken = resolveShareToken(options, reservationNo);
  if (!shareToken) {
    return {
      ...options
    };
  }
  return {
    ...options,
    headers: {
      ...options.headers || {},
      [SHARE_TOKEN_HEADER]: shareToken
    }
  };
}
function assertWritable(methodName, reservationNo, options = {}) {
  const explicitToken = readNullableString(options.shareToken);
  const shareContext = readBookingShareContext();
  const storedToken = (shareContext == null ? void 0 : shareContext.shareToken) || null;
  const matchesReservation = !reservationNo || !(shareContext == null ? void 0 : shareContext.reservationNo) || String(shareContext.reservationNo) === String(reservationNo);
  if (!explicitToken && !(storedToken && matchesReservation)) {
    return;
  }
  throw new api_http.ApiError("Shared booking access is read-only.", {
    code: READONLY_SHARE_ERROR_CODE,
    kind: "BUSINESS",
    payload: {
      readonly: true,
      method: methodName,
      reservation_no: reservationNo || null,
      share_token: explicitToken || storedToken || null
    }
  });
}
function readBookingShareContext() {
  const payload = readStorage(BOOKING_SHARE_CONTEXT_STORAGE_KEY);
  if (typeof payload === "string" && payload.trim() !== "") {
    try {
      return toShareContext(JSON.parse(payload));
    } catch {
      return null;
    }
  }
  return toShareContext(payload);
}
function saveBookingShareContext(context) {
  if (!(context == null ? void 0 : context.shareToken)) {
    clearBookingShareContext();
    return null;
  }
  writeStorage(BOOKING_SHARE_CONTEXT_STORAGE_KEY, context);
  return context;
}
function clearBookingShareContext() {
  removeStorage(BOOKING_SHARE_CONTEXT_STORAGE_KEY);
}
function persistShareContext(shareLink, detail, options = {}) {
  if (options.persistShareToken === false) {
    return;
  }
  const detailShareToken = (detail == null ? void 0 : detail.share_summary.shareToken) ?? (detail == null ? void 0 : detail.share_summary.share_token) ?? null;
  const shareToken = (shareLink == null ? void 0 : shareLink.shareToken) ?? (shareLink == null ? void 0 : shareLink.share_token) ?? detailShareToken ?? null;
  if (!shareToken) {
    return;
  }
  saveBookingShareContext({
    shareToken,
    shareCode: (shareLink == null ? void 0 : shareLink.shareCode) ?? (shareLink == null ? void 0 : shareLink.share_code) ?? (detail == null ? void 0 : detail.share_summary.shareCode) ?? (detail == null ? void 0 : detail.share_summary.share_code) ?? null,
    reservationNo: (shareLink == null ? void 0 : shareLink.reservationNo) ?? (shareLink == null ? void 0 : shareLink.reservation_no) ?? (detail == null ? void 0 : detail.reservation.reservationNo) ?? (detail == null ? void 0 : detail.reservation.reservation_no) ?? null,
    resourceType: (detail == null ? void 0 : detail.resource_type) ?? "booking",
    readonly: (shareLink == null ? void 0 : shareLink.readonly) ?? (detail == null ? void 0 : detail.share_summary.readonly) ?? true
  });
}
const bookingApi = {
  getBookableRooms(storeId, query = {}, options = {}) {
    return api_roomApi.roomApi.list(storeId, query, options).then(api_compat_bookingCompat.normalizeBookingRoomCardList);
  },
  getRoomAvailableSlots(roomId, query = {}, options = {}) {
    const normalizedQuery = api_compat_bookingCompat.adaptLegacyRoomAvailableSlotQuery(query);
    return api_roomApi.roomApi.reservationSlots(roomId, normalizedQuery, options).then((payload) => api_compat_bookingCompat.normalizeBookingSlotCalendar(payload, normalizedQuery));
  },
  previewBookingPrice(roomId, query = {}, options = {}) {
    return api_priceApi.priceApi.preview(roomId, query, options).then(api_compat_bookingCompat.normalizeBookingPricePreview);
  },
  createBooking(payload = {}, options = {}) {
    assertWritable("createBooking", void 0, options);
    return api_http.http.post("/reservations", api_compat_bookingCompat.adaptLegacyBookingCreatePayload(payload), options).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  createBookingPayment(reservationNo, payload = {}, options = {}) {
    assertWritable("createBookingPayment", reservationNo, options);
    return api_http.http.post("/payments", paymentIntentPayload("booking", reservationNo, payload), options).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  getBookingList(query = {}, options = {}) {
    const normalizedQuery = {
      ...api_compat_bookingCompat.adaptLegacyBookingListQuery(query),
      ...options.query || {}
    };
    return api_http.http.get("/reservations", {
      ...options,
      query: normalizedQuery
    }).then(api_compat_bookingCompat.normalizeBookingReservationList);
  },
  getBookingDetail(reservationNo, options = {}) {
    const requestOptions = withShareToken(options, reservationNo);
    const activeShareToken = resolveShareToken(requestOptions, reservationNo);
    return api_http.http.get(`/reservations/${encodeURIComponent(reservationNo)}`, requestOptions).then((payload) => {
      const detail = api_compat_bookingCompat.normalizeBookingDetailEnvelope(payload);
      const responseShareLink = api_compat_bookingCompat.normalizeBookingShareLink(payload);
      const effectiveShareLink = activeShareToken && !responseShareLink.shareToken && !responseShareLink.share_token ? {
        ...responseShareLink,
        shareToken: activeShareToken,
        share_token: activeShareToken,
        reservationNo: responseShareLink.reservationNo ?? responseShareLink.reservation_no ?? reservationNo,
        reservation_no: responseShareLink.reservation_no ?? responseShareLink.reservationNo ?? reservationNo,
        readonly: true
      } : responseShareLink;
      persistShareContext(effectiveShareLink, detail, requestOptions);
      return mergeShareSummary(detail, effectiveShareLink);
    });
  },
  startBooking(reservationNo, payload = {}, options = {}) {
    assertWritable("startBooking", reservationNo, options);
    return api_http.http.post(`/reservations/${encodeURIComponent(reservationNo)}/start`, payload, options).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  cancelBooking(reservationNo, payload = {}, options = {}) {
    assertWritable("cancelBooking", reservationNo, options);
    return api_http.http.post(`/reservations/${encodeURIComponent(reservationNo)}/cancel`, payload, options).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  previewBookingReschedule(reservationNo, payload = {}, options = {}) {
    return api_http.http.post(
      `/reservations/${encodeURIComponent(reservationNo)}/reschedule-previews`,
      api_compat_bookingCompat.adaptLegacyBookingReschedulePayload(payload),
      options
    ).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  confirmBookingReschedule(reservationNo, payload = {}, options = {}) {
    assertWritable("confirmBookingReschedule", reservationNo, options);
    return api_http.http.post(
      `/reservations/${encodeURIComponent(reservationNo)}/reschedules`,
      api_compat_bookingCompat.adaptLegacyBookingReschedulePayload(payload),
      options
    ).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  previewBookingRenew(reservationNo, payload = {}, options = {}) {
    return api_http.http.post(
      `/reservations/${encodeURIComponent(reservationNo)}/renew-previews`,
      api_compat_bookingCompat.adaptLegacyBookingRenewalPayload(payload),
      options
    ).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  createBookingRenewal(reservationNo, payload = {}, options = {}) {
    assertWritable("createBookingRenewal", reservationNo, options);
    return api_http.http.post(
      `/reservations/${encodeURIComponent(reservationNo)}/renewals`,
      api_compat_bookingCompat.adaptLegacyBookingRenewalPayload(payload),
      options
    ).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  createBookingRenewalPayment(reservationNo, payload = {}, options = {}) {
    assertWritable("createBookingRenewalPayment", reservationNo, options);
    return api_http.http.post("/payments", paymentIntentPayload("booking_renewal", reservationNo, payload), options).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  createBookingShareLink(reservationNo, payload = {}, options = {}) {
    assertWritable("createBookingShareLink", reservationNo, options);
    const body = {
      ...api_compat_bookingCompat.adaptLegacyBookingSharePayload(payload),
      expire_hours: readNumber(payload.expire_hours, payload.expireHours) || void 0
    };
    return api_http.http.post(
      `/reservations/${encodeURIComponent(reservationNo)}/share-links`,
      body,
      options
    ).then((response) => {
      const action = api_compat_bookingCompat.normalizeBookingActionResponse(response);
      const shareLink = api_compat_bookingCompat.normalizeBookingShareLink(response);
      if (shareLink.shareCode || shareLink.share_code || shareLink.shareToken || shareLink.share_token) {
        action.shareLink = shareLink;
      }
      return action;
    });
  },
  getBookingShareVisitors(reservationNo, options = {}) {
    return api_http.http.get(
      `/reservations/${encodeURIComponent(reservationNo)}/share-visitors`,
      withShareToken(options, reservationNo)
    ).then(api_compat_bookingCompat.normalizeBookingShareVisitorList);
  },
  removeBookingShareVisitor(reservationNo, visitorId, options = {}) {
    assertWritable("removeBookingShareVisitor", reservationNo, options);
    return api_http.http.delete(
      `/reservations/${encodeURIComponent(reservationNo)}/share-visitors/${encodeURIComponent(String(visitorId))}`,
      options
    ).then(api_compat_bookingCompat.normalizeBookingActionResponse);
  },
  cancelBookingShareLink(reservationNo, options = {}) {
    assertWritable("cancelBookingShareLink", reservationNo, options);
    return api_http.http.delete(`/reservations/${encodeURIComponent(reservationNo)}/share-links`, options).then((response) => {
      const action = api_compat_bookingCompat.normalizeBookingActionResponse(response);
      const shareContext = readBookingShareContext();
      if (!(shareContext == null ? void 0 : shareContext.reservationNo) || String(shareContext.reservationNo) === String(reservationNo)) {
        clearBookingShareContext();
      }
      return action;
    });
  },
  async visitBookingShareLink(payload = {}, options = {}) {
    const visitPayload = api_compat_bookingCompat.adaptLegacyBookingShareVisitPayload(payload);
    const response = await api_http.http.post("/reservation-share-visits", visitPayload, options);
    const action = api_compat_bookingCompat.normalizeBookingActionResponse(response);
    const shareLink = api_compat_bookingCompat.normalizeBookingShareLink(response);
    let detail = action.detail || null;
    if (shareLink.shareToken && shareLink.shareToken !== "") {
      const detailReservationNo = shareLink.reservationNo ?? shareLink.reservation_no ?? readNullableString(payload.reservation_no, payload.reservationNo) ?? readReservationNoFromPayload(response);
      if (detailReservationNo) {
        detail = await bookingApi.getBookingDetail(detailReservationNo, {
          ...options,
          shareToken: shareLink.shareToken,
          persistShareToken: true
        });
      } else if (detail) {
        detail = mergeShareSummary(detail, shareLink);
      }
    }
    persistShareContext(shareLink, detail, options);
    return {
      ...action,
      shareLink,
      detail,
      reservation: (detail == null ? void 0 : detail.reservation) ?? action.reservation
    };
  }
};
exports.bookingApi = bookingApi;
