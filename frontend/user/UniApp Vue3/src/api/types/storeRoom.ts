import type { ListResponse, PaginationMeta } from './common';

export type RoomState =
  | 'idle'
  | 'in_use'
  | 'maintenance'
  | 'renovation'
  | 'locked'
  | 'cleaning'
  | 'pending_cleaning'
  | 'reserved'
  | string;

export interface StoreImage extends Record<string, unknown> {
  id?: string | number | null;
  url: string;
  type: string;
  sort: number;
  isCover: boolean;
}

export interface Store extends Record<string, unknown> {
  id?: string | number | null;
  storeId?: string | number | null;
  store_id?: string | number | null;
  storeName: string;
  store_name: string;
  address?: string | null;
  distance?: number;
  distanceText?: string | null;
  cover?: string | null;
  pics: string[];
  mapPics: string[];
  wifiName?: string | null;
  wifiPassword?: string | null;
  businessStatus: string;
  effectiveStatus?: string | null;
  manualStatus?: string | null;
  images: StoreImage[];
  authList: string[];
  legacy: {
    store_name: string;
    authList: string[];
  };
}

export interface RoomCategory extends Record<string, unknown> {
  id?: string | number | null;
  categoryId?: string | number | null;
  category_id?: string | number | null;
  categoryName: string;
  category_name: string;
  cateName: string;
  cate_name: string;
  roomType?: string | null;
  roomCount: number;
  availableRoomCount: number;
  businessType?: string | null;
}

export interface PriceSegment extends Record<string, unknown> {
  id?: string | number | null;
  start: string;
  end: string;
  price: number;
  originalPrice?: number;
  depositAmount: number;
  minimumChargeAmount: number;
  minimumChargeDurationSeconds: number;
  secondInterval?: number;
}

export interface PriceRule extends Record<string, unknown> {
  id?: string | number | null;
  ruleId?: string | number | null;
  ruleName: string;
  businessType?: string | null;
  categoryId?: string | number | null;
  currentPrice?: number;
  depositAmount?: number;
  minimumChargeAmount?: number;
  segments: PriceSegment[];
}

export interface PackagePricePlan extends Record<string, unknown> {
  id?: string | number | null;
  title: string;
  price: number;
  durationMinutes: number;
  giftMinutes: number;
}

export interface Room extends Record<string, unknown> {
  id?: string | number | null;
  roomId?: string | number | null;
  room_id?: string | number | null;
  roomName: string;
  room_name: string;
  carportName: string;
  carport_name: string;
  roomState: RoomState;
  room_state: RoomState;
  categoryId?: string | number | null;
  category_id?: string | number | null;
  categoryName?: string | null;
  category_name?: string | null;
  cateName?: string | null;
  cate_name?: string | null;
  businessType?: string | null;
  features: string[];
  cover?: string | null;
  gallery: string[];
  currentPrice?: number;
  segmentPriceRules: PriceRule[];
  packagePricePlans: PackagePricePlan[];
  depositAmount?: number;
  minimumChargeAmount?: number;
  reservationSlots: Array<Record<string, unknown>>;
  legacy: {
    carport_name: string;
    cate_name?: string | null;
  };
}

export interface BusinessHoursValidationResult extends Record<string, unknown> {
  valid: boolean;
  isOpen: boolean;
  reason?: string | null;
  nextOpenAt?: string | null;
}

export type StoreListResponse = ListResponse<Store>;
export type RoomListResponse = ListResponse<Room>;
export type RoomCategoryListResponse = ListResponse<RoomCategory>;
export type PackagePricePlanListResponse = ListResponse<PackagePricePlan>;

export type { ListResponse, PaginationMeta };
