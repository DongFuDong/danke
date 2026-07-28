import { buildMerchantOperationSections } from '@/utils/merchantOperationNavigation';

function assert(condition: boolean, message: string): void {
  if (!condition) {
    throw new Error(message);
  }
}

function run(): void {
  const franchiseeSections = buildMerchantOperationSections({
    menuPermissions: [
      'merchant.menu.store.config',
      'merchant.menu.dashboard.stats',
      'merchant.menu.cleaning.manage',
      'merchant.menu.device.public',
      'merchant.menu.device.video',
      'merchant.menu.device.access',
    ],
    pagePermissions: [
      'page.home',
      'page.board',
      'page.order',
      'page.me',
      'page.store',
      'page.device',
      'page.wallet',
      'page.statistic',
      'page.cleaning',
      'page.member',
    ],
    actionPermissions: [
      'member.view',
      'member.update',
      'visitor.view',
      'visitor.update',
      'finance.withdraw.create',
    ],
  });

  const sectionKeys = franchiseeSections.map((item) => item.key);
  assert(sectionKeys.includes('store'), 'Store section should exist for extended merchant navigation.');
  assert(sectionKeys.includes('device'), 'Device section should exist for extended merchant navigation.');
  assert(sectionKeys.includes('finance'), 'Finance section should exist for extended merchant navigation.');
  assert(sectionKeys.includes('collab'), 'Collab section should exist for extended merchant navigation.');

  const financeEntries = franchiseeSections.find((item) => item.key === 'finance')?.entries || [];
  assert(financeEntries.some((item) => item.key === 'wallet-withdraw'), 'Finance section should include withdraw entry when permission allows.');

  const collabEntries = franchiseeSections.find((item) => item.key === 'collab')?.entries || [];
  assert(collabEntries.some((item) => item.key === 'collab-visitors'), 'Collab section should include visitor maintenance entry.');

  const staffSections = buildMerchantOperationSections({
    menuPermissions: [],
    pagePermissions: ['page.home', 'page.board', 'page.order', 'page.me', 'page.wallet', 'page.member'],
    actionPermissions: ['member.view'],
    includeCore: false,
  });

  assert(!staffSections.some((item) => item.key === 'store'), 'Non-core sections without permission should stay hidden.');
  const staffEntries = staffSections.flatMap((item) => item.entries);
  assert(staffEntries.some((item) => item.key === 'collab-staff'), 'Staff with member.view should still access employee collaboration entry.');
  assert(!staffEntries.some((item) => item.key === 'wallet-withdraw'), 'Staff without finance.withdraw.create should not see withdraw entry.');

  const walletOnlySections = buildMerchantOperationSections({
    menuPermissions: [],
    pagePermissions: ['page.home', 'page.board', 'page.order', 'page.me', 'page.wallet'],
    actionPermissions: [],
    includeCore: false,
  });
  const walletOnlyEntries = walletOnlySections.flatMap((item) => item.entries);
  assert(walletOnlyEntries.some((item) => item.key === 'wallet-index'), 'Wallet page permission should keep wallet home visible.');
  assert(!walletOnlyEntries.some((item) => item.key === 'statistic-index'), 'Statistic entry should require pricing permission.');

  const managerFinanceSections = buildMerchantOperationSections({
    menuPermissions: ['merchant.menu.store.config'],
    pagePermissions: ['page.home', 'page.board', 'page.order', 'page.me', 'page.store', 'page.wallet'],
    actionPermissions: ['store.update'],
    includeCore: false,
  });
  const managerFinanceEntries = managerFinanceSections.flatMap((item) => item.entries);
  assert(managerFinanceEntries.some((item) => item.key === 'wallet-withdraw'), 'Store update permission should keep withdraw entry reachable for manager-like roles.');

  const statisticSections = buildMerchantOperationSections({
    menuPermissions: ['merchant.menu.dashboard.stats'],
    pagePermissions: ['page.home', 'page.board', 'page.order', 'page.me', 'page.statistic'],
    actionPermissions: [],
    includeCore: false,
  });
  const statisticEntries = statisticSections.flatMap((item) => item.entries);
  assert(statisticEntries.some((item) => item.key === 'statistic-index'), 'Statistic entry should be visible with statistic page permission.');
  assert(statisticEntries.some((item) => item.key === 'statistic-orders'), 'Statistic orders entry should be visible with statistic page permission.');
}

run();
