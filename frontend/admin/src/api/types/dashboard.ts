export interface AdminDashboardMetricCard {
  key: string;
  label: string;
  value: string | number;
  unit: string;
}

export interface AdminDashboardOverviewSummary {
  today_order_count: number;
  today_revenue_amount: string;
  today_refund_amount: string;
  in_use_room_count: number;
  idle_room_count: number;
  wait_clean_room_count: number;
  device_online_rate: string;
  exception_order_count: number;
  pending_withdraw_count: number;
  pending_refund_count: number;
}

export interface AdminDashboardOverviewResponse {
  generated_at: string;
  scope: {
    date: string;
    start_at: string;
    end_at: string;
    franchisee_id?: number | null;
    store_id?: number | null;
  };
  summary: AdminDashboardOverviewSummary;
  cards: AdminDashboardMetricCard[];
}

export interface AdminDashboardTrendLegendItem {
  key: string;
  label: string;
}

export interface AdminDashboardTrendScope {
  interval: 'day' | string;
  days: number;
  start_date: string;
  end_date: string;
}

export interface AdminDashboardRevenueTrendPoint {
  date: string;
  payment_amount: string;
  refund_amount: string;
  net_amount: string;
}

export interface AdminDashboardRevenueTrendResponse {
  generated_at: string;
  scope: AdminDashboardTrendScope;
  legend: AdminDashboardTrendLegendItem[];
  series: AdminDashboardRevenueTrendPoint[];
}

export interface AdminDashboardOrderTrendPoint {
  date: string;
  created_orders: number;
  paid_orders: number;
  exception_orders: number;
}

export interface AdminDashboardOrderTrendResponse {
  generated_at: string;
  scope: AdminDashboardTrendScope;
  legend: AdminDashboardTrendLegendItem[];
  series: AdminDashboardOrderTrendPoint[];
}

export interface AdminDashboardAlertTarget {
  module: 'orders' | 'devices' | 'withdrawals' | 'refunds' | string;
  query: Record<string, unknown>;
}

export interface AdminDashboardAlertItem {
  code: 'exception_orders' | 'offline_devices' | 'pending_review_withdrawals' | 'pending_refunds' | string;
  label: string;
  count: number;
  level: 'warning' | 'normal' | string;
  has_items: boolean;
  target: AdminDashboardAlertTarget;
}

export interface AdminDashboardAlertsResponse {
  generated_at: string;
  summary: {
    total_alert_count: number;
    active_alert_types: number;
  };
  items: AdminDashboardAlertItem[];
}

export interface AdminDashboardHomeQuery {
  date?: string;
  days?: number;
  franchisee_id?: number;
  store_id?: number;
}

export interface AdminDashboardHomeSnapshot {
  overview: AdminDashboardOverviewResponse;
  revenueTrend: AdminDashboardRevenueTrendResponse;
  orderTrend: AdminDashboardOrderTrendResponse;
  alerts: AdminDashboardAlertsResponse;
}
