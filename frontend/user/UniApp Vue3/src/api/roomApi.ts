import {
  adaptLegacyRoomListQuery,
  normalizeRoom,
  normalizeRoomCategoryList,
  normalizeRoomList,
} from './compat/storeRoomCompat';
import { http, type QueryParams, type RequestOptions } from './http';
import type { Room, RoomCategoryListResponse, RoomListResponse } from './types/storeRoom';

export interface UserRoomListQuery extends Record<string, unknown> {
  category_id?: string | number;
  categoryId?: string | number;
  cate_id?: string | number;
  cateId?: string | number;
  carport_cate_id?: string | number;
  carportCateId?: string | number;
  business_type?: string;
  businessType?: string;
  typeTab?: string | number;
  room_state?: string;
  roomState?: string;
  status?: string;
  page?: number;
  page_size?: number;
}

export interface ReservationSlotQuery extends Record<string, unknown> {
  date?: string;
  start_at?: string;
  startAt?: string;
  duration_minutes?: number;
  durationMinutes?: number;
}

export const roomApi = {
  list(storeId: string | number, query: UserRoomListQuery = {}, options: RequestOptions = {}): Promise<RoomListResponse> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyRoomListQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>(`/stores/${encodeURIComponent(String(storeId))}/rooms`, {
        ...options,
        query: normalizedQuery,
      })
      .then(normalizeRoomList);
  },

  categories(
    storeId: string | number,
    query: UserRoomListQuery = {},
    options: RequestOptions = {},
  ): Promise<RoomCategoryListResponse> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyRoomListQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>(`/stores/${encodeURIComponent(String(storeId))}/room-categories`, {
        ...options,
        query: normalizedQuery,
      })
      .then(normalizeRoomCategoryList);
  },

  detail(roomId: string | number, options: RequestOptions = {}): Promise<Room> {
    return http.get<unknown>(`/rooms/${encodeURIComponent(String(roomId))}`, options).then(normalizeRoom);
  },

  reservationSlots(roomId: string | number, query: ReservationSlotQuery = {}, options: RequestOptions = {}) {
    const normalizedQuery: QueryParams = {
      ...(query as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http.get<Record<string, unknown>>(`/rooms/${encodeURIComponent(String(roomId))}/reservation-slots`, {
      ...options,
      query: normalizedQuery,
    });
  },
};

export default roomApi;
