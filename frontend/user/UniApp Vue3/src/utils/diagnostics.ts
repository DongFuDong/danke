import { readUserApiDiagnostics, readUserSession } from '@/api';
import { pinia, useAuthStore } from '@/stores';
import { readRuntimeConfig } from './runtimeConfig';
import { readTelemetryBuffer } from './telemetry';

export interface DiagnosticsSnapshot {
  env: string;
  appVersion: string;
  apiVersion: string;
  grayEnabled: boolean;
  releaseChannel: string;
  userId: string;
  mobile: string;
  sessionId: string;
  latestRequestTraceId: string;
  latestRequestUrl: string;
  latestRequestStatus: string;
  latestRequestKind: string;
  latestRequestTime: string;
  recentEvents: string[];
}

export function buildDiagnosticsSnapshot(): DiagnosticsSnapshot {
  const config = readRuntimeConfig();
  const authStore = useAuthStore(pinia);
  const session = readUserSession();
  const latestRequest = readUserApiDiagnostics()[0];
  const recentEvents = readTelemetryBuffer().slice(0, 5).map((item) => `${item.event} @ ${item.timestamp}`);

  return {
    env: config.appEnv,
    appVersion: config.appVersion,
    apiVersion: config.apiVersion,
    grayEnabled: config.grayRelease.enabled,
    releaseChannel: config.releaseChannel,
    userId: String(authStore.profile?.id ?? session.userId ?? session.user_id ?? ''),
    mobile: String(authStore.profile?.mobile ?? session.mobile ?? ''),
    sessionId: String(session.sessionId ?? session.session_id ?? ''),
    latestRequestTraceId: latestRequest?.traceId || '',
    latestRequestUrl: latestRequest?.url || '',
    latestRequestStatus: latestRequest?.status === null || latestRequest?.status === undefined ? '' : String(latestRequest.status),
    latestRequestKind: latestRequest?.errorKind || '',
    latestRequestTime: latestRequest?.timestamp || '',
    recentEvents,
  };
}

export function formatDiagnosticsSnapshot(snapshot: DiagnosticsSnapshot): string {
  return [
    `环境: ${snapshot.env}`,
    `页面版本: ${snapshot.appVersion}`,
    `接口版本: ${snapshot.apiVersion}`,
    `灰度开启: ${snapshot.grayEnabled ? '是' : '否'}`,
    `发布渠道: ${snapshot.releaseChannel}`,
    `用户标识: ${snapshot.userId || '未登录'}`,
    `手机号: ${snapshot.mobile || '未绑定'}`,
    `Session: ${snapshot.sessionId || '无'}`,
    `最近请求 Trace: ${snapshot.latestRequestTraceId || '无'}`,
    `最近请求 URL: ${snapshot.latestRequestUrl || '无'}`,
    `最近请求状态: ${snapshot.latestRequestStatus || '无'}`,
    `最近请求类型: ${snapshot.latestRequestKind || '无'}`,
    `最近请求时间: ${snapshot.latestRequestTime || '无'}`,
    `最近埋点: ${snapshot.recentEvents.join(' | ') || '无'}`,
  ].join('\n');
}
