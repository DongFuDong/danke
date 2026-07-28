import { getRoomStatusText, normalizeAvailableActions } from '../../utils/orderStatus';
import type {
  BusinessHoursValidationResult,
  MerchantDashboard,
  PackagePricePlan,
  PackagePricePlanListResponse,
  PriceRule,
  PriceSegment,
  Room,
  RoomCategory,
  RoomCategoryListResponse,
  RoomListResponse,
  Store,
  StoreImage,
  StoreListResponse,
} from '../types/storeRoom';
import type { ListResponse, PaginationMeta } from '../types/common';

type UnknownRecord = Record<string, unknown>;

function asRecord(payload: unknown): UnknownRecord {
  return typeof payload === 'object' && payload !== null ? (payload as UnknownRecord) : {};
}

function readArray(payload: unknown): unknown[] {
  return Array.isArray(payload) ? payload : [];
}

function readString(...values: unknown[]): string {
  for (const value of values) {
    if (typeof value === 'string' && value.trim() !== '') {
      return value;
    }
  }

  return '';
}

function readStringLike(...values: unknown[]): string {
  for (const value of values) {
    if (typeof value === 'string' && value.trim() !== '') {
      return value;
    }

    if (typeof value === 'number' && Number.isFinite(value)) {
      return String(value);
    }
  }

  return '';
}

function readNullableString(...values: unknown[]): string | null {
  const value = readString(...values);
  return value === '' ? null : value;
}

function readNumber(...values: unknown[]): number {
  for (const value of values) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }

    if (typeof value === 'string' && value.trim() !== '') {
      const numeric = Number(value);

      if (Number.isFinite(numeric)) {
        return numeric;
      }
    }
  }

  return 0;
}

function readBoolean(...values: unknown[]): boolean {
  for (const value of values) {
    if (value === true || value === false) {
      return value;
    }

    if (value === 1 || value === '1') {
      return true;
    }

    if (value === 0 || value === '0') {
      return false;
    }
  }

  return false;
}

function readId(...values: unknown[]): string | number | null {
  for (const value of values) {
    if (typeof value === 'number' && Number.isFinite(value)) {
      return value;
    }

    if (typeof value === 'string' && value.trim() !== '') {
      return value;
    }
  }

  return null;
}

function normalizePagination(payload: unknown): PaginationMeta {
  const record = asRecord(payload);
  const meta = asRecord(record.meta);
  const pagination = asRecord(record.pagination);
  const source = Object.keys(meta).length > 0 ? meta : pagination;

  return {
    current_page: readNumber(source.current_page, source.currentPage, source.page),
    page_size: readNumber(source.page_size, source.pageSize, source.limit),
    total: readNumber(source.total, source.count),
    total_pages: readNumber(source.total_pages, source.totalPages, source.last_page),
    next_cursor: readNullableString(source.next_cursor, source.nextCursor),
  };
}

function normalizeListPayload<T>(payload: unknown, itemMapper: (item: unknown) => T): ListResponse<T> {
  if (Array.isArray(payload)) {
    return {
      items: payload.map((item) => itemMapper(item)),
      meta: {},
    };
  }

  const record = asRecord(payload);
  const itemsSource = readArray(record.items).length > 0
    ? readArray(record.items)
    : readArray(record.list).length > 0
      ? readArray(record.list)
      : readArray(record.data);

  return {
    items: itemsSource.map((item) => itemMapper(item)),
    meta: normalizePagination(record),
  };
}

function normalizeStringList(payload: unknown): string[] {
  if (Array.isArray(payload)) {
    return payload
      .map((item) => readStringLike(item))
      .filter((item) => item !== '');
  }

  if (typeof payload === 'string' && payload.trim() !== '') {
    return payload
      .split(',')
      .map((item) => item.trim())
      .filter((item) => item !== '');
  }

  return [];
}

export function normalizeAuthList(payload: unknown): string[] {
  const record = asRecord(payload);

  if (Object.keys(record).length > 0) {
    return normalizeStringList(record.authList ?? record.auth_list ?? record.permissions);
  }

  return normalizeStringList(payload);
}

