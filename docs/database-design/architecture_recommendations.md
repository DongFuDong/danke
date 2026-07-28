# SuperEggshell 数据库架构补充建议

## 一、软删除（Soft Delete）策略

### 建议使用 `deleted_at` 的表

以下业务实体涉及关联数据和历史追溯，**必须**使用软删除：

| 表名 | 理由 |
|------|------|
| `users` | GDPR合规：用户注销后需保留一段时间用于反洗钱/纠纷追溯；订单/支付记录仍需可查 |
| `stores` | 门店关闭后，历史订单、设备绑定、结算记录仍需关联查询 |
| `room_types` | 房型下线不影响已完成的订单快照 |
| `rooms` | 房间停用/改造时，历史预订和订单仍需引用 |
| `franchisees` | 终止合作的商家仍有未完成结算和提现 |

### 不建议软删除的表

| 表名 | 理由 |
|------|------|
| `orders` / `payment_orders` / `refund_orders` | 订单是财务核心，**绝对禁止物理或逻辑删除**，只能通过状态字段标记 |
| 所有日志类表（`*_logs`, `*events`） | 日志是审计依据，写入即不可变 |
| `wallet_transactions` / `points_transactions` | 资金流水是会计凭证，不可删除 |
| `reservations` | 预订锁定期过后自然过期即可，无需软删除标记 |
| 幂等/锁/缓存类基础设施表 | 纯技术用途，有过期自动清理机制 |

### GDPR 用户注销流程建议

```
用户发起注销请求
  → users.status = 2 (已注销)
  → users.deleted_at = NOW()
  → 脱敏处理: phone/nickname/avatar → "已注销用户***"
  → 保留: id, created_at, legacy_member_id (供订单关联)
  → 异步任务: 清理 user_auth_identities, user_sessions
  → 保留周期: 法律要求最低 6 个月（建议配置化）
  → 定期归档: 注销超过 N 天的用户数据移至 cold_storage
```

---

## 二、高增长表的分区与归档策略

### 🔴 数据量将爆发式增长的表（需提前规划）

#### 1. `device_status_logs` — 设备状态日志

**增长预估**：
- 假设 500 台设备，每台每 5 分钟上报一次心跳状态
- 日增量 ≈ 500 × 288 = **144,000 条/日**
- 月增量 ≈ **430 万条**

**建议方案**：

```sql
-- 按月分区（保留最近 3 个月热数据，更早的转冷存储）
ALTER TABLE device_status_logs
PARTITION BY RANGE (TO_DAYS(logged_at)) (
    PARTITION p202607 VALUES LESS THAN (TO_DAYS('2026-08-01')),
    PARTITION p202608 VALUES LESS THAN (TO_DAYS('2026-09-01')),
    PARTITION p202609 VALUES LESS THAN (TO_DAYS('2026-10-01')),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

**归档策略**：每月初执行 `ALTER TABLE ... REORGANIZE` 将最老的分区迁移至 `device_status_logs_archive` 表。

#### 2. `order_operation_logs` — 订单操作日志

**增长预估**：
- 日均 1000 单，平均每单产生 5 次操作（创建→支付→进门→续费→离店）
- 日增量 ≈ **5,000 条**
- 月增量 ≈ **15 万条**

**建议方案**：按月分区 + 12 个月滚动窗口。

#### 3. `wallet_transactions` / `payment_transactions` — 资金流水

**增长预估**：同订单量级，但**绝对不能分区后丢失**。

**建议方案**：
- 按月分区
- 每个分区在转为冷数据前做 **双重备份**（S3/OSS 快照 + 归档库）
- 对账依赖此表，保留期 ≥ 法定账簿保存期限（中国《会计法》要求 10 年）

#### 4. `merchant_operation_logs` — 商户操作日志

**增长预估**：取决于商家活跃度，预估日均 1-5 万条。

**建议方案**：按月分区，热数据保留 3 个月。

### 🟡 中等增长表（当前不需要分区，但需监控）

| 表名 | 预估年增量 | 建议 |
|------|-----------|------|
| `orders` | 30-50 万条 | 当前不用分区；当超 500 万条时考虑按 `created_at` 分区 |
| `reservations` | 同 orders 级别 | 同上 |
| `payment_callback_logs` | 同支付量级别 | 可按月清理 90 天前的旧回调记录 |
| `sign_in_records` | 用户数 × 365 | 通常可控，暂不分区 |
| `risk_events` | 取决于风控规则命中频率 | 风控事件建议保留 180 天后归档 |

### 🟢 低增长/配置表（永远不需要分区）

`member_levels`, `franchisees`, `stores`, `room_types`, `risk_rules`,
`coupon_templates`, `discount_rule_sets`, `store_business_hours` 等。

---

## 三、并发防超卖方案（数据库层面）

这是自助空间运营平台**最关键**的技术问题。核心原则：**用数据库行锁保证互斥，不要相信应用层检查**。

### 方案：基于 `reservations` 表的行锁互斥

#### 步骤 1：创建唯一索引防止重复锁定

```sql
-- 已在建表脚本中定义
-- 这个索引用于防止同一房间同一时段被重复锁定
UNIQUE KEY uk_res_room_time (room_id, reserved_start, reserved_end)
```

但注意：**标准 UNIQUE INDEX 无法处理时间重叠**（它只精确匹配 start+end）。需要借助 **触发器** 或 **应用层 GAP LOCK**。

#### 步骤 2：下单事务中的防冲突 SQL（Laravel 示例）

```php
// 在一个数据库事务中完成
DB::transaction(function () use ($roomId, $startTime, $endTime, $userId) {

    // ① 锁定目标房间在该时间段的所有现有预订
    // FOR UPDATE 加行锁，其他并发事务会阻塞在这里
    $conflicting = DB::table('reservations')
        ->where('room_id', $roomId)
        ->where('reservation_status', '!=', 4) // 排除已取消的
        ->where(function ($q) use ($startTime, $endTime) {
            // 时间重叠检测：新预订的 start < 已有预订的 end AND 新预订的 end > 已有预订的 start
            $q->where('reserved_end', '>', $startTime)
              ->where('reserved_start', '<', $endTime);
        })
        ->lockForUpdate()  // ← 关键！SELECT ... FOR UPDATE 行锁
        ->exists();

    if ($conflicting) {
        throw new \Exception('该时段已被预订，请选择其他时间');
    }

    // ② 插入新的预订锁定记录（如果上面的 SELECT 返回空，说明没有冲突）
    // 此时该房间的相关行已被我们持有排他锁，其他并发请求无法插入重叠时段
    DB::table('reservations')->insert([
        'reservation_no'   => generateReservationNo(),
        'order_id'          => null,  // 先占位，支付成功后再关联正式 order_id
        'room_id'           => $roomId,
        'user_id'           => $userId,
        'store_id'          => getStoreIdByRoom($roomId),
        'reserved_start'    => $startTime,
        'reserved_end'      => $endTime,
        'duration_minutes'  => $startTime->diffInMinutes($endTime),
        'reservation_status'=> 0,  // 待确认（待支付）
        'price_per_hour'    => getCurrentPrice($roomId),
        'lock_expire_at'    => now()->addMinutes(15),  // 15分钟内不支付自动释放
        'created_at'        => now(),
        'updated_at'        => now(),
    ]);

    // ③ 创建订单（status=0 待支付）
    $orderId = DB::table('orders')->insertGetId([...]);

    // ④ 把 reservation 关联到 order
    DB::table('reservations')
        ->where('reservation_no', $reservationNo)
        ->update(['order_id' => $orderId]);

});
```

#### 步骤 3：定时释放未支付的锁定

```sql
-- 每分钟执行的定时任务
UPDATE reservations
SET reservation_status = 4  -- 已取消(超时释放)
WHERE reservation_status = 0  -- 待确认（待支付）
  AND lock_expire_at < NOW();
