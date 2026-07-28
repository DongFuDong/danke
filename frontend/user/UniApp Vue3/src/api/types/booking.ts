import type { ListResponse, PaginationMeta } from './common';

export type BookingResourceType = 'booking' | 'order' | string;

export type BookingSlotStatus =
  | 'available'
  | 'sold'
  | 'reserved'
  | 'out_of_business_hours'
  | 'disabled'
  | string;

export interface BookingRoomCard extends Record<string, unknown> {
  id?: string | number | null;
  roomId?: string | number | null;
  room_id?: string | number | null;
  roomName: string;
  room_name: string;
  carportName: string;
  carport_name: string;
  storeId?: string | number | null;
  store_id?: string | number | null;
  storeName?: string | null;
  store_name?: string | null;
  roomState: string;
  room_state: string;
  businessType?: string | null;
  cover?: string | null;
  currentPrice?: number;
  features: string[];
  packagePricePlans: Array<Record<string, unknown>>;
  reservationSummary: {
    nextAvailableAt?: string | null;
    slotStatusSummary?: string | null;
  };
  legacy: {
    carport_name: string;
    room_state: string;
  };
}

export interface BookingSlotItem extends Record<string, unknown> {
  value: string;
  display: string;
  startAt: string;
  start_at: string;
  endAt: string;
  end_at: string;
  status: BookingSlotStatus;
  clickable: boolean;
  nextDay: boolean;
  hour: number;
  minute: number;
  reason?: string | null;
}

export interface BookingSlotCalendar extends Record<string, unknown> {
  roomId?: string | number | null;
  room_id?: string | number | null;
  date: string;
  intervalMinutes: number;
  interval_minutes: number;
  slotCount: number;
  slot_count: number;
  suggestedStartAt?: string | null;
  suggestedEndAt?: string | null;
  slots: BookingSlotItem[];
  rawBookedRanges: Array<[string, string]>;
  raw_booked_ranges: Array<[string, string]>;
}

export interface BookingPricePreview extends Record<string, unknown> {
  roomId?: string | number | null;
  room_id?: string | number | null;
  ruleId?: string | number | null;
  rule_id?: string | number | null;
  ruleName: string;
  totalAmount: number;
  total_amount: number;
  actualPayment: number;
  actual_payment: number;
  depositAmount: number;
  deposit_amount: number;
  minimumChargeAmount: number;
  minimum_charge_amount: number;
  durationMinutes: number;
  duration_minutes: number;
  status: string;
  statusText: string;
  status_text: string;
  segments: Array<Record<string, unknown>>;
}

export interface BookingShareVisitor extends Record<string, unknown> {
  id?: string | number | null;
  visitorId?: string | number | null;
  visitor_id?: string | number | null;
  visitorMemberId?: string | number | null;
  visitor_member_id?: string | number | null;
  nickname: string;
  visitorNickname: string;
  visitor_nickname: string;
  headimg?: string | null;
  visitorHeadimg?: string | null;
  visitor_headimg?: string | null;
  visitedAt?: string | null;
  visited_at?: string | null;
}

export interface BookingShareLink extends Record<string, unknown> {
  shareCode?: string | null;
  share_code?: string | null;
  shareToken?: string | null;
  share_token?: string | null;
  sharePath?: string | null;
  share_path?: string | null;
  reservationNo?: string | null;
  reservation_no?: string | null;
  readonly: boolean;
  expiresAt?: string | null;
  expires_at?: string | null;
}

export interface BookingReservationRecord extends Record<string, unknown> {
  id?: string | number | null;
  reservationId?: string | number | null;
  reservation_id?: string | number | null;
  reservationNo: string;
  reservation_no: string;
  legacyBookingId?: string | number | null;
  legacy_booking_id?: string | number | null;
  prebookId?: string | number | null;
  prebook_id?: string | number | null;
  orderId?: string | number | null;
  order_id?: string | number | null;
  gameOrderId?: string | number | null;
  game_order_id?: string | number | null;
  status: string;
  statusText: string;
  status_text: string;
  storeId?: string | number | null;
  store_id?: string | number | null;
  storeName?: string | null;
  store_name?: string | null;
  roomId?: string | number | null;
  room_id?: string | number | null;
  roomName?: string | null;
  room_name?: string | null;
  carportName?: string | null;
  carport_name?: string | null;
  startAt?: string | null;
  start_at?: string | null;
  endAt?: string | null;
  end_at?: string | null;
  startTime?: string | null;
  endTime?: string | null;
  createTime?: string | null;
  create_time?: string | null;
  cardName?: string | null;
  card_name?: string | null;
  actualPayment?: string | null;
  actual_payment?: string | null;
  shareCode?: string | null;
  share_code?: string | null;
  available_actions: string[];
  legacy: {
    reservationId?: string | number | null;
    prebookId?: string | number | null;
    prebook_id?: string | number | null;
    status_text: string;
    statusText: string;
    room_name?: string | null;
    carportName?: string | null;
    store_name?: string | null;
    storeName?: string | null;
  };
}

export interface BookingDetailDisplay extends Record<string, unknown> {
  title: string;
  subtitle?: string | null;
  storeName?: string | null;
  store_name?: string | null;
  roomName?: string | null;
  room_name?: string | null;
  status: string;
  statusText: string;
  status_text: string;
  startAt?: string | null;
  start_at?: string | null;
  endAt?: string | null;
  end_at?: string | null;
  startDate?: string | null;
  startTime?: string | null;
  endDate?: string | null;
  endTime?: string | null;
  actualPayment?: string | null;
  actual_payment?: string | null;
}

export interface BookingShareSummary extends Record<string, unknown> {
  readonly: boolean;
  shareCode?: string | null;
  share_code?: string | null;
  shareToken?: string | null;
  share_token?: string | null;
  sharePath?: string | null;
  share_path?: string | null;
  visitorCount: number;
  visitor_count: number;
  visitors: BookingShareVisitor[];
}

export interface BookingDetailEnvelope extends Record<string, unknown> {
  resource_type: BookingResourceType;
  display: BookingDetailDisplay;
  reservation: BookingReservationRecord;
  share_summary: BookingShareSummary;
}

export interface BookingActionResponse extends Record<string, unknown> {
  reservation?: BookingReservationRecord;
  detail?: BookingDetailEnvelope | null;
  shareLink?: BookingShareLink | null;
  shareVisitor?: BookingShareVisitor | null;
  payment_intent?: Record<string, unknown> | null;
}

export type BookingRoomCardListResponse = ListResponse<BookingRoomCard>;
export type BookingReservationListResponse = ListResponse<BookingReservationRecord>;
export type BookingShareVisitorListResponse = ListResponse<BookingShareVisitor>;

export type { ListResponse, PaginationMeta };
