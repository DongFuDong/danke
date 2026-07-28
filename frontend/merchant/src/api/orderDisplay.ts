const ORDER_STATUS_TEXT_MAP: Record<string, string> = {
  CREATED: '已创建',
  PENDING_PAYMENT: '待支付',
  PAID: '已支付',
  WAIT_USE: '待使用',
  IN_USE: '使用中',
  WAIT_FINAL_PAYMENT: '待尾款',
  COMPLETING: '完成中',
  COMPLETED: '已完成',
  CANCELLED: '已取消',
  REFUNDING: '退款中',
  REFUNDED: '已退款',
  EXCEPTION: '异常单',
};

const ORDER_TYPE_TEXT_MAP: Record<string, string> = {
  ROOM: '房间订单',
  RESERVATION: '预约转订单',
  WALK_IN: '到店开单',
  RENEWAL: '续时订单',
};

const PAYMENT_METHOD_TEXT_MAP: Record<string, string> = {
  WECHAT: '微信支付',
  ALIPAY: '支付宝',
  WALLET: '钱包支付',
  MIXED: '组合支付',
  CASH: '现金',
};

const TIMELINE_TITLE_MAP: Record<string, string> = {
  order_created: '订单创建',
  payment_succeeded: '支付成功',
  order_started: '订单开始',
  order_renewed: '订单续时',
  refund_requested: '退款申请',
  refund_succeeded: '退款完成',
  order_completed: '订单完成',
  share_created: '创建分享',
  visitor_granted: '授权访客',
  visitor_revoked: '取消访客',
  device_open_door: '开门动作',
};

function normalizeKey(value?: string | null): string {
  return (value || '').trim().toUpperCase();
}

export function getOrderStatusText(status?: string | null, fallback = '未知状态'): string {
  return ORDER_STATUS_TEXT_MAP[normalizeKey(status)] || fallback;
}

export function getOrderTypeText(type?: string | null, fallback = '普通订单'): string {
  return ORDER_TYPE_TEXT_MAP[normalizeKey(type)] || fallback;
}

export function getPaymentMethodText(method?: string | null, fallback = '未知支付方式'): string {
  return PAYMENT_METHOD_TEXT_MAP[normalizeKey(method)] || fallback;
}

export function formatOrderMoney(amount?: string | number | null, currency = '¥'): string {
  if (amount === null || amount === undefined || amount === '') {
    return `${currency}0.00`;
  }

  if (typeof amount === 'number' && Number.isFinite(amount)) {
    return `${currency}${amount.toFixed(2)}`;
  }

  const parsed = Number(amount);
  return Number.isFinite(parsed) ? `${currency}${parsed.toFixed(2)}` : `${currency}0.00`;
}

export interface RawTimelineRecord {
  event_name?: string | null;
  event_title?: string | null;
  status?: string | null;
  status_text?: string | null;
  occurred_at?: string | null;
  operator_name?: string | null;
  note?: string | null;
  payload?: Record<string, unknown> | null;
}

export interface TimelineViewItem {
  key: string;
  title: string;
  statusText: string;
  occurredAt: string;
  operatorName: string;
  note: string;
  payload?: Record<string, unknown> | null;
}

export function convertOrderTimeline(records: RawTimelineRecord[] = []): TimelineViewItem[] {
  return records.map((record, index) => {
    const key = typeof record.event_name === 'string' && record.event_name.trim() !== '' ? record.event_name : `event_${index}`;
    const title =
      (typeof record.event_title === 'string' && record.event_title.trim() !== '' ? record.event_title : null)
      || TIMELINE_TITLE_MAP[key]
      || key;

    return {
      key,
      title,
      statusText:
        (typeof record.status_text === 'string' && record.status_text.trim() !== '' ? record.status_text : null)
        || getOrderStatusText(typeof record.status === 'string' ? record.status : null, '已记录'),
      occurredAt: typeof record.occurred_at === 'string' ? record.occurred_at : '',
      operatorName: typeof record.operator_name === 'string' ? record.operator_name : '',
      note: typeof record.note === 'string' ? record.note : '',
      payload: record.payload && typeof record.payload === 'object' ? record.payload : null,
    };
  });
}
