import { adaptLegacyProfileUpdatePayload, normalizeUserProfile } from './compat/memberCompat';
import { http, saveCachedUserProfile, type RequestOptions } from './http';
import type { CompatibleUserProfile } from './types/member';

export interface UpdateProfilePayload {
  nickname?: string;
  avatar_url?: string;
  avatar_path?: string;
  gender?: string | number;
}

export interface LegacyUpdateProfilePayload {
  nickname?: string;
  nickName?: string;
  headimg?: string;
  avatarUrl?: string;
  gender?: string | number;
}

function persistProfile(profile: CompatibleUserProfile): CompatibleUserProfile {
  saveCachedUserProfile(profile);
  return profile;
}

export const profileApi = {
  getProfile(options: RequestOptions = {}) {
    return http.get<unknown>('/profile', options).then(normalizeUserProfile).then(persistProfile);
  },

  updateProfile(
    payload: UpdateProfilePayload | LegacyUpdateProfilePayload,
    options: RequestOptions = {},
  ) {
    return http
      .put<unknown>('/profile', adaptLegacyProfileUpdatePayload(payload as Record<string, unknown>), options)
      .then(normalizeUserProfile)
      .then(persistProfile);
  },
};

export default profileApi;
