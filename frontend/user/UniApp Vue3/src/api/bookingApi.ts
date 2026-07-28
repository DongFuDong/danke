import {
  adaptLegacyBookingCreatePayload,
  adaptLegacyBookingListQuery,
  adaptLegacyBookingPaymentPayload,
  adaptLegacyBookingRenewalPayload,
  adaptLegacyBookingReschedulePayload,
  adaptLegacyBookingSharePayload,
  adaptLegacyBookingShareVisitPayload,
  adaptLegacyRoomAvailableSlotQuery,
  normalizeBookingActionResponse,
  normalizeBookingDetailEnvelope,
  normalizeBookingPricePreview,
  normalizeBookingReservationList,
  normalizeBookingRoomCardList,
  normalizeBookingShareLink,
  normalizeBookingShareVisitorList,
  normalizeBookingSlotCalendar,
} from './compat/bookingCompat';
import { ApiError, http, type QueryParams, type RequestOptions } from './http';
import { priceApi, type PricePreviewQuery } from './priceApi';
import { roomApi, type UserRoomListQuery } from './roomApi';
import type {
  BookingActionResponse,
  BookingDetailEnvelope,
  BookingPricePreview,
  BookingReservationListResponse,
  BookingResourceType,
  BookingRoomCardListResponse,
  BookingShareLink,
  BookingShareVisitorListResponse,
  BookingSlotCalendar,
} from './types/booking';

/**
 * @typedef {import('./types/booking').BookingRoomCard} BookingRoomCard
 * @typedef {import('./types/booking').BookingSlotCalendar} BookingSlotCalendar
 * @typedef {import('./types/booking').BookingPricePreview} BookingPricePreview
 * @typedef {import('./types/booking').BookingDetailEnvelope} BookingDetailEnvelope
 * @typedef {import('./types/booking').BookingShareLink} BookingShareLink
 * @typedef {import('./types/booking').BookingShareVisitor} BookingShareVisitor
 */

const BOOKING_SHARE_CONTEXT_STORAGE_KEY = 'supereggshell-booking-share-context';
const SHARE_TOKEN_HEADER = 'X-Share-Token';
const READONLY_SHARE_ERROR_CODE = 46051;

type UnknownRecord = Record<string, unknown>;

interface UniRuntimeStorage {
  getStorageSync?: (key: string) => unknown;
  setStorageSync?: (key: string, value: unknown) => void;
  removeStorageSync?: (key: string) => void;
}

export interface BookingRequestOptions extends RequestOptions {
  shareToken?: string | null;
  persistShareToken?: boolean;
}

export interface BookingShareContext extends Record<string, unknown> {
  shareToken: string;
  shareCode?: string | null;
  reservationNo?: string | null;
  resourceType?: BookingResourceType;
  readonly: boolean;
}

export interface BookingListQuery extends Record<string, unknown> {
  page?: number;
  page_size?: number;
  pageSize?: number;
  status?: string;
  store_id?: string | number;
  storeId?: string | number;
  keyword?: string;
  search?: string;
}

export interface BookingSlotQuery extends Record<string, unknown> {
  date?: string;
  start_at?: string;
  startAt?: string;
  start_time?: string;
  startTime?: string;
  duration_minutes?: number;
  durationMinutes?: number;
  duration?: number;
  play_time?: number;
  slot_count?: number;
  slotCount?: number;
  interval_minutes?: number;
  intervalMinutes?: number;
  interval?: number;
  is_now?: boolean;
  isNow?: boolean;
}

export interface BookingPaymentPayload extends Record<string, unknown> {
  channel?: string;
  pay_type?: number;
  payType?: number;
  payer_id?: string | number;
  payerId?: string | number;
  member_id?: string | number;
  memberId?: string | number;
  wallet_amount?: string | number;
  walletAmount?: string | number;
  member_card_id?: string | number;
  memberCardId?: string | number;
  card_id?: string | number;
  cardId?: string | number;
}

