import { USER_APP_ROUTES } from '@/utils/appRoutes';
import { relaunch } from '@/utils/navigation';

export function useLoginRedirect() {
  return {
    toLogin() {
      relaunch(USER_APP_ROUTES.login);
    },
    toBindMobile() {
      relaunch(USER_APP_ROUTES.bindMobile);
    },
  };
}
