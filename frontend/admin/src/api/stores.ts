import { http } from '@/api/http';
import type {
  StoreBusinessHourItem,
  StoreDetailResponse,
  StoreFeatureFlagItem,
  StoreGroupBuyingSettings,
  StoreImageItem,
  StoreInitializationJobResponse,
  StoreInitializationLogsResponse,
  StoreInitializationPreview,
  StoreListFilter,
  StoreListResponse,
  StoreOverview360Response,
  StoreStatusChangeResponse,
  StoreStatusPayload,
  StoreThirdPartyBindingPayload,
  StoreUpsertPayload,
  StoreWifiInfo,
} from '@/api/types/store';

function normalizeListPayload(payload: unknown): StoreListResponse {
  if (typeof payload !== 'object' || payload === null) {
    return {
      items: [],
      meta: {},
      supported_business_types: [],
    };
  }

  const record = payload as Record<string, unknown>;

  return {
    items: Array.isArray(record.items) ? (record.items as StoreListResponse['items']) : [],
    meta: typeof record.meta === 'object' && record.meta !== null
      ? (record.meta as StoreListResponse['meta'])
      : {},
    supported_business_types: Array.isArray(record.supported_business_types)
      ? record.supported_business_types.map((item) => String(item))
      : [],
  };
}

function storePath(storeId: number | string, suffix = ''): string {
  const base = `/stores/${encodeURIComponent(String(storeId))}`;
  return suffix ? `${base}/${suffix}` : base;
}

export const adminStoreApi = {
  list(params: StoreListFilter = {}) {
    return http
      .get<unknown>('/stores', {
        params,
      })
      .then(normalizeListPayload);
  },

  detail(storeId: number | string) {
    return http.get<StoreDetailResponse>(storePath(storeId));
  },

  detail360(storeId: number | string) {
    return http.get<StoreOverview360Response>(storePath(storeId, 'overview-360'));
  },

  create(payload: StoreUpsertPayload) {
    return http.post<StoreDetailResponse>('/stores', payload);
  },

  update(storeId: number | string, payload: StoreUpsertPayload) {
    return http.put<StoreDetailResponse>(storePath(storeId), payload);
  },

  changeStatus(storeId: number | string, payload: StoreStatusPayload) {
    return http.put<StoreStatusChangeResponse>(storePath(storeId, 'status'), payload);
  },

  getBusinessHours(storeId: number | string) {
    return http.get<StoreBusinessHourItem[]>(storePath(storeId, 'business-hours'));
  },

  updateBusinessHours(storeId: number | string, businessHours: StoreBusinessHourItem[]) {
    return http.put<StoreBusinessHourItem[]>(storePath(storeId, 'business-hours'), {
      business_hours: businessHours,
    });
  },

  getFeatureFlags(storeId: number | string) {
    return http.get<StoreFeatureFlagItem[]>(storePath(storeId, 'feature-flags'));
  },

  updateFeatureFlags(storeId: number | string, featureFlags: StoreFeatureFlagItem[]) {
    return http.put<StoreFeatureFlagItem[]>(storePath(storeId, 'feature-flags'), {
      feature_flags: featureFlags,
    });
  },

  getImages(storeId: number | string) {
    return http.get<StoreImageItem[]>(storePath(storeId, 'images'));
  },

  updateImages(storeId: number | string, images: StoreImageItem[]) {
    return http.put<StoreImageItem[]>(storePath(storeId, 'images'), {
      images,
    });
  },

  getWifiInfo(storeId: number | string) {
    return http.get<StoreWifiInfo>(storePath(storeId, 'wifi'));
  },

  updateWifiInfo(storeId: number | string, wifiInfo: StoreWifiInfo) {
    return http.put<StoreWifiInfo>(storePath(storeId, 'wifi'), wifiInfo);
  },

  getThirdPartyBindings(storeId: number | string) {
    return http.get<StoreThirdPartyBindingPayload[]>(storePath(storeId, 'third-party-bindings'));
  },

  updateThirdPartyBindings(storeId: number | string, bindings: StoreThirdPartyBindingPayload[]) {
    return http.put<StoreDetailResponse['third_party_binding_summary']>(storePath(storeId, 'third-party-bindings'), {
      bindings,
    });
  },

  getGroupBuyingSettings(storeId: number | string) {
    return http.get<StoreGroupBuyingSettings>(storePath(storeId, 'group-buying-settings'));
  },

  updateGroupBuyingSettings(storeId: number | string, payload: StoreGroupBuyingSettings) {
    return http.put<StoreGroupBuyingSettings>(storePath(storeId, 'group-buying-settings'), payload);
  },

  previewInitialization(payload: Record<string, unknown>) {
    return http.post<StoreInitializationPreview>('/store-initialization/preview', payload);
  },

  createInitializationJob(payload: Record<string, unknown>) {
    return http.post<StoreInitializationJobResponse>('/store-initialization/jobs', payload);
  },

  retryInitializationJob(jobId: number | string) {
    return http.post<StoreInitializationJobResponse>(`/store-initialization/jobs/${encodeURIComponent(String(jobId))}/retry`);
  },

  getInitializationLogs(jobId: number | string) {
    return http.get<StoreInitializationLogsResponse>(`/store-initialization/jobs/${encodeURIComponent(String(jobId))}/logs`);
  },
};

export default adminStoreApi;