export interface BookingShareLinkPayload extends Record<string, unknown> {
  share_code?: string;
  shareCode?: string;
  share_token?: string;
  shareToken?: string;
  order_id?: string | number;
  orderId?: string | number;
  game_order_id?: string | number;
  gameOrderId?: string | number;
  expire_hours?: number;
  expireHours?: number;
}

export interface BookingShareVisitPayload extends Record<string, unknown> {
  share_code?: string;
  shareCode?: string;
  order_id?: string | number;
  orderId?: string | number;
  game_order_id?: string | number;
  gameOrderId?: string | number;
  reservation_no?: string;
  reservationNo?: string;
}

function getUniRuntime(): UniRuntimeStorage | undefined {
  return (globalThis as { uni?: UniRuntimeStorage }).uni;
}

function isRecord(payload: unknown): payload is UnknownRecord {
  return typeof payload === 'object' && payload !== null;
}

function readStorage(key: string): unknown {
  const uniRuntime = getUniRuntime();

  if (uniRuntime?.getStorageSync) {
    try {
      return uniRuntime.getStorageSync(key);
    } catch (error) {
      console.warn(`Failed to read "${key}" from UniApp storage.`, error);
    }
  }

  if (typeof globalThis.localStorage !== 'undefined') {
    try {
      return globalThis.localStorage.getItem(key);
    } catch (error) {
      console.warn(`Failed to read "${key}" from localStorage.`, error);
    }
  }

  return null;
}

function writeStorage(key: string, value: unknown): void {
  const uniRuntime = getUniRuntime();

  if (uniRuntime?.setStorageSync) {
    try {
      uniRuntime.setStorageSync(key, value);
      return;
    } catch (error) {
      console.warn(`Failed to write "${key}" into UniApp storage.`, error);
    }
  }

  if (typeof globalThis.localStorage !== 'undefined') {
    try {
      const normalized = typeof value === 'string' ? value : JSON.stringify(value);
      globalThis.localStorage.setItem(key, normalized);
    } catch (error) {
      console.warn(`Failed to write "${key}" into localStorage.`, error);
    }
  }
}

function removeStorage(key: string): void {
  const uniRuntime = getUniRuntime();

  if (uniRuntime?.removeStorageSync) {
    try {
      uniRuntime.removeStorageSync(key);
      return;
    } catch (error) {
      console.warn(`Failed to remove "${key}" from UniApp storage.`, error);
    }
  }

  if (typeof globalThis.localStorage !== 'undefined') {
    try {
      globalThis.localStorage.removeItem(key);
    } catch (error) {
      console.warn(`Failed to remove "${key}" from localStorage.`, error);
    }
  }
}

function readString(...values: unknown[]): string {
  for (const value of values) {
    if (typeof value === 'string' && value.trim() !== '') {
      return value.trim();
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

function readReservationNoFromPayload(payload: unknown): string | null {
  if (!isRecord(payload)) {
    return null;
  }

  return readNullableString(
    payload.reservation_no,
    payload.reservationNo,
    isRecord(payload.reservation) ? payload.reservation.reservation_no : null,
    isRecord(payload.reservation) ? payload.reservation.reservationNo : null,
    isRecord(payload.detail) && isRecord(payload.detail.reservation) ? payload.detail.reservation.reservation_no : null,
    isRecord(payload.detail) && isRecord(payload.detail.reservation) ? payload.detail.reservation.reservationNo : null,
  );
}

function toShareContext(payload: unknown): BookingShareContext | null {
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
    resourceType: readString(payload.resourceType, payload.resource_type) || 'booking',
    readonly: payload.readonly !== false,
  };
}

function mergeShareSummary(detail: BookingDetailEnvelope, shareLink: BookingShareLink | null): BookingDetailEnvelope {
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
      share_path: shareLink.share_path ?? detail.share_summary.share_path ?? null,
    },
  };
}

function paymentIntentPayload(
  resourceType: 'booking' | 'booking_renewal',
  resourceNo: string,
  payload: BookingPaymentPayload = {},
): Record<string, unknown> {
  const adapted = adaptLegacyBookingPaymentPayload(payload);

  return {
    scene: resourceType === 'booking_renewal' ? 'reservation_renewal' : 'reservation',
    resource_type: resourceType,
    resource_no: resourceNo,
    channel: adapted.channel,
    payer_id: adapted.payer_id,
    wallet_amount: adapted.wallet_amount,
    member_card_id: adapted.member_card_id,
    card_id: adapted.card_id,
  };
}

