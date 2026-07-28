import { readUserApiDiagnostics, readUserSession } from '@/api';
import { pinia, useAuthStore, useStoreContextStore } from '@/stores';
import { readRuntimeConfig } from './runtimeConfig';

export type TelemetryEventName =
  | 'page_view'
  | 'booking_submit_click'
  | 'payment_launch'
  | 'payment_success'
  | 'order_detail_view'
  | 'coupon_apply'
  | 'third_party_coupon_precheck_success'
  | 'third_party_coupon_precheck_failed';

export interface TelemetryEventRecord {
  event: TelemetryEventName;
  payload: Record<string, unknown>;
  timestamp: string;
}

const telemetryBuffer: TelemetryEventRecord[] = [];
const MAX_TELEMETRY_EVENTS = 50;

function getRuntime() {
  return (globalThis as { uni?: { reportAnalytics?: (name: string, payload: Record<string, unknown>) => void } }).uni;
}

function pushTelemetry(record: TelemetryEventRecord): void {
  telemetryBuffer.unshift(record);

  if (telemetryBuffer.length > MAX_TELEMETRY_EVENTS) {
    telemetryBuffer.length = MAX_TELEMETRY_EVENTS;
  }
}

export function readTelemetryBuffer(): TelemetryEventRecord[] {
  return telemetryBuffer.map((item) => ({
    ...item,
    payload: { ...item.payload },
  }));
}

export function buildTelemetryContext(extra: Record<string, unknown> = {}): Record<string, unknown> {
  const config = readRuntimeConfig();
  const authStore = useAuthStore(pinia);
  const storeContextStore = useStoreContextStore(pinia);
  const session = readUserSession();
  const latestRequest = readUserApiDiagnostics()[0];

  return {
    userId: authStore.profile?.id ?? session.userId ?? session.user_id ?? '',
    sessionId: session.sessionId ?? session.session_id ?? '',
    traceId: latestRequest?.traceId || '',
    pageRoute: extra.pageRoute || '',
    appVersion: config.appVersion,
    apiVersion: config.apiVersion,
    env: config.appEnv,
    storeId: extra.storeId || storeContextStore.currentStoreId || '',
    reservationNo: extra.reservationNo || '',
    orderNo: extra.orderNo || '',
    ...extra,
  };
}

export function trackEvent(event: TelemetryEventName, payload: Record<string, unknown> = {}): void {
  const config = readRuntimeConfig();
  const context = buildTelemetryContext(payload);
  const record: TelemetryEventRecord = {
    event,
    payload: context,
    timestamp: new Date().toISOString(),
  };

  pushTelemetry(record);

  if (!config.analyticsEnabled) {
    if (config.appEnv !== 'production') {
      console.info('[user-telemetry]', record);
    }
    return;
  }

  getRuntime()?.reportAnalytics?.(event, context);
}
