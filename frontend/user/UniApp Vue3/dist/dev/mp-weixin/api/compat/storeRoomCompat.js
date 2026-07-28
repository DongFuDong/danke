"use strict";
function asRecord(payload) {
  return typeof payload === "object" && payload !== null ? payload : {};
}
function readArray(payload) {
  return Array.isArray(payload) ? payload : [];
}
function readString(...values) {
  for (const value of values) {
    if (typeof value === "string" && value.trim() !== "") {
      return value;
    }
  }
  return "";
}
function readStringLike(...values) {
  for (const value of values) {
    if (typeof value === "string" && value.trim() !== "") {
      return value;
    }
    if (typeof value === "number" && Number.isFinite(value)) {
      return String(value);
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
function readBoolean(...values) {
  for (const value of values) {
    if (value === true || value === false) {
      return value;
    }
    if (value === 1 || value === "1") {
      return true;
    }
    if (value === 0 || value === "0") {
      return false;
    }
  }
  return false;
}
function readId(...values) {
  for (const value of values) {
    if (typeof value === "number" && Number.isFinite(value)) {
      return value;
    }
    if (typeof value === "string" && value.trim() !== "") {
      return value;
    }
  }
  return null;
}
function normalizePagination(payload) {
  const record = asRecord(payload);
  const meta = asRecord(record.meta);
  const pagination = asRecord(record.pagination);
  const source = Object.keys(meta).length > 0 ? meta : pagination;
  return {
    current_page: readNumber(source.current_page, source.currentPage, source.page),
    page_size: readNumber(source.page_size, source.pageSize, source.limit),
    total: readNumber(source.total, source.count),
    total_pages: readNumber(source.total_pages, source.totalPages, source.last_page),
    next_cursor: readNullableString(source.next_cursor, source.nextCursor)
  };
}
function normalizeListPayload(payload, itemMapper) {
  if (Array.isArray(payload)) {
    return {
      items: payload.map((item) => itemMapper(item)),
      meta: {}
    };
  }
  const record = asRecord(payload);
  const itemsSource = readArray(record.items).length > 0 ? readArray(record.items) : readArray(record.list).length > 0 ? readArray(record.list) : readArray(record.data);
  return {
    items: itemsSource.map((item) => itemMapper(item)),
    meta: normalizePagination(record)
  };
}
function normalizeStringList(payload) {
  if (Array.isArray(payload)) {
    return payload.map((item) => readStringLike(item)).filter((item) => item !== "");
  }
  if (typeof payload === "string" && payload.trim() !== "") {
    return payload.split(",").map((item) => item.trim()).filter((item) => item !== "");
  }
  return [];
}
function normalizeAuthList(payload) {
  const record = asRecord(payload);
  if (Object.keys(record).length > 0) {
    return normalizeStringList(record.authList ?? record.auth_list ?? record.permissions);
  }
  return normalizeStringList(payload);
}
function normalizeStoreImage(payload) {
  const record = asRecord(payload);
  const url = readString(record.url, record.pic, record.image_url, record.imageUrl, record.path);
  return {
    ...record,
    id: readId(record.id),
    url,
    type: readString(record.type, record.image_type, record.imageType) || "gallery",
    sort: readNumber(record.sort, record.sort_no, record.sortNo),
    isCover: readBoolean(record.is_cover, record.isCover, record.cover)
  };
}
function normalizeStore(payload) {
  const record = asRecord(payload);
  const imageList = readArray(record.images).map(normalizeStoreImage);
  const pics = normalizeStringList(record.pics).length > 0 ? normalizeStringList(record.pics) : imageList.map((item) => item.url).filter((item) => item !== "");
  const mapPics = normalizeStringList(record.map_pics ?? record.mapPics);
  const storeName = readString(record.store_name, record.storeName, record.name) || "Store";
  const authList = normalizeAuthList(record);
  return {
    ...record,
    id: readId(record.id, record.store_id, record.storeId),
    storeId: readId(record.store_id, record.storeId, record.id),
    store_id: readId(record.store_id, record.storeId, record.id),
    storeName,
    store_name: storeName,
    address: readNullableString(record.address, record.addr),
    distance: readNumber(record.distance),
    distanceText: readNullableString(record.distance_text, record.distanceText),
    cover: readNullableString(record.cover, record.cover_url, record.coverUrl, pics[0]),
    pics,
    mapPics,
    wifiName: readNullableString(record.wifi_name, record.wifiName),
    wifiPassword: readNullableString(record.wifi_password, record.wifiPassword),
    businessStatus: readString(
      record.business_status,
      record.businessStatus,
      record.effective_status,
      record.effectiveStatus,
      record.status
    ) || "UNKNOWN",
    effectiveStatus: readNullableString(record.effective_status, record.effectiveStatus),
    manualStatus: readNullableString(record.manual_status, record.manualStatus),
    images: imageList,
    authList,
    legacy: {
      store_name: storeName,
      authList
    }
  };
}
function normalizeStoreList(payload) {
  return normalizeListPayload(payload, normalizeStore);
}
function normalizeRoomCategory(payload) {
  const record = asRecord(payload);
  const categoryName = readString(
    record.category_name,
    record.categoryName,
    record.cate_name,
    record.cateName,
    record.carport_cate_name,
    record.carportCateName,
    record.name
  ) || "Category";
  return {
    ...record,
    id: readId(record.id, record.category_id, record.categoryId, record.cate_id, record.cateId, record.carport_cate_id),
    categoryId: readId(record.category_id, record.categoryId, record.cate_id, record.cateId, record.carport_cate_id, record.id),
    category_id: readId(record.category_id, record.categoryId, record.cate_id, record.cateId, record.carport_cate_id, record.id),
    categoryName,
    category_name: categoryName,
    cateName: categoryName,
    cate_name: categoryName,
    roomType: readNullableString(record.room_type, record.roomType, record.type_name, record.typeName),
    roomCount: readNumber(record.room_count, record.roomCount, record.carport_num, record.carportNum, record.count),
    availableRoomCount: readNumber(record.available_room_count, record.availableRoomCount, record.free_num, record.freeNum),
    businessType: readNullableString(record.business_type, record.businessType)
  };
}
function normalizeRoomCategoryList(payload) {
  return normalizeListPayload(payload, normalizeRoomCategory);
}
function normalizePriceSegment(payload) {
  const record = asRecord(payload);
  return {
    ...record,
    id: readId(record.id),
    start: readString(record.start, record.start_at, record.startAt, record.begin),
    end: readString(record.end, record.end_at, record.endAt, record.stop),
    price: readNumber(record.price, record.sale_price, record.salePrice, record.current_price, record.currentPrice),
    originalPrice: readNumber(record.original_price, record.originalPrice, record.base_price, record.basePrice),
    depositAmount: readNumber(record.deposit_amount, record.depositAmount, record.yajin),
    minimumChargeAmount: readNumber(record.minimum_charge_amount, record.minimumChargeAmount, record.min_spend, record.minSpend),
    minimumChargeDurationSeconds: readNumber(
      record.minimum_charge_duration_seconds,
      record.minimumChargeDurationSeconds,
      record.min_spend_time,
      record.minSpendTime
    ),
    secondInterval: readNumber(record.second_interval, record.secondInterval)
  };
}
function normalizePriceRule(payload) {
  var _a, _b, _c;
  const record = asRecord(payload);
  const segments = readArray(record.segments).map(normalizePriceSegment);
  return {
    ...record,
    id: readId(record.id, record.rule_id, record.ruleId, record.price_rule_id, record.priceRuleId),
    ruleId: readId(record.rule_id, record.ruleId, record.price_rule_id, record.priceRuleId, record.id),
    ruleName: readString(record.rule_name, record.ruleName, record.name, record.title) || "Price Rule",
    businessType: readNullableString(record.business_type, record.businessType),
    categoryId: readId(record.category_id, record.categoryId, record.room_category_id, record.roomCategoryId),
    currentPrice: readNumber(record.current_price, record.currentPrice, (_a = segments[0]) == null ? void 0 : _a.price),
    depositAmount: readNumber(record.deposit_amount, record.depositAmount, (_b = segments[0]) == null ? void 0 : _b.depositAmount),
    minimumChargeAmount: readNumber(
      record.minimum_charge_amount,
      record.minimumChargeAmount,
      (_c = segments[0]) == null ? void 0 : _c.minimumChargeAmount
    ),
    segments
  };
}
function normalizePackagePricePlan(payload) {
  const record = asRecord(payload);
  return {
    ...record,
    id: readId(record.id, record.plan_id, record.planId),
    title: readString(record.title, record.name, record.plan_name, record.planName) || "Package Plan",
    price: readNumber(record.price, record.sale_price, record.salePrice, record.pay_amount, record.payAmount),
    durationMinutes: readNumber(record.duration_minutes, record.durationMinutes, record.plan_time, record.planTime),
    giftMinutes: readNumber(record.gift_minutes, record.giftMinutes, record.free_time, record.freeTime)
  };
}
function normalizePackagePricePlanList(payload) {
  return normalizeListPayload(payload, normalizePackagePricePlan);
}
function normalizeRoom(payload) {
  var _a, _b;
  const record = asRecord(payload);
  const roomName = readString(record.room_name, record.roomName, record.carport_name, record.carportName, record.name) || "Room";
  const categoryName = readNullableString(
    record.category_name,
    record.categoryName,
    record.cate_name,
    record.cateName,
    record.carport_cate_name,
    record.carportCateName
  );
  const gallery = normalizeStringList(record.gallery).length > 0 ? normalizeStringList(record.gallery) : normalizeStringList(record.pics);
  const segmentPriceRules = readArray(record.segment_price_rules ?? record.segmentPriceRules ?? record.price_rules).map(normalizePriceRule);
  const packagePricePlans = readArray(record.package_price_plans ?? record.packagePricePlans).map(normalizePackagePricePlan);
  const roomState = readString(record.room_state, record.roomState, record.status, record.state) || "idle";
  return {
    ...record,
    id: readId(record.id, record.room_id, record.roomId, record.carport_id, record.carportId),
    roomId: readId(record.room_id, record.roomId, record.carport_id, record.carportId, record.id),
    room_id: readId(record.room_id, record.roomId, record.carport_id, record.carportId, record.id),
    roomName,
    room_name: roomName,
    carportName: roomName,
    carport_name: roomName,
    roomState,
    room_state: roomState,
    categoryId: readId(record.category_id, record.categoryId, record.cate_id, record.cateId, record.carport_cate_id, record.carportCateId),
    category_id: readId(record.category_id, record.categoryId, record.cate_id, record.cateId, record.carport_cate_id, record.carportCateId),
    categoryName,
    category_name: categoryName,
    cateName: categoryName,
    cate_name: categoryName,
    businessType: readNullableString(record.business_type, record.businessType),
    features: normalizeStringList(record.features).length > 0 ? normalizeStringList(record.features) : normalizeStringList(record.feature_names ?? record.featureNames ?? record.specNames),
    cover: readNullableString(record.cover, record.cover_url, record.coverUrl, gallery[0]),
    gallery,
    currentPrice: readNumber(record.current_price, record.currentPrice, record.price, record.sale_price, record.salePrice),
    segmentPriceRules,
    packagePricePlans,
    depositAmount: readNumber(record.deposit_amount, record.depositAmount, (_a = segmentPriceRules[0]) == null ? void 0 : _a.depositAmount),
    minimumChargeAmount: readNumber(
      record.minimum_charge_amount,
      record.minimumChargeAmount,
      (_b = segmentPriceRules[0]) == null ? void 0 : _b.minimumChargeAmount
    ),
    reservationSlots: readArray(record.reservation_slots ?? record.reservationSlots ?? record.booked_times ?? record.bookedTimes).map((item) => asRecord(item)),
    legacy: {
      carport_name: roomName,
      cate_name: categoryName
    }
  };
}
function normalizeRoomList(payload) {
  return normalizeListPayload(payload, normalizeRoom);
}
function normalizeBusinessHoursValidation(payload) {
  const record = asRecord(payload);
  const valid = readBoolean(record.valid, record.is_open, record.isOpen, record.available);
  return {
    ...record,
    valid,
    isOpen: valid,
    reason: readNullableString(record.reason, record.message),
    nextOpenAt: readNullableString(record.next_open_at, record.nextOpenAt)
  };
}
function adaptLegacyStoreListQuery(payload) {
  return {
    keyword: readNullableString(payload.keyword, payload.store_name, payload.storeName) ?? void 0,
    latitude: readNullableString(payload.latitude, payload.lat) ?? void 0,
    longitude: readNullableString(payload.longitude, payload.lng, payload.lon) ?? void 0,
    business_type: readStringLike(payload.business_type, payload.businessType, payload.typeTab) || void 0,
    page: readNumber(payload.page, payload.current_page) || void 0,
    page_size: readNumber(payload.page_size, payload.pageSize, payload.limit) || void 0
  };
}
function adaptLegacyRoomListQuery(payload) {
  return {
    category_id: readId(payload.category_id, payload.categoryId, payload.cate_id, payload.cateId, payload.carport_cate_id, payload.carportCateId) ?? void 0,
    business_type: readStringLike(payload.business_type, payload.businessType, payload.typeTab) || void 0,
    room_state: readNullableString(payload.room_state, payload.roomState, payload.status) ?? void 0,
    page: readNumber(payload.page, payload.current_page) || void 0,
    page_size: readNumber(payload.page_size, payload.pageSize, payload.limit) || void 0
  };
}
function adaptLegacyPricePreviewQuery(payload) {
  return {
    start_at: readNullableString(payload.start_at, payload.startAt, payload.start_time, payload.startTime) ?? void 0,
    duration_minutes: readNumber(payload.duration_minutes, payload.durationMinutes, payload.duration, payload.play_time) || void 0,
    business_type: readStringLike(payload.business_type, payload.businessType, payload.typeTab) || void 0,
    package_plan_id: readId(payload.package_plan_id, payload.packagePlanId, payload.plan_id, payload.planId) ?? void 0
  };
}
function adaptLegacyBusinessHourValidationQuery(payload) {
  return {
    business_type: readStringLike(payload.business_type, payload.businessType, payload.typeTab) || void 0,
    occurred_at: readNullableString(payload.occurred_at, payload.occurredAt, payload.start_at, payload.startAt) ?? void 0
  };
}
exports.adaptLegacyBusinessHourValidationQuery = adaptLegacyBusinessHourValidationQuery;
exports.adaptLegacyPricePreviewQuery = adaptLegacyPricePreviewQuery;
exports.adaptLegacyRoomListQuery = adaptLegacyRoomListQuery;
exports.adaptLegacyStoreListQuery = adaptLegacyStoreListQuery;
exports.normalizeBusinessHoursValidation = normalizeBusinessHoursValidation;
exports.normalizePackagePricePlanList = normalizePackagePricePlanList;
exports.normalizePriceRule = normalizePriceRule;
exports.normalizeRoom = normalizeRoom;
exports.normalizeRoomCategoryList = normalizeRoomCategoryList;
exports.normalizeRoomList = normalizeRoomList;
exports.normalizeStore = normalizeStore;
exports.normalizeStoreList = normalizeStoreList;
