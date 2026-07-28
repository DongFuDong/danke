export function getMerchantAppEnv(): string {
  return __MERCHANT_APP_ENV__ || 'development';
}

export function isMerchantMockAuthEnabled(): boolean {
  return __MERCHANT_AUTH_MOCK_ENABLED__ === true;
}

export function canUseMerchantAuthMock(): boolean {
  return ['development', 'test'].includes(getMerchantAppEnv()) && isMerchantMockAuthEnabled();
}