export function normalizeStoreImage(payload: unknown): StoreImage {
  const record = asRecord(payload);
  const url = readString(record.url, record.pic, record.image_url, record.imageUrl, record.path);

  return {
    ...record,
    id: readId(record.id),
    url,
    type: readString(record.type, record.image_type, record.imageType) || 'gallery',
    sort: readNumber(record.sort, record.sort_no, record.sortNo),
    isCover: readBoolean(record.is_cover, record.isCover, record.cover),
  };
}

export function normalizeStore(payload: unknown): Store {
  const record = asRecord(payload);
  const storeName = readString(record.store_name, record.storeName, record.name) || 'Store';
  const authList = normalizeAuthList(record);
  const images = readArray(record.images).map(normalizeStoreImage);

  return {
    ...record,
    id: readId(record.id, record.store_id, record.storeId),
    storeId: readId(record.store_id, record.storeId, record.id),
    store_id: readId(record.store_id, record.storeId, record.id),
    storeName,
    store_name: storeName,
    address: readNullableString(record.address, record.addr),
    contactPhone: readNullableString(record.contact_phone, record.contactPhone, record.mobile, record.phone),
    businessStatus: readString(
      record.business_status,
      record.businessStatus,
      record.effective_status,
      record.effectiveStatus,
      record.status,
    ) || 'UNKNOWN',
    effectiveStatus: readNullableString(record.effective_status, record.effectiveStatus),
    manualStatus: readNullableString(record.manual_status, record.manualStatus),
    authList,
    images,
    legacy: {
      store_name: storeName,
      authList,
    },
  };
}

export function normalizeStoreList(payload: unknown): StoreListResponse {
  return normalizeListPayload(payload, normalizeStore);
}

export function normalizeRoomCategory(payload: unknown): RoomCategory {
  const record = asRecord(payload);
  const categoryName = readString(
    record.category_name,
    record.categoryName,
    record.cate_name,
    record.cateName,
    record.carport_cate_name,
    record.carportCateName,
    record.name,
  ) || 'Category';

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
    businessType: readNullableString(record.business_type, record.businessType),
    roomCount: readNumber(record.room_count, record.roomCount, record.carport_num, record.carportNum, record.count),
    availableRoomCount: readNumber(record.available_room_count, record.availableRoomCount, record.free_num, record.freeNum),
  };
}

export function normalizeRoomCategoryList(payload: unknown): RoomCategoryListResponse {
  return normalizeListPayload(payload, normalizeRoomCategory);
}

export function normalizePriceSegment(payload: unknown): PriceSegment {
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
      record.minSpendTime,
    ),
    secondInterval: readNumber(record.second_interval, record.secondInterval),
  };
}

export function normalizePriceRule(payload: unknown): PriceRule {
  const record = asRecord(payload);
  const segments = readArray(record.segments).map(normalizePriceSegment);

  return {
    ...record,
    id: readId(record.id, record.rule_id, record.ruleId, record.price_rule_id, record.priceRuleId),
    ruleId: readId(record.rule_id, record.ruleId, record.price_rule_id, record.priceRuleId, record.id),
    ruleName: readString(record.rule_name, record.ruleName, record.name, record.title) || 'Price Rule',
    businessType: readNullableString(record.business_type, record.businessType),
    categoryId: readId(record.category_id, record.categoryId, record.room_category_id, record.roomCategoryId),
    currentPrice: readNumber(record.current_price, record.currentPrice, segments[0]?.price),
    depositAmount: readNumber(record.deposit_amount, record.depositAmount, segments[0]?.depositAmount),
    minimumChargeAmount: readNumber(
      record.minimum_charge_amount,
      record.minimumChargeAmount,
      segments[0]?.minimumChargeAmount,
    ),
    segments,
  };
}

