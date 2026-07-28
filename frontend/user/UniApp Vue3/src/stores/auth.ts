import { defineStore } from 'pinia';
import {
  authApi,
  profileApi,
  readCachedUserProfile,
  readUserSession,
  clearCachedUserProfile,
  clearUserSession,
  type UserProfile,
  type UserSessionPayload,
} from '@/api';

interface AuthState {
  session: UserSessionPayload | null;
  profile: UserProfile | null;
  requiresBindMobile: boolean;
  initialized: boolean;
}

export const useAuthStore = defineStore('user-auth', {
  state: (): AuthState => ({
    session: null,
    profile: null,
    requiresBindMobile: false,
    initialized: false,
  }),
  getters: {
    isLoggedIn: (state) => Boolean(state.session?.token),
    token: (state) => (typeof state.session?.token === 'string' ? state.session.token : ''),
  },
  actions: {
    hydrate() {
      const session = readUserSession();
      const profile = readCachedUserProfile<UserProfile>();

      this.session = Object.keys(session).length > 0 ? session : null;
      this.profile = profile;
      this.requiresBindMobile = Boolean(session.requires_bind_mobile || session.requiresBindMobile || profile?.requiresBindMobile);
      this.initialized = true;
    },
    applySession(session: UserSessionPayload | null, profile: UserProfile | null = null) {
      this.session = session;
      this.profile = profile ?? this.profile;
      this.requiresBindMobile = Boolean(
        session?.requires_bind_mobile || session?.requiresBindMobile || this.profile?.requiresBindMobile,
      );
    },
    async refreshProfile() {
      const profile = await profileApi.getProfile();
      this.profile = profile;
      this.requiresBindMobile = Boolean(profile.requiresBindMobile || profile.requires_bind_mobile);
      return profile;
    },
    async login(payload: Parameters<typeof authApi.wechatLogin>[0]) {
      const session = await authApi.wechatLogin(payload);
      this.applySession(session, session.profile ?? null);
      return session;
    },
    async bindMobile(payload: Parameters<typeof authApi.bindMobile>[0]) {
      const session = await authApi.bindMobile(payload);
      this.applySession(session, session.profile ?? null);
      return session;
    },
    logout() {
      authApi.logout();
      clearUserSession();
      clearCachedUserProfile();
      this.session = null;
      this.profile = null;
      this.requiresBindMobile = false;
    },
  },
});
