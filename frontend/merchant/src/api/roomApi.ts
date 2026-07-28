import {
  adaptLegacyRoomCategoryPayload,
  adaptLegacyRoomPayload,
  adaptLegacyRoomQuery,
  normalizeRoom,
  normalizeRoomCategory,
  normalizeRoomCategoryList,
  normalizeRoomList,
} from './compat/storeRoomCompat';
import { http, type QueryParams, type RequestOptions } from './http';
import type { Room, RoomCategory, RoomCategoryListResponse, RoomListResponse } from './types/storeRoom';

export interface MerchantRoomQuery extends Record<string, unknown> {
  category_id?: string | number;
  categoryId?: string | number;
  cate_id?: string | number;
  cateId?: string | number;
  carport_cate_id?: string | number;
  carportCateId?: string | number;
  room_state?: string;
  roomState?: string;
  status?: string;
  business_type?: string;
  businessType?: string;
  typeTab?: string | number;
  page?: number;
  page_size?: number;
}

export const roomApi = {
  list(storeId: string | number, query: MerchantRoomQuery = {}, options: RequestOptions = {}): Promise<RoomListResponse> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyRoomQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>(`/stores/${encodeURIComponent(String(storeId))}/rooms`, {
        ...options,
        storeId,
        query: normalizedQuery,
      })
      .then(normalizeRoomList);
  },

  board(storeId: string | number, query: MerchantRoomQuery = {}, options: RequestOptions = {}): Promise<RoomListResponse> {
    return roomApi.list(storeId, query, options);
  },

  detail(roomId: string | number, options: RequestOptions = {}): Promise<Room> {
    return http.get<unknown>(`/rooms/${encodeURIComponent(String(roomId))}`, options).then(normalizeRoom);
  },

  update(roomId: string | number, payload: Record<string, unknown>, options: RequestOptions = {}): Promise<Room> {
    return http
      .patch<unknown>(`/rooms/${encodeURIComponent(String(roomId))}`, adaptLegacyRoomPayload(payload), options)
      .then(normalizeRoom);
  },

  categories(
    storeId: string | number,
    query: MerchantRoomQuery = {},
    options: RequestOptions = {},
  ): Promise<RoomCategoryListResponse> {
    const normalizedQuery: QueryParams = {
      ...(adaptLegacyRoomQuery(query) as QueryParams),
      ...((options.query || {}) as QueryParams),
    };

    return http
      .get<unknown>(`/stores/${encodeURIComponent(String(storeId))}/room-categories`, {
        ...options,
        storeId,
        query: normalizedQuery,
      })
      .then(normalizeRoomCategoryList);
  },

  createCategory(
    storeId: string | number,
    payload: Record<string, unknown>,
    options: RequestOptions = {},
  ): Promise<RoomCategory> {
    return http
      .post<unknown>(`/stores/${encodeURIComponent(String(storeId))}/room-categories`, adaptLegacyRoomCategoryPayload(payload), {
        ...options,
        storeId,
      })
      .then(normalizeRoomCategory);
  },

  updateCategory(categoryId: string | number, payload: Record<string, unknown>, options: RequestOptions = {}): Promise<RoomCategory> {
    return http
      .patch<unknown>(`/room-categories/${encodeURIComponent(String(categoryId))}`, adaptLegacyRoomCategoryPayload(payload), options)
      .then(normalizeRoomCategory);
  },
};

export default roomApi;