function resolveShareToken(options: BookingRequestOptions = {}, reservationNo?: string): string | null {
  const explicitToken = readNullableString(options.shareToken);

  if (explicitToken) {
    return explicitToken;
  }

  const shareContext = readBookingShareContext();

  if (!shareContext?.shareToken) {
    return null;
  }

  if (
    reservationNo
    && shareContext.reservationNo
    && String(shareContext.reservationNo) !== String(reservationNo)
  ) {
    return null;
  }

  return shareContext.shareToken;
}

function withShareToken(options: BookingRequestOptions = {}, reservationNo?: string): BookingRequestOptions {
  const shareToken = resolveShareToken(options, reservationNo);

  if (!shareToken) {
    return {
      ...options,
    };
  }

  return {
    ...options,
    headers: {
      ...(options.headers || {}),
      [SHARE_TOKEN_HEADER]: shareToken,
    },
  };
}

function assertWritable(methodName: string, reservationNo?: string, options: BookingRequestOptions = {}): void {
  const explicitToken = readNullableString(options.shareToken);
  const shareContext = readBookingShareContext();
  const storedToken = shareContext?.shareToken || null;
  const matchesReservation =
    !reservationNo
    || !shareContext?.reservationNo
    || String(shareContext.reservationNo) === String(reservationNo);

  if (!explicitToken && !(storedToken && matchesReservation)) {
    return;
  }

  throw new ApiError('Shared booking access is read-only.', {
    code: READONLY_SHARE_ERROR_CODE,
    kind: 'BUSINESS',
    payload: {
      readonly: true,
      method: methodName,
      reservation_no: reservationNo || null,
      share_token: explicitToken || storedToken || null,
    },
  });
}

export function readBookingShareContext(): BookingShareContext | null {
  const payload = readStorage(BOOKING_SHARE_CONTEXT_STORAGE_KEY);

  if (typeof payload === 'string' && payload.trim() !== '') {
    try {
      return toShareContext(JSON.parse(payload));
    } catch {
      return null;
    }
  }

  return toShareContext(payload);
}

export function saveBookingShareContext(context: BookingShareContext | null): BookingShareContext | null {
  if (!context?.shareToken) {
    clearBookingShareContext();
    return null;
  }

  writeStorage(BOOKING_SHARE_CONTEXT_STORAGE_KEY, context);
  return context;
}

export function clearBookingShareContext(): void {
  removeStorage(BOOKING_SHARE_CONTEXT_STORAGE_KEY);
}

export function readBookingShareToken(): string | null {
  return readBookingShareContext()?.shareToken || null;
}

function persistShareContext(
  shareLink: BookingShareLink | null,
  detail: BookingDetailEnvelope | null,
  options: BookingRequestOptions = {},
): void {
  if (options.persistShareToken === false) {
    return;
  }

  const detailShareToken = detail?.share_summary.shareToken ?? detail?.share_summary.share_token ?? null;
  const shareToken = shareLink?.shareToken ?? shareLink?.share_token ?? detailShareToken ?? null;

  if (!shareToken) {
    return;
  }

  saveBookingShareContext({
    shareToken,
    shareCode:
      shareLink?.shareCode
      ?? shareLink?.share_code
      ?? detail?.share_summary.shareCode
      ?? detail?.share_summary.share_code
      ?? null,
    reservationNo:
      shareLink?.reservationNo
      ?? shareLink?.reservation_no
      ?? detail?.reservation.reservationNo
      ?? detail?.reservation.reservation_no
      ?? null,
    resourceType: detail?.resource_type ?? 'booking',
    readonly: shareLink?.readonly ?? detail?.share_summary.readonly ?? true,
  });
}

