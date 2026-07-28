import { attachLegacyMerchantBoardRoomCompat, type CompatibleMerchantBoardRoom } from './compat/orderCompat';
import { roomApi } from './roomApi';
import { storeApi } from './storeApi';
import type { RequestOptions } from './http';

export interface MerchantBoardRoomQuery extends Record<string, unknown> {
  room_type?: string;
  category_id?: string | number;
  status?: string;
  include_devices?: boolean;
  include_current_order?: boolean;
  include_next_reservation?: boolean;
}

export interface MerchantBoardRoomResource extends Record<string, unknown> {
  room?: Record<string, unknown>;
  current_order?: Record<string, unknown> | null;
  next_reservation?: Record<string, unknown> | null;
  available_actions?: string[];
}

export interface MerchantBoardStat extends Record<string, unknown> {
  total?: number;
  idle?: number;
  in_use?: number;
  cleaning?: number;
}

export interface MerchantBoardRoomsResponse {
  items: Array<CompatibleMerchantBoardRoom<MerchantBoardRoomResource>>;
  stat: MerchantBoardStat;
}

function normalizeBoardItem(item: MerchantBoardRoomResource): CompatibleMerchantBoardRoom<MerchantBoardRoomResource> {
  return attachLegacyMerchantBoardRoomCompat(item);
}

function normalizeBoardPayload(payload: unknown): MerchantBoardRoomsResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      stat: {},
    };
  }

  const record = payload as Record<string, unknown>;
  const items = Array.isArray(record.items) ? record.items : [];
  const stat = typeof record.stat === 'object' && record.stat !== null ? (record.stat as MerchantBoardStat) : {};

  return {
    items: items.map((item) => normalizeBoardItem(item as MerchantBoardRoomResource)),
    stat,
  };
}

export const boardApi = {
  dashboard(storeId: string | number, options: RequestOptions = {}) {
    return storeApi.dashboard(storeId, options);
  },

  rooms(storeId: string | number, query: MerchantBoardRoomQuery = {}, options: RequestOptions = {}) {
    return roomApi
      .list(storeId, query, options)
      .then((payload) => normalizeBoardPayload({
        items: payload.items,
        stat: {},
      }));
  },

  refresh(storeId: string | number, query: MerchantBoardRoomQuery = {}, options: RequestOptions = {}) {
    return boardApi.rooms(storeId, query, options);
  },
};

export default boardApi;