export function normalizePackagePricePlan(payload: unknown): PackagePricePlan {
  const record = asRecord(payload);

  return {
    ...record,
    id: readId(record.id, record.plan_id, record.planId),
    title: readString(record.title, record.name, record.plan_name, record.planName) || 'Package Plan',
    price: readNumber(record.price, record.sale_price, record.salePrice, record.pay_amount, record.payAmount),
    durationMinutes: readNumber(record.duration_minutes, record.durationMinutes, record.plan_time, record.planTime),
    giftMinutes: readNumber(record.gift_minutes, record.giftMinutes, record.free_time, record.freeTime),
  };
}

export function normalizePackagePricePlanList(payload: unknown): PackagePricePlanListResponse {
  return normalizeListPayload(payload, normalizePackagePricePlan);
}

export function normalizeRoom(payload: unknown): Room {
  const record = asRecord(payload);
  const roomRecord = asRecord(record.room);
  const source = Object.keys(roomRecord).length > 0 ? roomRecord : record;
  const roomName = readString(
    source.room_name,
    source.roomName,
    source.carport_name,
    source.carportName,
    source.name,
  ) || 'Room';
  const categoryName = readNullableString(
    source.category_name,
    source.categoryName,
    source.cate_name,
    source.cateName,
    source.carport_cate_name,
    source.carportCateName,
  );
  const roomState = readString(source.room_state, source.roomState, source.status, source.current_status) || 'idle';
  const currentOrder = asRecord(record.current_order);
  const nextReservation = asRecord(record.next_reservation);

  return {
    ...record,
    id: readId(source.id, source.room_id, source.roomId, source.carport_id, source.carportId),
    roomId: readId(source.room_id, source.roomId, source.carport_id, source.carportId, source.id),
    room_id: readId(source.room_id, source.roomId, source.carport_id, source.carportId, source.id),
    roomName,
    room_name: roomName,
    carportName: roomName,
    carport_name: roomName,
    roomState,
    room_state: roomState,
    roomStateText: readString(source.status_text, source.room_state_text, source.roomStateText) || getRoomStatusText(roomState),
    room_state_text: readString(source.status_text, source.room_state_text, source.roomStateText) || getRoomStatusText(roomState),
    categoryId: readId(source.category_id, source.categoryId, source.cate_id, source.cateId, source.carport_cate_id),
    categoryName,
    category_name: categoryName,
    cateName: categoryName,
    cate_name: categoryName,
    roomType: readNullableString(source.room_type, source.roomType, source.type_name, source.typeName),
    businessType: readNullableString(source.business_type, source.businessType),
    featureNames: normalizeStringList(source.feature_names ?? source.featureNames ?? source.specNames),
    lastOrderEndAt: readNullableString(source.last_order_end_at, source.lastOrderEndAt, source.lastOrderEndTime),
    currentOrder: Object.keys(currentOrder).length > 0 ? currentOrder : null,
    nextReservation: Object.keys(nextReservation).length > 0 ? nextReservation : null,
    availableActions: normalizeAvailableActions(record.available_actions),
    legacy: {
      carport_name: roomName,
      cate_name: categoryName,
    },
  };
}

export function normalizeRoomList(payload: unknown): RoomListResponse {
  return normalizeListPayload(payload, normalizeRoom);
}

export function normalizeDashboard(payload: unknown): MerchantDashboard {
  const record = asRecord(payload);
  const stat = asRecord(record.stat);
  const source = Object.keys(stat).length > 0 ? stat : record;

  return {
    ...record,
    total: readNumber(source.total),
    idle: readNumber(source.idle, source.available),
    inUse: readNumber(source.in_use, source.inUse, source.occupied),
    cleaning: readNumber(source.cleaning, source.pending_cleaning, source.pendingCleaning),
    maintenance: readNumber(source.maintenance),
    locked: readNumber(source.locked),
    revenueAmount: readNumber(
      source.revenue_amount,
      source.revenueAmount,
      source.today_revenue_amount,
      source.todayRevenueAmount,
      source.total_revenue_amount,
      source.totalRevenueAmount,
    ),
    orderCount: readNumber(
      source.order_count,
      source.orderCount,
      source.today_order_count,
      source.todayOrderCount,
      source.orders,
    ),
    pendingCount: readNumber(
      source.pending_count,
      source.pendingCount,
      source.pending_orders,
      source.pendingOrders,
      source.todo_count,
      source.todoCount,
    ),
  };
}

