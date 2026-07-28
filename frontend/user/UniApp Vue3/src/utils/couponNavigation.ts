import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { navigateTo } from '@/utils/navigation';
import { writeStorage } from '@/utils/storage';

export type CouponTab = 'wallet' | 'coupon' | 'exchange';

export const COUPON_TAB_STORAGE_KEY = 'supereggshell-user-coupon-tab';

export function openCouponTab(tab: CouponTab): void {
  writeStorage(COUPON_TAB_STORAGE_KEY, tab);
  navigateTo(`${USER_APP_ROUTES.meCoupons}?tab=${encodeURIComponent(tab)}`);
}
