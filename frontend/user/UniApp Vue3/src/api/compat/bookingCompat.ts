import { attachLegacyBookingCompat } from './orderCompat';
import { normalizePriceRule, normalizeRoom } from './storeRoomCompat';
import { getBookingStatusText, normalizeAvailableActions } from '../../utils/orderStatus';
import type {
  BookingActionResponse,
  BookingDetailDisplay,
  BookingDetailEnvelope,
  BookingPricePreview,
  BookingReservationListResponse,
  BookingReservationRecord,
  BookingRoomCard,
  BookingRoomCardListResponse,
  BookingShareLink,
  BookingShareSummary,
  BookingShareVisitor,
  BookingShareVisitorListResponse,
  BookingSlotCalendar,
  BookingSlotItem,
  BookingSlotStatus,
} from '../types/booking';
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

function pad(value: number): string {
  return String(value).padStart(2, '0');
}

function normalizeDateTime(...values: unknown[]): string | null {
  const value = values.find((item) => item !== null && item !== undefined && item !== '');

  if (value === null || value === undefined || value === '') {
    return null;
  }

  if (typeof value === 'number' && Number.isFinite(value)) {
    const milliseconds = value < 10_000_000_000 ? value * 1000 : value;
    const date = new Date(milliseconds);

    if (Number.isNaN(date.getTime())) {
      return null;
    }

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())} ${pad(date.getHours())}:${pad(date.getMinutes())}:${pad(date.getSeconds())}`;
  }

  if (typeof value === 'string') {
    const trimmed = value.trim();

    if (trimmed === '') {
      return null;
    }

    if (/^\d+$/.test(trimmed)) {
      return normalizeDateTime(Number(trimmed));
    }

    if (/^\d{2}-\d{2}\s+\d{2}:\d{2}$/.test(trimmed)) {
      const currentYear = new Date().getFullYear();
      return `${currentYear}-${trimmed}:00`;
    }

    if (/^\d{2}-\d{2}\s+\d{2}:\d{2}:\d{2}$/.test(trimmed)) {
      const currentYear = new Date().getFullYear();
      return `${currentYear}-${trimmed}`;
    }

    return trimmed.replace('T', ' ').replace(/\.\d+Z$/, '').replace(/Z$/, '');
  }

  return null;
}

function formatDate(dateTime: string | null | undefined): string | null {
  if (!dateTime) {
    return null;
  }

  return dateTime.split(' ')[0] || null;
}

function formatTime(dateTime: string | null | undefined): string | null {
  if (!dateTime) {
    return null;
  }

  const timePart = dateTime.split(' ')[1] || '';
  return timePart === '' ? null : timePart.slice(0, 5);
}

function inferReservationStatus(rawStatus: unknown): string {
  if (typeof rawStatus === 'number' && Number.isFinite(rawStatus)) {
    return (
      {
        0: 'CANCELLED',
        1: 'PENDING_PAYMENT',
        2: 'BOOKED',
        3: 'IN_USE',
        4: 'COMPLETED',
      } as Record<number, string>
    )[rawStatus] || 'EXCEPTION';
  }

  const normalized = readString(rawStatus).trim().toUpperCase();

  if (normalized === 'WAIT_USE') {
    return 'BOOKED';
  }

  return normalized || 'EXCEPTION';
}

function normalizePagination(payload: unknown): PaginationMeta {
  const record = asRecord(payload);
  const metaRecord = asRecord(record.meta);
  const paginationRecord = asRecord(record.pagination);
  const source = Object.keys(metaRecord).length > 0 ? metaRecord : paginationRecord;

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

function coerceMoneyString(...values: unknown[]): string | null {
  for (const value of values) {
    if (typeof value === 'string' && value.trim() !== '') {
      return value;
    }

    if (typeof value === 'number' && Number.isFinite(value)) {
      return value.toFixed(2);
    }
  }

  return null;
}

function normalizeRangePair(payload: unknown): [string, string] | null {
  if (!Array.isArray(payload) || payload.length < 2) {
    return null;
  }

  const startAt = normalizeDateTime(payload[0]);
  const endAt = normalizeDateTime(payload[1]);

  if (!startAt || !endAt) {
    return null;
  }

  return [startAt, endAt];
}

function overlaps(startAt: Date, endAt: Date, range: [string, string]): boolean {
  const rangeStart = new Date(range[0].replace(' ', 'T'));
  const rangeEnd = new Date(range[1].replace(' ', 'T'));

  return startAt < rangeEnd && endAt > rangeStart;
}

function readCalendarBaseDate(payload: UnknownRecord, fallbackQuery: UnknownRecord): Date {
  const startAtValue = normalizeDateTime(payload.start_at, payload.startAt, fallbackQuery.start_at, fallbackQuery.startAt);
  const dateValue = readString(payload.date, fallbackQuery.date);

  if (startAtValue) {
    const base = new Date(startAtValue.replace(' ', 'T'));

    if (!Number.isNaN(base.getTime())) {
      return base;
    }
  }

  if (dateValue) {
    const base = new Date(`${dateValue}T00:00:00`);
    if (!Number.isNaN(base.getTime())) {
      return base;
    }
  }

  const today = new Date();
  today.setHours(0, 0, 0, 0);
  return today;
}

function buildSlotItem(slotStart: Date, slotEnd: Date, status: BookingSlotStatus, reason?: string | null): BookingSlotItem {
  const startAt = `${slotStart.getFullYear()}-${pad(slotStart.getMonth() + 1)}-${pad(slotStart.getDate())} ${pad(slotStart.getHours())}:${pad(slotStart.getMinutes())}:00`;
  const endAt = `${slotEnd.getFullYear()}-${pad(slotEnd.getMonth() + 1)}-${pad(slotEnd.getDate())} ${pad(slotEnd.getHours())}:${pad(slotEnd.getMinutes())}:00`;
  const nextDay = slotEnd.getDate() !== slotStart.getDate() || slotEnd.getMonth() !== slotStart.getMonth();
  const display = `${nextDay ? '次日' : ''}${pad(slotStart.getHours())}:${pad(slotStart.getMinutes())}`;

  return {
    value: display,
    display,
    startAt,
    start_at: startAt,
    endAt,
    end_at: endAt,
    status,
    clickable: status === 'available',
    nextDay: slotStart.getHours() < 6 && nextDay,
    hour: slotStart.getHours(),
    minute: slotStart.getMinutes(),
    reason: reason || null,
  };
}

export function normalizeBookingRoomCard(payload: unknown): BookingRoomCard {
  const room = normalizeRoom(payload);

  return {
    ...room,
    id: room.id,
    roomId: room.roomId ?? room.id ?? null,
    room_id: room.room_id ?? room.id ?? null,
    roomName: room.roomName,
    room_name: room.room_name,
    carportName: room.carportName,
    carport_name: room.carport_name,
    storeId: readId((payload as UnknownRecord)?.store_id, (payload as UnknownRecord)?.storeId),
    store_id: readId((payload as UnknownRecord)?.store_id, (payload as UnknownRecord)?.storeId),
    storeName: readNullableString((payload as UnknownRecord)?.store_name, (payload as UnknownRecord)?.storeName),
    store_name: readNullableString((payload as UnknownRecord)?.store_name, (payload as UnknownRecord)?.storeName),
    roomState: room.roomState,
    room_state: room.room_state,
    businessType: room.businessType ?? null,
    cover: room.cover ?? null,
    currentPrice: room.currentPrice,
    features: room.features,
    packagePricePlans: room.packagePricePlans,
    reservationSummary: {
      nextAvailableAt: readNullableString((payload as UnknownRecord)?.next_available_at, (payload as UnknownRecord)?.nextAvailableAt),
      slotStatusSummary: readNullableString((payload as UnknownRecord)?.slot_status_summary, (payload as UnknownRecord)?.slotStatusSummary),
    },
    legacy: {
      carport_name: room.carport_name,
      room_state: room.room_state,
    },
  };
}

export function normalizeBookingRoomCardList(payload: unknown): BookingRoomCardListResponse {
  return normalizeListPayload(payload, normalizeBookingRoomCard);
}

export function normalizeBookingSlotCalendar(payload: unknown, fallbackQuery: Record<string, unknown> = {}): BookingSlotCalendar {
  const record = asRecord(payload);
  const intervalMinutes = Math.max(30, readNumber(record.interval_minutes, record.intervalMinutes, fallbackQuery.interval_minutes, fallbackQuery.intervalMinutes, 30));
  const slotCount = Math.max(1, readNumber(record.slot_count, record.slotCount, fallbackQuery.slot_count, fallbackQuery.slotCount, 48));
  const roomId = readId(record.room_id, record.roomId, fallbackQuery.room_id, fallbackQuery.roomId);
  const date = readCalendarBaseDate(record, fallbackQuery);
  const suggestedStartAt = normalizeDateTime(record.suggested_start_at, record.suggestedStartAt, record.startTime, record.start_time);
  const suggestedEndAt = normalizeDateTime(record.suggested_end_at, record.suggestedEndAt, record.endTime, record.end_time);
  const rawBookedRanges = readArray(
    record.raw_booked_ranges ?? record.rawBookedRanges ?? record.booked_ranges ?? record.bookedRanges ?? record.booked_times ?? record.bookedTimes,
  )
    .map(normalizeRangePair)
    .filter((item): item is [string, string] => Array.isArray(item));

  const explicitSlots = readArray(record.slots).length > 0
    ? readArray(record.slots)
    : readArray(asRecord(record.calendar).slots);

  const slots: BookingSlotItem[] = explicitSlots.length > 0
    ? explicitSlots.map((item) => {
        const slot = asRecord(item);
        const startAt = normalizeDateTime(slot.start_at, slot.startAt, slot.start) || '';
        const endAt = normalizeDateTime(slot.end_at, slot.endAt, slot.end) || startAt;
        const display = readString(slot.display, slot.value) || formatTime(startAt) || '';
        const status = (readString(slot.status) || 'available') as BookingSlotStatus;

        return {
          ...slot,
          value: readString(slot.value) || display,
          display,
          startAt,
          start_at: startAt,
          endAt,
          end_at: endAt,
          status,
          clickable: readBoolean(slot.clickable, status === 'available'),
          nextDay: readBoolean(slot.nextDay, slot.next_day),
          hour: readNumber(slot.hour, startAt ? new Date(startAt.replace(' ', 'T')).getHours() : 0),
          minute: readNumber(slot.minute, startAt ? new Date(startAt.replace(' ', 'T')).getMinutes() : 0),
          reason: readNullableString(slot.reason, slot.message),
        };
      })
    : Array.from({ length: slotCount }).map((_, index) => {
        const slotStart = new Date(date);
        slotStart.setMinutes(slotStart.getMinutes() + index * intervalMinutes);
        const slotEnd = new Date(slotStart);
        slotEnd.setMinutes(slotEnd.getMinutes() + intervalMinutes);

        let status: BookingSlotStatus = 'available';
        let reason: string | null = null;

        if (rawBookedRanges.some((range) => overlaps(slotStart, slotEnd, range))) {
          status = 'sold';
          reason = 'existing_booking_conflict';
        }

        return buildSlotItem(slotStart, slotEnd, status, reason);
      });

  return {
    ...record,
    roomId: roomId,
    room_id: roomId,
    date: `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`,
    intervalMinutes,
    interval_minutes: intervalMinutes,
    slotCount: slots.length,
    slot_count: slots.length,
    suggestedStartAt,
    suggestedEndAt,
    slots,
    rawBookedRanges,
    raw_booked_ranges: rawBookedRanges,
  };
}

export function normalizeBookingPricePreview(payload: unknown): BookingPricePreview {
  const record = asRecord(payload);
  const rule = normalizePriceRule(payload);
  const totalAmount = readNumber(record.total_amount, record.totalAmount, record.actual_payment, record.actualPayment, rule.currentPrice);
  const minimumChargeAmount = readNumber(record.minimum_charge_amount, record.minimumChargeAmount, rule.minimumChargeAmount, rule.segments[0]?.minimumChargeAmount);
  const depositAmount = readNumber(record.deposit_amount, record.depositAmount, rule.depositAmount, rule.segments[0]?.depositAmount);
  const durationMinutes = readNumber(record.duration_minutes, record.durationMinutes, record.play_time, record.duration, rule.segments[0]?.minimumChargeDurationSeconds / 60);
  const status = readString(record.status) || 'AVAILABLE';
  const statusText = readString(record.status_text, record.statusText) || status;

  return {
    ...rule,
    ...record,
    roomId: readId(record.room_id, record.roomId),
    room_id: readId(record.room_id, record.roomId),
    ruleId: rule.ruleId ?? rule.id ?? null,
    rule_id: rule.ruleId ?? rule.id ?? null,
    ruleName: rule.ruleName,
    totalAmount,
    total_amount: totalAmount,
    actualPayment: totalAmount,
    actual_payment: totalAmount,
    depositAmount,
    deposit_amount: depositAmount,
    minimumChargeAmount,
    minimum_charge_amount: minimumChargeAmount,
    durationMinutes,
    duration_minutes: durationMinutes,
    status,
    statusText,
    status_text: statusText,
    segments: rule.segments,
  };
}

export function normalizeBookingShareVisitor(payload: unknown): BookingShareVisitor {
  const record = asRecord(payload);
  const visitorId = readId(record.visitor_id, record.visitorId, record.visitor_member_id, record.visitorMemberId, record.id);
  const nickname = readString(record.visitor_nickname, record.visitorNickname, record.nickname, record.name) || '匿名用户';
  const headimg = readNullableString(record.visitor_headimg, record.visitorHeadimg, record.headimg, record.avatar, record.avatar_url);

  return {
    ...record,
    id: visitorId,
    visitorId: visitorId,
    visitor_id: visitorId,
    visitorMemberId: readId(record.visitor_member_id, record.visitorMemberId, record.member_id, record.memberId, visitorId),
    visitor_member_id: readId(record.visitor_member_id, record.visitorMemberId, record.member_id, record.memberId, visitorId),
    nickname,
    visitorNickname: nickname,
    visitor_nickname: nickname,
    headimg,
    visitorHeadimg: headimg,
    visitor_headimg: headimg,
    visitedAt: normalizeDateTime(record.visited_at, record.visitedAt, record.create_time, record.createTime),
    visited_at: normalizeDateTime(record.visited_at, record.visitedAt, record.create_time, record.createTime),
  };
}

export function normalizeBookingShareVisitorList(payload: unknown): BookingShareVisitorListResponse {
  const mapped = normalizeListPayload(payload, normalizeBookingShareVisitor);
  return mapped;
}

export function normalizeBookingShareLink(payload: unknown): BookingShareLink {
  const record = asRecord(payload);
  const shareCode = readNullableString(record.share_code, record.shareCode, record.code);
  const shareToken = readNullableString(record.share_token, record.shareToken, record.token);
  const sharePath = readNullableString(record.share_path, record.sharePath, record.path);
  const reservationNo = readNullableString(record.reservation_no, record.reservationNo, record.resource_no, record.resourceNo);

  return {
    ...record,
    shareCode,
    share_code: shareCode,
    shareToken,
    share_token: shareToken,
    sharePath,
    share_path: sharePath,
    reservationNo,
    reservation_no: reservationNo,
    readonly: readBoolean(record.readonly, record.is_readonly, Boolean(shareToken)),
    expiresAt: normalizeDateTime(record.expires_at, record.expiresAt),
    expires_at: normalizeDateTime(record.expires_at, record.expiresAt),
  };
}

export function normalizeBookingReservation(payload: unknown): BookingReservationRecord {
  const record = asRecord(payload);
  const reservationNo = readString(record.reservation_no, record.reservationNo, record.out_trade_no, record.oid);
  const legacyBookingId = readId(record.legacy_booking_id, record.legacyBookingId, record.prebook_id, record.prebookId, record.id);
  const startAt = normalizeDateTime(record.start_at, record.startAt, record.startTime, record.start_time);
  const endAt = normalizeDateTime(record.end_at, record.endAt, record.endTime, record.end_time);
  const status = inferReservationStatus(record.status);
  const statusText = readString(record.status_text, record.statusText) || getBookingStatusText(status);
  const actualPayment = coerceMoneyString(
    record.actual_payment,
    record.actualPayment,
    readNumber(record.online_amount, record.onlineAmount) + readNumber(record.balance_amount, record.balanceAmount),
  );
  const storeName = readNullableString(record.store_name, record.storeName, asRecord(record.s).store_name, asRecord(record.s).storeName, asRecord(record.store).name);
  const roomName = readNullableString(record.room_name, record.roomName, record.carport_name, record.carportName, asRecord(record.cp).carport_name, asRecord(record.cp).carportName, asRecord(record.room).name);
  const cardName = readNullableString(record.card_name, record.cardName, record.plan_name, record.planName);
  const shareCode = readNullableString(record.share_code, record.shareCode);
  const createTime = normalizeDateTime(record.create_time, record.createTime, record.created_at, record.createdAt);

  const base = {
    ...record,
    id: readId(record.id, legacyBookingId, reservationNo),
    reservationId: legacyBookingId ?? reservationNo ?? null,
    reservation_id: legacyBookingId ?? reservationNo ?? null,
    reservationNo,
    reservation_no: reservationNo,
    legacyBookingId: legacyBookingId,
    legacy_booking_id: legacyBookingId,
    prebookId: legacyBookingId,
    prebook_id: legacyBookingId,
    orderId: readId(record.order_id, record.orderId, record.game_order_id, record.gameOrderId, record.order_game_id, record.orderGameId),
    order_id: readId(record.order_id, record.orderId, record.game_order_id, record.gameOrderId, record.order_game_id, record.orderGameId),
    gameOrderId: readId(record.game_order_id, record.gameOrderId, record.order_game_id, record.orderGameId, record.order_id, record.orderId),
    game_order_id: readId(record.game_order_id, record.gameOrderId, record.order_game_id, record.orderGameId, record.order_id, record.orderId),
    status,
    statusText,
    status_text: statusText,
    storeId: readId(record.store_id, record.storeId, asRecord(record.s).id),
    store_id: readId(record.store_id, record.storeId, asRecord(record.s).id),
    storeName,
    store_name: storeName,
    roomId: readId(record.room_id, record.roomId, record.carport_id, record.carportId, asRecord(record.cp).id),
    room_id: readId(record.room_id, record.roomId, record.carport_id, record.carportId, asRecord(record.cp).id),
    roomName,
    room_name: roomName,
    carportName: roomName,
    carport_name: roomName,
    startAt,
    start_at: startAt,
    endAt,
    end_at: endAt,
    startTime: startAt,
    endTime: endAt,
    createTime,
    create_time: createTime,
    cardName,
    card_name: cardName,
    actualPayment,
    actual_payment: actualPayment,
    shareCode,
    share_code: shareCode,
    available_actions: normalizeAvailableActions(record.available_actions),
  };

  return attachLegacyBookingCompat(base) as BookingReservationRecord;
}

export function normalizeBookingReservationList(payload: unknown): BookingReservationListResponse {
  return normalizeListPayload(payload, normalizeBookingReservation);
}

function normalizeBookingDisplay(reservation: BookingReservationRecord): BookingDetailDisplay {
  const startAt = reservation.startAt ?? reservation.start_at ?? null;
  const endAt = reservation.endAt ?? reservation.end_at ?? null;
  const storeName = reservation.storeName ?? reservation.store_name ?? null;
  const roomName = reservation.roomName ?? reservation.room_name ?? reservation.carportName ?? reservation.carport_name ?? null;

  return {
    title: `${storeName || ''}${storeName && roomName ? ' ' : ''}${roomName || ''}`.trim() || reservation.reservationNo,
    subtitle: reservation.cardName ?? reservation.card_name ?? null,
    storeName,
    store_name: storeName,
    roomName,
    room_name: roomName,
    status: reservation.status,
    statusText: reservation.statusText,
    status_text: reservation.status_text,
    startAt,
    start_at: startAt,
    endAt,
    end_at: endAt,
    startDate: formatDate(startAt),
    startTime: formatTime(startAt),
    endDate: formatDate(endAt),
    endTime: formatTime(endAt),
    actualPayment: reservation.actualPayment ?? reservation.actual_payment ?? null,
    actual_payment: reservation.actual_payment ?? reservation.actualPayment ?? null,
  };
}

function normalizeShareSummary(record: UnknownRecord, reservation: BookingReservationRecord): BookingShareSummary {
  const shareLink = normalizeBookingShareLink(
    typeof record.share_link === 'object' && record.share_link !== null ? record.share_link : record,
  );
  const visitorsPayload =
    record.visitors ??
    asRecord(record.share_summary).visitors ??
    asRecord(record.shareSummary).visitors ??
    [];
  const visitors = normalizeBookingShareVisitorList(visitorsPayload).items;
  const shareCode = shareLink.shareCode ?? reservation.shareCode ?? reservation.share_code ?? null;

  return {
    readonly: shareLink.readonly,
    shareCode,
    share_code: shareCode,
    shareToken: shareLink.shareToken ?? null,
    share_token: shareLink.share_token ?? null,
    sharePath: shareLink.sharePath ?? null,
    share_path: shareLink.share_path ?? null,
    visitorCount: readNumber(
      asRecord(record.share_summary).visitor_count,
      asRecord(record.shareSummary).visitorCount,
      visitors.length,
    ),
    visitor_count: readNumber(
      asRecord(record.share_summary).visitor_count,
      asRecord(record.shareSummary).visitorCount,
      visitors.length,
    ),
    visitors,
  };
}

export function normalizeBookingDetailEnvelope(payload: unknown): BookingDetailEnvelope {
  const record = asRecord(payload);
  const reservationPayload =
    (typeof record.reservation === 'object' && record.reservation !== null ? record.reservation : null) ||
    (typeof record.booking === 'object' && record.booking !== null ? record.booking : null) ||
    (typeof record.detail === 'object' && record.detail !== null ? record.detail : null) ||
    (typeof record.item === 'object' && record.item !== null ? record.item : null) ||
    payload;

  const reservation = normalizeBookingReservation(reservationPayload);
  const resourceType =
    readString(record.resource_type, reservation.resource_type) ||
    (reservation.gameOrderId || reservation.orderId ? 'order' : 'booking');

  return {
    ...record,
    resource_type: resourceType,
    display: normalizeBookingDisplay(reservation),
    reservation,
    share_summary: normalizeShareSummary(record, reservation),
  };
}

export function normalizeBookingActionResponse(payload: unknown): BookingActionResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {};
  }

  const record = payload as UnknownRecord;
  const normalized: BookingActionResponse = {
    ...record,
  };

  if (record.booking || record.reservation || record.detail || record.item || record.reservation_no || record.reservationNo || record.id) {
    const detailEnvelope = normalizeBookingDetailEnvelope(record);
    normalized.reservation = detailEnvelope.reservation;
    normalized.detail = detailEnvelope;
  }

  if (record.share_link || record.shareCode || record.share_code || record.shareToken || record.share_token) {
    normalized.shareLink = normalizeBookingShareLink(record.share_link ?? record);
  }

  if (record.visitor || record.visitor_nickname || record.visitorNickname) {
    normalized.shareVisitor = normalizeBookingShareVisitor(record.visitor ?? record);
  }

  return normalized;
}

export function adaptLegacyBookingListQuery(query: Record<string, unknown> = {}): Record<string, unknown> {
  return {
    page: readNumber(query.page),
    page_size: readNumber(query.page_size, query.pageSize, query.limit) || undefined,
    status: readNullableString(query.status),
    store_id: readId(query.store_id, query.storeId),
    keyword: readNullableString(query.keyword, query.search),
  };
}

export function adaptLegacyBookingCreatePayload(payload: Record<string, unknown> = {}): Record<string, unknown> {
  return {
    store_id: readId(payload.store_id, payload.storeId),
    room_id: readId(payload.room_id, payload.roomId, payload.carport_id, payload.carportId, payload.cid),
    start_at: normalizeDateTime(payload.start_at, payload.startAt, payload.start_time, payload.startTime),
    end_at: normalizeDateTime(payload.end_at, payload.endAt, payload.end_time, payload.endTime),
    is_now: readBoolean(payload.is_now, payload.isNow),
    package_plan_id: readId(payload.package_plan_id, payload.packagePlanId, payload.plan_id, payload.planId),
    member_card_id: readId(payload.member_card_id, payload.memberCardId),
    card_id: readId(payload.card_id, payload.cardId),
    coupon_code: readNullableString(payload.coupon_code, payload.couponCode),
    certificate_id: readNullableString(payload.certificate_id, payload.certificateId),
    third_party_coupon: typeof payload.third_party_coupon === 'object' && payload.third_party_coupon !== null
      ? payload.third_party_coupon
      : null,
  };
}

export function adaptLegacyBookingPaymentPayload(payload: Record<string, unknown> = {}): Record<string, unknown> {
  const payType = readNumber(payload.pay_type, payload.payType);

  return {
    channel: readString(payload.channel) || (payType === 2 ? 'balance' : 'wechat'),
    payer_id: readId(payload.payer_id, payload.payerId, payload.member_id, payload.memberId),
    wallet_amount: coerceMoneyString(payload.wallet_amount, payload.walletAmount),
    member_card_id: readId(payload.member_card_id, payload.memberCardId),
    card_id: readId(payload.card_id, payload.cardId),
  };
}

export function adaptLegacyBookingReschedulePayload(payload: Record<string, unknown> = {}): Record<string, unknown> {
  return {
    legacy_booking_id: readId(payload.legacy_booking_id, payload.legacyBookingId, payload.p_id, payload.prebook_id, payload.prebookId),
    room_id: readId(payload.room_id, payload.roomId, payload.carport_id, payload.carportId),
    start_at: normalizeDateTime(payload.start_at, payload.startAt, payload.start_time, payload.startTime),
    end_at: normalizeDateTime(payload.end_at, payload.endAt, payload.end_time, payload.endTime),
  };
}

export function adaptLegacyBookingRenewalPayload(payload: Record<string, unknown> = {}): Record<string, unknown> {
  const payType = readNumber(payload.pay_type, payload.payType);

  return {
    order_id: readId(payload.order_id, payload.orderId),
    room_id: readId(payload.room_id, payload.roomId, payload.carport_id, payload.carportId),
    package_plan_id: readId(payload.package_plan_id, payload.packagePlanId, payload.plan_id, payload.planId),
    member_card_id: readId(payload.member_card_id, payload.memberCardId),
    card_id: readId(payload.card_id, payload.cardId),
    play_type: readNumber(payload.play_type, payload.playType) || undefined,
    channel: readString(payload.channel) || (payType === 2 ? 'balance' : 'wechat'),
  };
}

export function adaptLegacyRoomAvailableSlotQuery(query: Record<string, unknown> = {}): Record<string, unknown> {
  return {
    date: readNullableString(query.date),
    start_at: normalizeDateTime(query.start_at, query.startAt, query.start_time, query.startTime),
    duration_minutes: readNumber(query.duration_minutes, query.durationMinutes, query.duration, query.play_time) || undefined,
    slot_count: readNumber(query.slot_count, query.slotCount) || undefined,
    interval_minutes: readNumber(query.interval_minutes, query.intervalMinutes, query.interval) || undefined,
    is_now: readBoolean(query.is_now, query.isNow),
  };
}

export function adaptLegacyBookingSharePayload(payload: Record<string, unknown> = {}): Record<string, unknown> {
  return {
    reservation_no: readNullableString(payload.reservation_no, payload.reservationNo),
    order_id: readId(payload.order_id, payload.orderId, payload.game_order_id, payload.gameOrderId),
    share_code: readNullableString(payload.share_code, payload.shareCode),
    share_token: readNullableString(payload.share_token, payload.shareToken),
  };
}

export function adaptLegacyBookingShareVisitPayload(payload: Record<string, unknown> = {}): Record<string, unknown> {
  return {
    share_code: readNullableString(payload.share_code, payload.shareCode),
    order_id: readId(payload.order_id, payload.orderId, payload.game_order_id, payload.gameOrderId),
  };
}
