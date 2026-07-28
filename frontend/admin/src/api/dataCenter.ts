import adminAnalysisApi from '@/api/analysis';
import type {
  DataCenterAlertDetailResponse,
  DataCenterAlertFilterModel,
  DataCenterAlertListResponse,
  DataCenterOverviewQuery,
  DataCenterOverviewResponse,
  StoreHealthListFilterModel,
  StoreHealthListResponse,
} from '@/api/types/dataCenter';

export const adminDataCenterApi = {
  getOverview(params: DataCenterOverviewQuery = {}): Promise<DataCenterOverviewResponse> {
    return adminAnalysisApi.getOverview(params);
  },

  listAlerts(params: DataCenterAlertFilterModel = {}): Promise<DataCenterAlertListResponse> {
    return adminAnalysisApi.listAlerts(params);
  },

  getAlertDetail(alertId: number | string): Promise<DataCenterAlertDetailResponse> {
    return adminAnalysisApi.getAlertDetail(alertId);
  },

  listStoreHealth(params: StoreHealthListFilterModel = {}): Promise<StoreHealthListResponse> {
    return adminAnalysisApi.listStoreHealth(params);
  },
};

export default adminDataCenterApi;
