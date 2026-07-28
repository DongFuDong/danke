# 门店与房间模块价格规则

## 1. 目标

本文件定义新系统如何承接旧系统的分时段价格、押金、最低消费、会员日、套餐价。

## 2. 旧价格来源

旧系统价格并非只有一个来源，而是 3 层叠加：

1. `hy_carport_cate`
   - 旧基础字段：`base_time/base_price/over_price/yajin`
2. `hy_wash_price`
   - 分时段价格和免押档位
3. `hy_member_day`
   - 会员日价格覆盖
4. `hy_store_price`
   - 套餐价/免押固定价

## 3. 旧字段语义

### 3.1 分类默认价格

旧分类字段：

- `base_time`: 基础时长
- `base_price`: 基础价格
- `over_price`: 超时价格
- `yajin`: 押金

问题：

- 这些字段会被 `wash_price` 和 `member_day` 覆盖，不是真正最终价格。

### 3.2 分时段价格 `hy_wash_price`

已确认字段：

- `start`, `end`
- `second_interval`
- `price`
- `price_per_second`
- `yajin`
- `min_spend`
- `min_spend_time`
- `no_deposit_list`
- `base_price`
- `over_price`

旧代码行为：

- `Store::carportCateEdit()` 强制所有时段拼满 24 小时
- 第一段必须从 `00:00` 开始
- 最后一段必须在 `00:00` 结束
- `price_per_second = price * 100 / 3600`
- `min_spend_time = min_spend * 100 / price_per_second`

### 3.3 套餐价 `hy_store_price`

已确认字段：

- `plan_name`
- `plan_time`
- `plan_price`
- `type`
- `status`

用途：

- 用户端固定时长套餐
- 预约与开台创建订单时记录 `store_price_id`

### 3.4 会员日 `hy_member_day`

已确认字段：

- `store_id`
- `week`
- `day`
- `time`
- `base_price`
- `over_price`

旧行为：

- 命中会员日时覆盖当前房间的 `base_time/base_price/over_price`
- 会员日按门店生效，不按房间分类区分

## 4. 旧价格优先级

根据 `Index::carport()` / `carportDetail()` 的实际顺序，旧系统大体优先级如下：

1. 先取分类基础字段
2. 再按当前时段命中 `wash_price`
3. 如果今天命中 `member_day`，再覆盖 `base_time/base_price/over_price`
4. 如果用户主动选择 `store_price` 套餐，则按套餐价走固定价格

注意：

- 旧系统没有形成统一文档，以上优先级是从代码顺序反推出来的。

## 5. 新系统建议规则

### 5.1 分层建模

建议固定为：

1. `SegmentPriceRule`
   - 当前时段价格
2. `MemberDayRule`
   - 特殊日覆盖
3. `PackagePricePlan`
   - 用户主动选择的固定套餐

### 5.2 计算顺序

建议统一为：

1. 找到当前有效时段规则
2. 如果命中会员日，覆盖基础价格参数
3. 如果用户选择套餐价，则套餐价替代“按时计费”
4. 再计算押金、免押、最低消费

## 6. 押金规则

旧系统押金来源：

- 分类默认 `yajin`
- `wash_price.yajin`
- 部分逻辑受 `card_is_no_deposit`、`no_deposit_list` 影响

建议新系统拆成：

- `deposit_amount`
- `deposit_mode`
  - `required`
  - `waived_by_package`
  - `waived_by_member_card`
  - `waived_by_config`

## 7. 最低消费

旧系统字段：

- `min_spend`
- `min_spend_time`

旧意义：

- `min_spend` 是最少收费金额
- `min_spend_time` 是按当前单价折算出的最小时长阈值

建议新系统保留：

- `minimum_charge_amount`
- `minimum_charge_duration_seconds`

## 8. 免押档位

旧字段：`no_deposit_list`

旧行为：

- 旧系统默认 `[1..9]`
- 与 `Price::getNoDepositPrice()` 一起计算固定档位价格

迁移风险：

- 部分旧代码按“小时”理解这个值
- 部分旧代码按“分钟换算”的形式使用这个值

结论：

- 新系统必须明确一个单位，推荐统一成分钟。
- 迁移时需要把旧值和旧订单样本对照校验。

## 9. 会员日

旧系统会员日是“按门店覆盖价格”，不是营销打折。

建议新系统字段：

- `store_id`
- `rule_type`
  - `weekday`
  - `month_day`
- `rule_value`
- `override_base_duration_minutes`
- `override_base_price`
- `override_over_price`

## 10. 套餐价

建议新系统把 `hy_store_price` 独立为 `PackagePricePlan`：

- `plan_name`
- `business_type`
- `duration_minutes`
- `sale_price`
- `status`
- `sort_order`

不要继续把它拼进门店详情主对象里作为“顺带带出”的字段。

## 11. 必须保留的旧兼容行为

1. 用户端仍需要拿到当前房间的“当前可见价格摘要”。
2. 用户端仍需要看到套餐列表。
3. 商户端仍需要能编辑分时段价格。
4. 会员日覆盖规则不能在第一阶段丢失。

## 12. 已知不一致

1. `wash_price.price` 与 `wash_price.base_price` 在旧逻辑里存在双轨语义。
2. `price_per_second` 有时代码从 `price` 算，有时代码从 `base_price` 算。
3. `store_price.plan_time` 的后台文案是分钟，但部分业务讨论习惯说“几小时套餐”。

这些不一致在迁移设计时必须先统一，再进入实现。