export const bookingApi = {
  getBookableRooms(
    storeId: string | number,
    query: UserRoomListQuery = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingRoomCardListResponse> {
    return roomApi.list(storeId, query, options).then(normalizeBookingRoomCardList);
  },

  getRoomAvailableSlots(
    roomId: string | number,
    query: BookingSlotQuery = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingSlotCalendar> {
    const normalizedQuery = adaptLegacyRoomAvailableSlotQuery(query);

    return roomApi
      .reservationSlots(roomId, normalizedQuery, options)
      .then((payload) => normalizeBookingSlotCalendar(payload, normalizedQuery));
  },

  previewBookingPrice(
    roomId: string | number,
    query: PricePreviewQuery = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingPricePreview> {
    return priceApi.preview(roomId, query, options).then(normalizeBookingPricePreview);
  },

  createBooking(
    payload: Record<string, unknown> = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('createBooking', undefined, options);

    return http
      .post<unknown>('/reservations', adaptLegacyBookingCreatePayload(payload), options)
      .then(normalizeBookingActionResponse);
  },

  createBookingPayment(
    reservationNo: string,
    payload: BookingPaymentPayload = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('createBookingPayment', reservationNo, options);

    return http
      .post<unknown>('/payments', paymentIntentPayload('booking', reservationNo, payload), options)
      .then(normalizeBookingActionResponse);
  },

  getBookingList(
    query: BookingListQuery = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingReservationListResponse> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyBookingListQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>('/reservations', {
        ...options,
        query: normalizedQuery,
      })
      .then(normalizeBookingReservationList);
  },

  getBookingDetail(
    reservationNo: string,
    options: BookingRequestOptions = {},
  ): Promise<BookingDetailEnvelope> {
    const requestOptions = withShareToken(options, reservationNo);
    const activeShareToken = resolveShareToken(requestOptions, reservationNo);

    return http
      .get<unknown>(`/reservations/${encodeURIComponent(reservationNo)}`, requestOptions)
      .then((payload) => {
        const detail = normalizeBookingDetailEnvelope(payload);
        const responseShareLink = normalizeBookingShareLink(payload);
        const effectiveShareLink = activeShareToken && !responseShareLink.shareToken && !responseShareLink.share_token
          ? {
              ...responseShareLink,
              shareToken: activeShareToken,
              share_token: activeShareToken,
              reservationNo: responseShareLink.reservationNo ?? responseShareLink.reservation_no ?? reservationNo,
              reservation_no: responseShareLink.reservation_no ?? responseShareLink.reservationNo ?? reservationNo,
              readonly: true,
            }
          : responseShareLink;

        persistShareContext(effectiveShareLink, detail, requestOptions);
        return mergeShareSummary(detail, effectiveShareLink);
      });
  },

  startBooking(
    reservationNo: string,
    payload: Record<string, unknown> = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('startBooking', reservationNo, options);

    return http
      .post<unknown>(`/reservations/${encodeURIComponent(reservationNo)}/start`, payload, options)
      .then(normalizeBookingActionResponse);
  },

  cancelBooking(
    reservationNo: string,
    payload: Record<string, unknown> = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('cancelBooking', reservationNo, options);

    return http
      .post<unknown>(`/reservations/${encodeURIComponent(reservationNo)}/cancel`, payload, options)
      .then(normalizeBookingActionResponse);
  },

  previewBookingReschedule(
    reservationNo: string,
    payload: Record<string, unknown> = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    return http
      .post<unknown>(
        `/reservations/${encodeURIComponent(reservationNo)}/reschedule-previews`,
        adaptLegacyBookingReschedulePayload(payload),
        options,
      )
      .then(normalizeBookingActionResponse);
  },

  confirmBookingReschedule(
    reservationNo: string,
    payload: Record<string, unknown> = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('confirmBookingReschedule', reservationNo, options);

    return http
      .post<unknown>(
        `/reservations/${encodeURIComponent(reservationNo)}/reschedules`,
        adaptLegacyBookingReschedulePayload(payload),
        options,
      )
      .then(normalizeBookingActionResponse);
  },

  previewBookingRenew(
    reservationNo: string,
    payload: Record<string, unknown> = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    return http
      .post<unknown>(
        `/reservations/${encodeURIComponent(reservationNo)}/renew-previews`,
        adaptLegacyBookingRenewalPayload(payload),
        options,
      )
      .then(normalizeBookingActionResponse);
  },

  createBookingRenewal(
    reservationNo: string,
    payload: Record<string, unknown> = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('createBookingRenewal', reservationNo, options);

    return http
      .post<unknown>(
        `/reservations/${encodeURIComponent(reservationNo)}/renewals`,
        adaptLegacyBookingRenewalPayload(payload),
        options,
      )
      .then(normalizeBookingActionResponse);
  },

  createBookingRenewalPayment(
    reservationNo: string,
    payload: BookingPaymentPayload = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('createBookingRenewalPayment', reservationNo, options);

    return http
      .post<unknown>('/payments', paymentIntentPayload('booking_renewal', reservationNo, payload), options)
      .then(normalizeBookingActionResponse);
  },

  createBookingShareLink(
    reservationNo: string,
    payload: BookingShareLinkPayload = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('createBookingShareLink', reservationNo, options);

    const body = {
      ...adaptLegacyBookingSharePayload(payload),
      expire_hours: readNumber(payload.expire_hours, payload.expireHours) || undefined,
    };

    return http
      .post<unknown>(
        `/reservations/${encodeURIComponent(reservationNo)}/share-links`,
        body,
        options,
      )
      .then((response) => {
        const action = normalizeBookingActionResponse(response);
        const shareLink = normalizeBookingShareLink(response);

        if (shareLink.shareCode || shareLink.share_code || shareLink.shareToken || shareLink.share_token) {
          action.shareLink = shareLink;
        }

        return action;
      });
  },

  getBookingShareVisitors(
    reservationNo: string,
    options: BookingRequestOptions = {},
  ): Promise<BookingShareVisitorListResponse> {
    return http
      .get<unknown>(
        `/reservations/${encodeURIComponent(reservationNo)}/share-visitors`,
        withShareToken(options, reservationNo),
      )
      .then(normalizeBookingShareVisitorList);
  },

  removeBookingShareVisitor(
    reservationNo: string,
    visitorId: string | number,
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('removeBookingShareVisitor', reservationNo, options);

    return http
      .delete<unknown>(
        `/reservations/${encodeURIComponent(reservationNo)}/share-visitors/${encodeURIComponent(String(visitorId))}`,
        options,
      )
      .then(normalizeBookingActionResponse);
  },

  cancelBookingShareLink(
    reservationNo: string,
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    assertWritable('cancelBookingShareLink', reservationNo, options);

    return http
      .delete<unknown>(`/reservations/${encodeURIComponent(reservationNo)}/share-links`, options)
      .then((response) => {
        const action = normalizeBookingActionResponse(response);
        const shareContext = readBookingShareContext();

        if (!shareContext?.reservationNo || String(shareContext.reservationNo) === String(reservationNo)) {
          clearBookingShareContext();
        }

        return action;
      });
  },

  async visitBookingShareLink(
    payload: BookingShareVisitPayload = {},
    options: BookingRequestOptions = {},
  ): Promise<BookingActionResponse> {
    const visitPayload = adaptLegacyBookingShareVisitPayload(payload);
    const response = await http.post<unknown>('/reservation-share-visits', visitPayload, options);
    const action = normalizeBookingActionResponse(response);
    const shareLink = normalizeBookingShareLink(response);
    let detail = action.detail || null;

    if (shareLink.shareToken && shareLink.shareToken !== '') {
      const detailReservationNo =
        shareLink.reservationNo
        ?? shareLink.reservation_no
        ?? readNullableString(payload.reservation_no, payload.reservationNo)
        ?? readReservationNoFromPayload(response);

      if (detailReservationNo) {
        detail = await bookingApi.getBookingDetail(detailReservationNo, {
          ...options,
          shareToken: shareLink.shareToken,
          persistShareToken: true,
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
      reservation: detail?.reservation ?? action.reservation,
    };
  },
};

export default bookingApi;
