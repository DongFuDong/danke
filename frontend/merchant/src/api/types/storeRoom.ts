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
  | 'disabled'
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
  contactPhone?: string | null;
  businessStatus: string;
  effectiveStatus?: string | null;
  manualStatus?: string | null;
  authList: string[];
  images: StoreImage[];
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
  businessType?: string | null;
  roomCount: number;
  availableRoomCount: number;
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
  roomStateText: string;
  room_state_text: string;
  categoryId?: string | number | null;
  categoryName?: string | null;
  category_name?: string | null;
  cateName?: string | null;
  cate_name?: string | null;
  roomType?: string | null;
  businessType?: string | null;
  featureNames: string[];
  lastOrderEndAt?: string | null;
  currentOrder?: Record<string, unknown> | null;
  nextReservation?: Record<string, unknown> | null;
  availableActions: string[];
  legacy: {
    carport_name: string;
    cate_name?: string | null;
  };
}

export interface MerchantDashboard extends Record<string, unknown> {
  total: number;
  idle: number;
  inUse: number;
  cleaning: number;
  maintenance: number;
  locked: number;
  revenueAmount?: number;
  orderCount?: number;
  pendingCount?: number;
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
