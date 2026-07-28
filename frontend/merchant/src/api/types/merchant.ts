import type { PaginationMeta } from './common';
import type { Store } from './storeRoom';

export interface MerchantMembership {
  id?: string | number | null;
  membershipId?: string | number | null;
  membership_id?: string | number | null;
  franchiseeId?: string | number | null;
  franchisee_id?: string | number | null;
  franchiseeName?: string | null;
  franchisee_name?: string | null;
  positionCode?: string | null;
  position_code?: string | null;
  scopeMode?: string | null;
  scope_mode?: string | null;
  defaultStoreId?: string | number | null;
  default_store_id?: string | number | null;
  visibleStores?: Store[];
  [key: string]: unknown;
}

export interface MerchantUser {
  id?: string | number | null;
  merchantUserId?: string | number | null;
  merchant_user_id?: string | number | null;
  account?: string | null;
  name?: string | null;
  nickname?: string | null;
  displayName?: string | null;
  display_name?: string | null;
  mobile?: string | null;
  phone?: string | null;
  accountType?: number | string | null;
  account_type?: number | string | null;
  avatar?: string | null;
  avatarUrl?: string | null;
  roles?: string[];
  memberships?: MerchantMembership[];
  [key: string]: unknown;
}

export interface MerchantFranchisee {
  id?: string | number | null;
  franchiseeId?: string | number | null;
  franchisee_id?: string | number | null;
  franchiseeName?: string | null;
  franchisee_name?: string | null;
  companyName?: string | null;
  company_name?: string | null;
  accountType?: number | string | null;
  account_type?: number | string | null;
  [key: string]: unknown;
}

export interface MerchantPermissionResource {
  code: string;
  label?: string | null;
  category?: string | null;
  scope?: string | null;
  source?: string | null;
  legacyCode?: string | number | null;
  legacy_code?: string | number | null;
  [key: string]: unknown;
}

export interface MerchantMenuResource {
  key: string;
  title: string;
  route?: string | null;
  permissionCode?: string | null;
  permission_code?: string | null;
  children?: MerchantMenuResource[];
  [key: string]: unknown;
}

export interface MerchantLegacyContext {
  auth?: number;
  authList?: string[];
  auth_list?: string[];
  storeId?: string | number | null;
  storeName?: string | null;
  storeStatus?: string | null;
  franchiseeId?: string | number | null;
  franchiseeName?: string | null;
  accountType?: number | string | null;
  nickname?: string | null;
  phone?: string | null;
  balance?: number | string | null;
  withdrawBalance?: number | string | null;
  [key: string]: unknown;
}

export interface MerchantContextResource {
  account?: MerchantUser;
  merchantUser?: MerchantUser;
  merchant_user?: MerchantUser;
  membership?: MerchantMembership;
  memberships?: MerchantMembership[];
  franchisee?: MerchantFranchisee;
  currentStore?: Store;
  current_store?: Store;
  currentStoreId?: string | number | null;
  current_store_id?: string | number | null;
  session?: {
    accessToken?: string | null;
    access_token?: string | null;
    token?: string | null;
    sessionId?: string | null;
    session_id?: string | null;
    storeAuthcode?: string | null;
    store_authcode?: string | null;
    [key: string]: unknown;
  };
  permissionSummary?: {
    isSuper?: boolean;
    is_super?: boolean;
    auth?: number;
    authList?: string[];
    auth_list?: string[];
    menuPermissions?: string[];
    menu_permissions?: string[];
    actionPermissions?: string[];
    action_permissions?: string[];
    permissions?: MerchantPermissionResource[] | string[];
    permissionCodes?: string[];
    permission_codes?: string[];
    menus?: MerchantMenuResource[];
    [key: string]: unknown;
  };
  legacy?: {
    franchiseeData?: MerchantLegacyContext;
    [key: string]: unknown;
  };
  [key: string]: unknown;
}

export interface MerchantAuthOption {
  id?: string | number | null;
  membershipId?: string | number | null;
  membership_id?: string | number | null;
  label?: string | null;
  name?: string | null;
  storeName?: string | null;
  store_name?: string | null;
  [key: string]: unknown;
}

export interface MerchantAuthLoginPayload extends Record<string, unknown> {
  account: string;
  password: string;
  wechat_code?: string;
  membership_id?: string | number | null;
}

export interface MerchantLegacyLoginPayload extends Record<string, unknown> {
  name: string;
  password: string;
  code?: string;
  id?: string | number | null;
}

export interface MerchantWalletSummary {
  balance?: number | string;
  withdrawBalance?: number | string;
  totalBalance?: number | string;
  balanceList?: Array<Record<string, unknown>>;
  config?: {
    withdrawMinMoney?: number | string;
    withdrawMaxMoney?: number | string;
    withdrawMinMoneyError?: string;
    withdrawMaxMoneyError?: string;
    [key: string]: unknown;
  };
  [key: string]: unknown;
}

export interface MerchantWalletLedgerItem extends Record<string, unknown> {
  id?: string | number | null;
  amount?: number | string | null;
  type?: string | null;
  remark?: string | null;
  createdAt?: string | null;
  created_at?: string | null;
}

export interface MerchantWithdrawRequestItem extends Record<string, unknown> {
  id?: string | number | null;
  amount?: number | string | null;
  money?: number | string | null;
  status?: string | number | null;
  createdAt?: string | null;
  created_at?: string | null;
}

export interface MerchantListResponse<T> {
  items: T[];
  meta: PaginationMeta;
}
