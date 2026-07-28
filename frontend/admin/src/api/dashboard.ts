import { http } from '@/api/http';
import type {
  AdminDashboardAlertsResponse,
  AdminDashboardHomeQuery,
  AdminDashboardHomeSnapshot,
  AdminDashboardOrderTrendResponse,
  AdminDashboardOverviewResponse,
  AdminDashboardRevenueTrendResponse,
} from '@/api/types/dashboard';

export const adminDashboardApi = {
  getOverview(params: Pick<AdminDashboardHomeQuery, 'date' | 'franchisee_id' | 'store_id'> = {}) {
    return http.get<AdminDashboardOverviewResponse>('/dashboard/overview', {
      params,
    });
  },

  getRevenueTrend(params: Pick<AdminDashboardHomeQuery, 'days' | 'date' | 'franchisee_id' | 'store_id'> = { days: 7 }) {
    return http.get<AdminDashboardRevenueTrendResponse>('/dashboard/revenue-trend', {
      params,
    });
  },

  getOrderTrend(params: Pick<AdminDashboardHomeQuery, 'days' | 'date' | 'franchisee_id' | 'store_id'> = { days: 7 }) {
    return http.get<AdminDashboardOrderTrendResponse>('/dashboard/order-trend', {
      params,
    });
  },

  getAlerts(params: Pick<AdminDashboardHomeQuery, 'date' | 'franchisee_id' | 'store_id'> = {}) {
    return http.get<AdminDashboardAlertsResponse>('/dashboard/alerts', {
      params,
    });
  },

  async getHomeSnapshot(params: AdminDashboardHomeQuery = {}): Promise<AdminDashboardHomeSnapshot> {
    const trendDays = params.days ?? 7;

    const [overview, revenueTrend, orderTrend, alerts] = await Promise.all([
      this.getOverview({ date: params.date, franchisee_id: params.franchisee_id, store_id: params.store_id }),
      this.getRevenueTrend({ days: trendDays, date: params.date, franchisee_id: params.franchisee_id, store_id: params.store_id }),
      this.getOrderTrend({ days: trendDays, date: params.date, franchisee_id: params.franchisee_id, store_id: params.store_id }),
      this.getAlerts({ date: params.date, franchisee_id: params.franchisee_id, store_id: params.store_id }),
    ]);

    return {
      overview,
      revenueTrend,
      orderTrend,
      alerts,
    };
  },
};

export default adminDashboardApi;