```

### 为什么这个方案可靠？

| 并发场景 | 结果 |
|---------|------|
| 用户A和用户B同时预订同一房间同一时段 | ✅ `FOR UPDATE` 保证先到者获得行锁，后者阻塞等待，醒来后发现冲突并报错 |
| 用户A预订了14:00-16:00，用户B想预订15:00-17:00 | ✅ 时间重叠检测 SQL 会发现 A 的 end(16:00) > B's start(15:00)，拒绝 B |
| 用户A预订后未支付，15分钟后锁定自动释放 | ✅ 定时任务把 status 改为"已取消"，房间重新变为可预订 |
| 支付过程中网络抖动，回调重试 | ✅ 幂等键表保证支付不会重复入账 |
| 设备离线导致门禁状态不同步 | ✅ `room_status_projections` 是缓存层，以 `reservations` 为准 |

### 补充：Redis 分布式锁作为第二道防线

对于超高并发场景（如热门门店整点秒杀），可以在数据库行锁之前加一层 Redis 分布式锁减少数据库压力：

```
用户点击"立即预订"
  → Redis SETNX room:{roomId}:lock {userId} EX 10
  → 获取锁成功 → 进入数据库事务（FOR UPDATE）
  → 获取锁失败 → 前端提示"该房间正在被其他人预订，请稍候"
  → 事务完成后 DEL room:{roomId}:lock
```

---

## 四、索引设计补充说明

### 复合索引的最左匹配原则应用

```sql
-- ✅ 好的设计：商家后台常用查询 "某门店在某时间段内的所有订单"
KEY idx_orders_store_time (store_id, start_time)

-- ✅ 好的设计：用户端常用查询 "我的订单（按时间倒序）"
KEY idx_orders_user_created (user_id, created_at DESC)

-- ⚠️ 注意：(store_id, start_time) 可以加速 store_id 单独查询，
--     但 (start_time, store_id) 不能单独加速 store_id 查询
--     所以把更高频的过滤条件放在复合索引左侧
```

### 覆盖索引优化（避免回表）

```sql
-- 商家后台列表页通常只需要: order_no, status, total_amount, user_id, created_at
-- 如果这5个字段都在索引里，就不需要回表查主表了
KEY idx_order_list (store_id, order_status, created_at)
  INCLUDE (order_no, total_amount, user_id)  -- MySQL 8.0+ 的 INCLUDE 索引
```

---

## 五、字符集与排序规则建议

```sql
-- 全局统一
charset: utf8mb4          -- 支持 emoji 和全 Unicode（微信昵称等）
collation: utf8mb4_unicode_ci  -- 大小写不敏感，多语言友好
-- 不要用 utf8mb4_general_ci（排序不够准确）或 utf8（不支持4字节字符）
```

---

## 六、连接池与读写分离建议（未来扩展）

当前阶段 Aliyun RDS 单节点足够。当达到以下阈值时考虑读写分离：

| 指标 | 阈值 | 应对措施 |
|------|------|---------|
| QPS | > 3000 | 读写分离（1主2从） |
| 单表行数 | > 2000万 | 分表（按 user_id hash 或 store_id 范围） |
| 存储空间 | > 500GB | 冷热数据分离（归档库） |
| 慢查询占比 | > 5% | 索引优化 + 引擎内缓存(Redis) |

---

*文档版本: v1.0 | 创建日期: 2026-07-21 | 适用 MySQL 8.0+*
