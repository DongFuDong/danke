import {
  adaptLegacyBindMobilePayload,
  adaptLegacyWechatLoginPayload,
  normalizeAuthSession,
} from './compat/memberCompat';
import {
  clearCachedUserProfile,
  clearUserSession,
  http,
  saveCachedUserProfile,
  saveUserSession,
  type RequestOptions,
} from './http';
import type { CompatibleAuthSession } from './types/member';

export interface WechatLoginPayload {
  code: string;
  recommend_user_id?: string | number;
  avatar_url?: string;
  nickname?: string;
}

export interface LegacyWechatLoginPayload {
  code: string;
  recommend?: string | number;
  avatarUrl?: string;
  headimg?: string;
  nickName?: string;
}

export interface BindMobilePayload {
  code: string;
  encrypted_data?: string;
  iv?: string;
  recommend_user_id?: string | number;
}

export interface LegacyBindMobilePayload {
  code: string;
  encryptedData?: string;
  iv?: string;
  recommend?: string | number;
}

function persistSession(session: CompatibleAuthSession): CompatibleAuthSession {
  if (
    session.token
    || session.refreshToken
    || session.sessionId
    || session.userId
    || session.mobile
    || session.requires_bind_mobile
    || session.requiresBindMobile
  ) {
    saveUserSession({
      ...session,
      token: session.token || '',
      refreshToken: session.refreshToken || '',
      requires_bind_mobile: session.requires_bind_mobile,
    });
  }

  if (session.profile) {
    saveCachedUserProfile(session.profile);
  }

  return session;
}

export const authApi = {
  wechatLogin(
    payload: WechatLoginPayload | LegacyWechatLoginPayload,
    options: RequestOptions = {},
  ) {
    return http
      .post<unknown>('/auth/wechat-login', adaptLegacyWechatLoginPayload(payload as unknown as Record<string, unknown>), {
        ...options,
        skipAuthFailureHandling: false,
      })
      .then(normalizeAuthSession)
      .then(persistSession);
  },

  bindMobile(
    payload: BindMobilePayload | LegacyBindMobilePayload,
    options: RequestOptions = {},
  ) {
    return http
      .post<unknown>('/auth/bind-mobile', adaptLegacyBindMobilePayload(payload as unknown as Record<string, unknown>), {
        ...options,
        skipAuthFailureHandling: false,
      })
      .then(normalizeAuthSession)
      .then(persistSession);
  },

  logout() {
    clearUserSession();
    clearCachedUserProfile();
  },
};

export default authApi;