export function normalizeBusinessHoursValidation(payload: unknown): BusinessHoursValidationResult {
  const record = asRecord(payload);
  const valid = readBoolean(record.valid, record.is_open, record.isOpen, record.available);

  return {
    ...record,
    valid,
    isOpen: valid,
    reason: readNullableString(record.reason, record.message),
    nextOpenAt: readNullableString(record.next_open_at, record.nextOpenAt),
  };
}

export function adaptLegacyStoreQuery(payload: UnknownRecord): UnknownRecord {
  return {
    keyword: readNullableString(payload.keyword, payload.store_name, payload.storeName) ?? undefined,
    business_type: readStringLike(payload.business_type, payload.businessType, payload.typeTab) || undefined,
    page: readNumber(payload.page, payload.current_page) || undefined,
    page_size: readNumber(payload.page_size, payload.pageSize, payload.limit) || undefined,
  };
}

export function adaptLegacyStorePayload(payload: UnknownRecord): UnknownRecord {
  return {
    store_name: readNullableString(payload.store_name, payload.storeName, payload.name) ?? undefined,
    address: readNullableString(payload.address, payload.addr) ?? undefined,
    contact_phone: readNullableString(payload.contact_phone, payload.contactPhone, payload.mobile, payload.phone) ?? undefined,
    business_status: readNullableString(payload.business_status, payload.businessStatus, payload.status) ?? undefined,
    auth_list: normalizeAuthList(payload),
  };
}

export function adaptLegacyRoomQuery(payload: UnknownRecord): UnknownRecord {
  return {
    category_id: readId(payload.category_id, payload.categoryId, payload.cate_id, payload.cateId, payload.carport_cate_id, payload.carportCateId) ?? undefined,
    room_state: readNullableString(payload.room_state, payload.roomState, payload.status) ?? undefined,
    business_type: readStringLike(payload.business_type, payload.businessType, payload.typeTab) || undefined,
    page: readNumber(payload.page, payload.current_page) || undefined,
    page_size: readNumber(payload.page_size, payload.pageSize, payload.limit) || undefined,
  };
}

export function adaptLegacyRoomPayload(payload: UnknownRecord): UnknownRecord {
  return {
    room_name: readNullableString(payload.room_name, payload.roomName, payload.carport_name, payload.carportName) ?? undefined,
    category_id: readId(payload.category_id, payload.categoryId, payload.cate_id, payload.cateId, payload.carport_cate_id, payload.carportCateId) ?? undefined,
    business_type: readStringLike(payload.business_type, payload.businessType, payload.typeTab) || undefined,
    feature_names: normalizeStringList(payload.feature_names ?? payload.featureNames ?? payload.specNames),
  };
}

export function adaptLegacyRoomCategoryPayload(payload: UnknownRecord): UnknownRecord {
  return {
    category_name: readNullableString(
      payload.category_name,
      payload.categoryName,
      payload.cate_name,
      payload.cateName,
      payload.carport_cate_name,
      payload.carportCateName,
    ) ?? undefined,
    room_type: readNullableString(payload.room_type, payload.roomType, payload.type_name, payload.typeName) ?? undefined,
    business_type: readStringLike(payload.business_type, payload.businessType, payload.typeTab) || undefined,
  };
}

export function adaptLegacyPriceRulePayload(payload: UnknownRecord): UnknownRecord {
  return {
    rule_name: readNullableString(payload.rule_name, payload.ruleName, payload.name, payload.title) ?? undefined,
    segments: readArray(payload.segments),
  };
}

export function adaptLegacyBusinessHourValidationQuery(payload: UnknownRecord): UnknownRecord {
  return {
    business_type: readStringLike(payload.business_type, payload.businessType, payload.typeTab) || undefined,
    occurred_at: readNullableString(payload.occurred_at, payload.occurredAt, payload.start_at, payload.startAt) ?? undefined,
  };
}
