import { defineStore } from 'pinia';
import { benefitApi, pointsApi, profileApi, walletApi, type UserProfile } from '@/api';
import { toMemberAssetCard, type MemberAssetCard } from '@/types';

interface MemberAssetState {
  summary: MemberAssetCard;
  signInStreakDays: number;
  walletBalance: number;
  memberCardCount: number;
  loaded: boolean;
}

function createDefaultSummary(): MemberAssetCard {
  return {
    nickname: '未登录用户',
    avatar: '',
    couponCount: 0,
    points: 0,
    balanceText: '¥0.00',
    levelName: '普通会员',
    memberCardCount: 0,
  };
}

export const useMemberAssetStore = defineStore('user-member-asset', {
  state: (): MemberAssetState => ({
    summary: createDefaultSummary(),
    signInStreakDays: 0,
    walletBalance: 0,
    memberCardCount: 0,
    loaded: false,
  }),
  actions: {
    applyProfile(profile: UserProfile | null) {
      this.summary = toMemberAssetCard(profile, {
        balance: this.walletBalance,
        memberCardCount: this.memberCardCount,
      });
      this.loaded = true;
    },
    async refresh() {
      const [profile, wallet, points, memberCards] = await Promise.all([
        profileApi.getProfile(),
        walletApi.getWalletSummary().catch(() => null),
        pointsApi.getPointsAccount().catch(() => null),
        benefitApi.listMemberCards({
          page_size: 20,
          status: 'ACTIVE',
        }).catch(() => ({ items: [] })),
      ]);

      this.walletBalance = wallet?.balance ?? 0;
      this.memberCardCount = memberCards.items.length;

      const summary = toMemberAssetCard(profile, {
        balance: this.walletBalance,
        memberCardCount: this.memberCardCount,
      });

      if (points) {
        summary.points = points.points;
        this.signInStreakDays = points.signInStreakDays;
      }

      this.summary = summary;
      this.loaded = true;
      return summary;
    },
    reset() {
      this.summary = createDefaultSummary();
      this.signInStreakDays = 0;
      this.walletBalance = 0;
      this.memberCardCount = 0;
      this.loaded = false;
    },
  },
});
