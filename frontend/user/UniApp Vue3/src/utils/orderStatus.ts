const ORDER_STATUS_TEXT_MAP: Record<string, string> = {
  CREATED: '已创建',
  PENDING_PAYMENT: '待支付',
  PAID: '已支付',
  WAIT_USE: '待到店',
  IN_USE: '使用中',
  WAIT_FINAL_PAYMENT: '待尾款',
  COMPLETING: '结算中',
  COMPLETED: '已完成',
  CANCELLED: '已取消',
  REFUNDING: '退款中',
  REFUNDED: '已退款',
  EXCEPTION: '异常单',
};

const BOOKING_STATUS_TEXT_MAP: Record<string, string> = {
  PENDING_PAYMENT: '待支付',
  BOOKED: '已预约',
  WAIT_USE: '待到店',
  IN_USE: '使用中',
  COMPLETED: '已完成',
  CANCELLED: '已取消',
  EXPIRED: '已过期',
  REFUNDING: '退款中',
  REFUNDED: '已退款',
  EXCEPTION: '异常单',
  AVAILABLE: '可预约',
  SOLD: '已售',
  RESERVED: '已锁定',
  OUT_OF_BUSINESS_HOURS: '非营业时间',
  DISABLED: '不可预约',
};

const ROOM_STATUS_TEXT_MAP: Record<string, string> = {
  IDLE: '空闲',
  RESERVED: '已预约',
  WAIT_USE: '待到店',
  IN_USE: '使用中',
  WAIT_CLEAN: '待保洁',
  CLEANING: '保洁中',
  MAINTENANCE: '维护中',
  RENOVATION: '装修中',
  LOCKED: '已锁定',
  DISABLED: '已停用',
};

function normalizeStatusKey(status?: string | null): string {
  return (status || '').trim().toUpperCase();
}

export function getOrderStatusText(status?: string | null, fallback = '未知状态'): string {
  const normalizedStatus = normalizeStatusKey(status);
  return ORDER_STATUS_TEXT_MAP[normalizedStatus] || fallback;
}

export function getBookingStatusText(status?: string | null, fallback = '未知状态'): string {
  const normalizedStatus = normalizeStatusKey(status);
  return BOOKING_STATUS_TEXT_MAP[normalizedStatus] || fallback;
}

export function getRoomStatusText(status?: string | null, fallback = '未知状态'): string {
  const normalizedStatus = normalizeStatusKey(status);
  return ROOM_STATUS_TEXT_MAP[normalizedStatus] || fallback;
}

export function normalizeAvailableActions(actions: unknown): string[] {
  if (!Array.isArray(actions)) {
    return [];
  }

  return actions.filter((action): action is string => typeof action === 'string' && action.trim() !== '');
}
