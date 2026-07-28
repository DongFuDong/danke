import csv, io, re, json, math
from pathlib import Path
from datetime import datetime, timezone, timedelta
import zipfile, html

SRC = Path(r"E:\fudong\online-code\supereggshell-new\runtime-logs\super_eggshell_order_extract.sql")
OUT = Path(r"C:\Users\Thinkapd\Desktop\深大店遇见包间_20260627-20260628订单明细.xlsx")
STORE_ID = 95
CARPORT_ID = 646
TZ = timezone(timedelta(hours=8))
START = int(datetime(2026,6,27,0,0,0,tzinfo=TZ).timestamp())
END = int(datetime(2026,6,29,0,0,0,tzinfo=TZ).timestamp())

def sql_values_payload(line):
    i = line.find(' VALUES ')
    if i < 0: return None
    s = line[i+8:].strip()
    if s.endswith(';'): s = s[:-1]
    return s

def split_tuples(payload):
    tuples=[]; start=None; depth=0; in_str=False; esc=False
    for i,ch in enumerate(payload):
        if in_str:
            if esc:
                esc=False
            elif ch == '\\':
                esc=True
            elif ch == "'":
                # SQL escaped quote can be ''
                if i+1 < len(payload) and payload[i+1] == "'":
                    continue
                in_str=False
        else:
            if ch == "'":
                in_str=True
            elif ch == '(':
                if depth == 0: start=i+1
                depth += 1
            elif ch == ')':
                depth -= 1
                if depth == 0 and start is not None:
                    tuples.append(payload[start:i])
                    start=None
    return tuples

def parse_tuple(t):
    # Convert SQL tuple values to CSV-ish. MySQL dump strings escape with backslash.
    vals=[]; cur=[]; in_str=False; esc=False; i=0
    while i < len(t):
        ch=t[i]
        if in_str:
            if esc:
                maps={'n':'\n','r':'\r','t':'\t','0':'\0','b':'\b','Z':'\x1a'}
                cur.append(maps.get(ch,ch))
                esc=False
            elif ch == '\\':
                esc=True
            elif ch == "'":
                if i+1 < len(t) and t[i+1] == "'":
                    cur.append("'"); i += 1
                else:
                    in_str=False
            else:
                cur.append(ch)
        else:
            if ch == "'":
                in_str=True
            elif ch == ',':
                vals.append(''.join(cur).strip()); cur=[]
            else:
                cur.append(ch)
        i += 1
    vals.append(''.join(cur).strip())
    return [None if v.upper() == 'NULL' else v for v in vals]

def table_from_line(line):
    m=re.match(r"INSERT INTO `([^`]+)` VALUES", line)
    return m.group(1) if m else None

def to_int(v, default=0):
    try:
        if v is None or v == '': return default
        return int(float(v))
    except Exception:
        return default

def to_float(v):
    try:
        if v is None or v == '': return 0.0
        return float(v)
    except Exception:
        return 0.0

def dt(v):
    n=to_int(v)
    if n <= 0: return ''
    return datetime.fromtimestamp(n, TZ).strftime('%Y-%m-%d %H:%M:%S')

def duration(seconds):
    s=to_int(seconds)
    if s <= 0: return ''
    h=s//3600; m=(s%3600)//60; sec=s%60
    if sec: return f'{h}小时{m}分{sec}秒'
    return f'{h}小时{m}分'

stores={}; coms={}; carports={}; cates={}; members={}; cards={}
orders=[]; renews=[]; prebooks=[]; prebook_subs=[]; pay_records=[]; order_cards=[]
# Target sets expanded while parsing.
target_order_ids=set(); target_out_trades=set(); target_prebook_ids=set(); target_member_ids=set(); target_card_ids=set()

# Column indexes based on SHOW COLUMNS / dump structure.
for line in SRC.open('r', encoding='utf-8', errors='replace'):
    if not line.startswith('INSERT INTO `'): continue
    tbl=table_from_line(line)
    if tbl not in {'hy_store','hy_com','hy_carport','hy_carport_cate','hy_member','hy_card','hy_order_game','hy_order_game_sub','hy_prebook','hy_prebook_sub','hy_order_pay_record','hy_order_card'}:
        continue
    payload=sql_values_payload(line)
    if not payload: continue
    for tup in split_tuples(payload):
        v=parse_tuple(tup)
        if tbl=='hy_store':
            sid=to_int(v[0]);
            if sid==STORE_ID:
                stores[sid]={'id':sid,'com_id':to_int(v[1]),'store_name':v[2],'address':v[6]}
        elif tbl=='hy_com':
            cid=to_int(v[0]); coms[cid]={'id':cid,'name':v[1]}
        elif tbl=='hy_carport':
            cid=to_int(v[0]); sid=to_int(v[2])
            if sid==STORE_ID or cid==CARPORT_ID:
                carports[cid]={'id':cid,'com_id':to_int(v[1]),'store_id':sid,'cate_id':to_int(v[3]),'name':v[4],'status':v[7],'state':v[8],'orders_id':v[9]}
        elif tbl=='hy_carport_cate':
            cid=to_int(v[0]); sid=to_int(v[1])
            if sid==STORE_ID:
                cates[cid]={'id':cid,'store_id':sid,'name':v[2],'type':v[6],'room_type':v[7]}
        elif tbl=='hy_member':
            mid=to_int(v[0])
            # keep all compact enough
            members[mid]={'id':mid,'mobile': next((x for x in v if isinstance(x,str) and re.fullmatch(r'1\d{10}',x or '')), ''), 'nickname': v[2] if len(v)>2 else ''}
        elif tbl=='hy_card':
            cid=to_int(v[0]); com_id=to_int(v[1])
            cards[cid]={'id':cid,'com_id':com_id,'card_name':v[2],'price':to_float(v[10]),'free_time':to_int(v[8]),'third_card_id':v[21] if len(v)>21 else '', 'carport_cate_ids':v[22] if len(v)>22 else ''}
        elif tbl=='hy_order_game':
            oid=to_int(v[0]); create=to_int(v[55]); pay_time=to_int(v[56]); finish=to_int(v[59])
            sid=to_int(v[25]); carport=to_int(v[26]); origin=to_int(v[27])
            time_fields=[create,pay_time,finish,to_int(v[57]),to_int(v[58])]
            in_range=any(START <= t < END for t in time_fields if t)
            if sid==STORE_ID and (carport==CARPORT_ID or origin==CARPORT_ID) and in_range:
                row={'raw':v,'id':oid,'out_trade_no':v[1],'pay_out_trade_no':v[2],'transaction_id':v[3],'pay_transaction_id':v[4],
                     'member_id':to_int(v[5]),'staff_id':to_int(v[6]),'play_type':to_int(v[7]),'pay_type':to_int(v[8]),
                     'order_money':to_float(v[11]),'total_money':to_float(v[12]),'actual_online_money':to_float(v[13]),
                     'pay_money':to_float(v[14]),'pay_money1':to_float(v[15]),'pay_money2':to_float(v[16]),
                     'refund_money':to_float(v[17]),'refund_balance':to_float(v[18]),'refund_online':to_float(v[19]),
                     'actual_balance_money':to_float(v[20]),'balance':to_float(v[21]),'pay_balance':to_float(v[22]),'sale_money':to_float(v[23]),
                     'com_id':to_int(v[24]),'store_id':sid,'carport_id':carport,'origin_carport_id':origin,'is_change_room':to_int(v[28]),
                     'store_price_id':to_int(v[29]),'plan_time':to_int(v[30]),'plan_price':to_float(v[31]),'member_card_id':to_int(v[32]),'card_id':to_int(v[33]),
                     'card_money':to_float(v[34]),'card_free_time':to_int(v[35]),'card_is_buy':to_int(v[36]),'member_coupon_id':v[39],
                     'time':to_int(v[40]),'minute':to_int(v[41]),'status':to_int(v[49]),'pay_way':to_int(v[50]),'order_type':to_int(v[51]),'remark':v[52],
                     'create_time':create,'pay_time':pay_time,'pay_create_time':to_int(v[57]),'pay_pay_time':to_int(v[58]),'finish_time':finish,
                     'total_game_time':to_int(v[60]),'has_renew':to_int(v[79]),'prebook_id':to_int(v[86]) if len(v)>86 else 0,
                     'orig_balance':to_float(v[87]) if len(v)>87 else 0,'orig_online_money':to_float(v[88]) if len(v)>88 else 0,'admin_free_time':to_int(v[-1])}
                orders.append(row); target_order_ids.add(oid); target_out_trades.add(v[1]); target_member_ids.add(row['member_id']); target_card_ids.add(row['card_id']);
                if row['prebook_id']: target_prebook_ids.add(row['prebook_id'])
        elif tbl=='hy_order_game_sub':
            subid=to_int(v[0]); oid=to_int(v[1]); create=to_int(v[56]); pay_time=to_int(v[57])
            sid=to_int(v[26]); carport=to_int(v[27]); origin=to_int(v[28])
            in_range=any(START <= t < END for t in [create,pay_time,to_int(v[58]),to_int(v[59])] if t)
            if (oid in target_order_ids) or (sid==STORE_ID and (carport==CARPORT_ID or origin==CARPORT_ID) and in_range):
                row={'raw':v,'id':subid,'order_id':oid,'out_trade_no':v[2],'pay_out_trade_no':v[3],'transaction_id':v[4],'pay_transaction_id':v[5],
                     'member_id':to_int(v[6]),'staff_id':to_int(v[7]),'play_type':to_int(v[8]),'pay_type':to_int(v[9]),
                     'order_money':to_float(v[12]),'total_money':to_float(v[13]),'actual_online_money':to_float(v[14]),'pay_money':to_float(v[15]),
                     'refund_money':to_float(v[18]),'balance':to_float(v[22]),'pay_balance':to_float(v[23]),'store_id':sid,'carport_id':carport,
                     'origin_carport_id':origin,'plan_time':to_int(v[31]),'plan_price':to_float(v[32]),'member_card_id':to_int(v[33]),'card_id':to_int(v[34]),
                     'card_money':to_float(v[35]),'card_free_time':to_int(v[36]),'member_coupon_id':v[40],'time':to_int(v[41]),'minute':to_int(v[42]),
                     'status':to_int(v[50]),'pay_way':to_int(v[51]),'order_type':to_int(v[52]),'remark':v[53],
                     'create_time':create,'pay_time':pay_time,'pay_create_time':to_int(v[58]),'pay_pay_time':to_int(v[59]),'finish_time':to_int(v[60]),
                     'total_game_time':to_int(v[61]),'is_renew':to_int(v[70]),'is_system':to_int(v[71]),'prebook_id':to_int(v[86]) if len(v)>86 else 0}
                renews.append(row); target_order_ids.add(oid); target_out_trades.add(row['out_trade_no']); target_member_ids.add(row['member_id']); target_card_ids.add(row['card_id'])
                if row['prebook_id']: target_prebook_ids.add(row['prebook_id'])
        elif tbl=='hy_prebook':
            pid=to_int(v[0]); sid=to_int(v[5]); carport=to_int(v[3]); origin=to_int(v[4])
            times=[to_int(v[24]),to_int(v[26]),to_int(v[30]),to_int(v[31]),to_int(v[32]),to_int(v[41])]
            linked_order=to_int(v[28])
            if pid in target_prebook_ids or linked_order in target_order_ids or (sid==STORE_ID and (carport==CARPORT_ID or origin==CARPORT_ID) and any(START <= t < END for t in times if t)):
                row={'raw':v,'id':pid,'out_trade_no':v[1],'member_id':to_int(v[2]),'carport_id':carport,'origin_carport_id':origin,'store_id':sid,
                     'store_price_id':to_int(v[6]),'plan_price':to_float(v[7]),'plan_time':to_int(v[8]),'card_id':to_int(v[9]),'card_name':v[10],
                     'card_free_time':to_int(v[11]),'card_free_price':to_float(v[12]),'card_price':to_float(v[13]),'card_is_buy':to_int(v[14]),
                     'online_amount':to_float(v[15]),'balance_amount':to_float(v[16]),'refund_amount':to_float(v[17]),'member_card_id':to_int(v[23]),
                     'start_time':to_int(v[24]),'origin_start_time':to_int(v[25]),'end_time':to_int(v[26]),'origin_end_time':to_int(v[27]),
                     'order_id':linked_order,'pay_type':to_int(v[29]),'pay_time':to_int(v[30]),'transfer_time':to_int(v[31]),'finish_time':to_int(v[32]),
                     'transaction_id':v[33],'order_type':to_int(v[34]),'status':to_int(v[35]),'total_game_time':to_int(v[40]),'create_time':to_int(v[41]),'update_time':to_int(v[42])}
                prebooks.append(row); target_prebook_ids.add(pid); target_order_ids.add(linked_order); target_out_trades.add(row['out_trade_no']); target_member_ids.add(row['member_id']); target_card_ids.add(row['card_id'])
        elif tbl=='hy_order_pay_record':
            oid=to_int(v[1]); subid=to_int(v[2]); sid=to_int(v[5]); out=v[9]
            if oid in target_order_ids or out in target_out_trades or sid==STORE_ID:
                # date filter for unrelated store records
                if oid in target_order_ids or out in target_out_trades or (START <= to_int(v[15]) < END):
                    pay_records.append({'id':to_int(v[0]),'order_id':oid,'sub_order_id':subid,'ref_type':to_int(v[3]),'com_id':to_int(v[4]),'store_id':sid,
                                        'member_id':to_int(v[6]),'pay_channel':to_int(v[7]),'pay_amount':to_float(v[8]),'coupon_amount':to_float(v[9]),
                                        'out_trade_no':v[10] if len(v)>10 else out,'channel_trade_no':v[11] if len(v)>11 else '', 'status':to_int(v[15]) if len(v)>15 else 0,
                                        'create_time':to_int(v[16]) if len(v)>16 else 0, 'pay_time':to_int(v[17]) if len(v)>17 else 0})
        elif tbl=='hy_order_card':
            ogid=to_int(v[21]) if len(v)>21 else 0
            if ogid in target_order_ids or (to_int(v[6])==STORE_ID and START <= to_int(v[16]) < END):
                order_cards.append({'id':to_int(v[0]),'out_trade_no':v[1],'transaction_id':v[2],'member_id':to_int(v[3]),'pay_money':to_float(v[4]),'pay_type':to_int(v[5]),'com_id':to_int(v[6]),'store_id':to_int(v[7]),'card_id':to_int(v[8]),'coupon_id':to_int(v[9]),'status':to_int(v[14]),'order_game_id':ogid,'member_card_id':to_int(v[22]) if len(v)>22 else 0,'prebook_id':to_int(v[24]) if len(v)>24 else 0,'create_time':to_int(v[16]),'pay_time':to_int(v[17])})

status_map={0:'已失效/取消',1:'待下单',2:'已支付/待使用',3:'进行中',4:'已完成'}
pay_type_map={1:'微信/线上',2:'余额/储值',3:'第三方/团购',4:'组合/其他'}
pay_way_map={1:'线上',2:'余额',3:'现金/其他'}
play_type_map={1:'现场开台',2:'预约开台',3:'第三方/卡券'}
order_type_map={1:'普通订单',2:'预约订单/预订单'}

def member_label(mid):
    m=members.get(mid,{})
    return m.get('mobile') or m.get('nickname') or str(mid or '')

def room_name(cid): return carports.get(cid,{}).get('name', str(cid or ''))
def cate_name(cid): return cates.get(carports.get(cid,{}).get('cate_id'),{}).get('name','')
def card_name(cid): return cards.get(cid,{}).get('card_name','') if cid else ''

def main_row(o):
    related_renew=[r for r in renews if r['order_id']==o['id']]
    related_prebook=[p for p in prebooks if p['id']==o.get('prebook_id') or p['order_id']==o['id']]
    related_pay=[p for p in pay_records if p['order_id']==o['id'] or p['out_trade_no'] in {o['out_trade_no'], o.get('pay_out_trade_no','')}]
    start=o['pay_time'] or o['create_time']
    planned_end=start + o['time'] if start and o['time'] else 0
    return {
        '日期': dt(o['create_time'])[:10], '订单ID': o['id'], '订单号': o['out_trade_no'], '支付单号': o['pay_out_trade_no'], '微信/渠道流水号': o['transaction_id'] or o['pay_transaction_id'],
        '门店ID': o['store_id'], '门店名称': stores.get(o['store_id'],{}).get('store_name','深圳南山深大店'), '加盟商ID': o['com_id'], '加盟商名称': coms.get(o['com_id'],{}).get('name',''),
        '房间ID': o['carport_id'], '原房间ID': o['origin_carport_id'], '房间名称': room_name(o['carport_id']) or room_name(o['origin_carport_id']), '房型': cate_name(o['carport_id']) or cate_name(o['origin_carport_id']),
        '会员ID': o['member_id'], '会员信息': member_label(o['member_id']), '订单状态': status_map.get(o['status'], o['status']), '订单类型': order_type_map.get(o['order_type'], o['order_type']), '开台类型': play_type_map.get(o['play_type'], o['play_type']), '支付类型': pay_type_map.get(o['pay_type'], o['pay_type']), '支付方式': pay_way_map.get(o['pay_way'], o['pay_way']),
        '下单时间': dt(o['create_time']), '支付时间': dt(o['pay_time']), '开始时间估算': dt(start), '计划结束时间估算': dt(planned_end), '完成时间': dt(o['finish_time']),
        '购买时长(分钟)': o['minute'], '使用时长字段': duration(o['time']), '实际总使用时长': duration(o['total_game_time']), '计划时长(分钟)': o['plan_time'],
        '订单原价': o['order_money'], '订单总额': o['total_money'], '线上实收': o['actual_online_money'], '支付金额': o['pay_money'], '余额支付': o['balance'] or o['pay_balance'] or o['actual_balance_money'], '退款金额': o['refund_money'], '退款余额': o['refund_balance'], '退款线上': o['refund_online'],
        '卡券ID': o['card_id'], '卡券名称': card_name(o['card_id']), '卡券抵扣金额': o['card_money'], '会员卡/卡券记录ID': o['member_card_id'], '优惠券字段': o['member_coupon_id'],
        '是否换房': '是' if o['is_change_room'] else '否', '是否有续时': '是' if (o['has_renew'] or related_renew) else '否', '续时次数': len(related_renew), '续时总金额': round(sum(r['pay_money'] or r['actual_online_money'] or r['total_money'] for r in related_renew),2), '续时时长合计(分钟)': sum(r['minute'] for r in related_renew),
        '关联预约ID': o.get('prebook_id') or '', '预约开始时间': dt(related_prebook[0]['start_time']) if related_prebook else '', '预约结束时间': dt(related_prebook[0]['end_time']) if related_prebook else '', '预约状态': status_map.get(related_prebook[0]['status'], related_prebook[0]['status']) if related_prebook else '',
        '支付记录数': len(related_pay), '备注': o['remark'] or ''
    }

def renew_row(r):
    return {'主订单ID':r['order_id'],'续时ID':r['id'],'续时订单号':r['out_trade_no'],'支付单号':r['pay_out_trade_no'],'状态':status_map.get(r['status'],r['status']),'会员ID':r['member_id'],'会员信息':member_label(r['member_id']),'房间ID':r['carport_id'],'房间名称':room_name(r['carport_id']) or room_name(r['origin_carport_id']),'创建时间':dt(r['create_time']),'支付时间':dt(r['pay_time']),'续时时长(分钟)':r['minute'],'续时秒数字段':duration(r['time']),'金额':r['pay_money'] or r['actual_online_money'] or r['total_money'],'线上金额':r['actual_online_money'],'余额金额':r['balance'] or r['pay_balance'],'卡券ID':r['card_id'],'卡券名称':card_name(r['card_id']),'是否系统续时':'是' if r['is_system'] else '否','备注':r['remark'] or ''}

def prebook_row(p):
    return {'预约ID':p['id'],'关联订单ID':p['order_id'],'预约单号':p['out_trade_no'],'状态':status_map.get(p['status'],p['status']),'会员ID':p['member_id'],'会员信息':member_label(p['member_id']),'房间ID':p['carport_id'],'房间名称':room_name(p['carport_id']) or room_name(p['origin_carport_id']),'创建时间':dt(p['create_time']),'预约开始':dt(p['start_time']),'预约结束':dt(p['end_time']),'支付时间':dt(p['pay_time']),'完成时间':dt(p['finish_time']),'计划时长(分钟)':p['plan_time'],'线上金额':p['online_amount'],'余额金额':p['balance_amount'],'退款金额':p['refund_amount'],'卡券ID':p['card_id'],'卡券名称':p['card_name'] or card_name(p['card_id'])}

def pay_row(p):
    return {'支付记录ID':p['id'],'主订单ID':p['order_id'],'子订单ID':p['sub_order_id'],'记录类型':p['ref_type'],'门店ID':p['store_id'],'会员ID':p['member_id'],'支付渠道':p['pay_channel'],'支付金额':p['pay_amount'],'外部订单号':p['out_trade_no'],'渠道流水号':p['channel_trade_no'],'状态':p['status'],'创建时间':dt(p['create_time']),'支付时间':dt(p['pay_time'])}

main_rows=[main_row(o) for o in sorted(orders, key=lambda x:(x['create_time'],x['id']))]
renew_rows=[renew_row(r) for r in sorted(renews, key=lambda x:(x['create_time'],x['id'])) if r['order_id'] in target_order_ids or r['carport_id']==CARPORT_ID or r['origin_carport_id']==CARPORT_ID]
prebook_rows=[prebook_row(p) for p in sorted(prebooks, key=lambda x:(x['create_time'],x['id']))]
pay_rows=[pay_row(p) for p in sorted(pay_records, key=lambda x:(x['create_time'],x['id'])) if p['order_id'] in target_order_ids or p['out_trade_no'] in target_out_trades]
summary=[
    {'项目':'数据来源','值':str(SRC)}, {'项目':'导出时间','值':datetime.now(TZ).strftime('%Y-%m-%d %H:%M:%S')},
    {'项目':'筛选门店','值':'深圳南山深大店 / store_id=95 / com_id=88'}, {'项目':'筛选房间','值':'遇见（小包Switch） / carport_id=646'},
    {'项目':'筛选日期','值':'2026-06-27 00:00:00 至 2026-06-28 23:59:59'}, {'项目':'主订单数量','值':len(main_rows)}, {'项目':'续时记录数量','值':len(renew_rows)}, {'项目':'预约记录数量','值':len(prebook_rows)}, {'项目':'支付记录数量','值':len(pay_rows)},
    {'项目':'订单金额合计','值':round(sum(r['订单总额'] for r in main_rows),2)}, {'项目':'主订单支付金额合计','值':round(sum(r['支付金额'] for r in main_rows),2)}, {'项目':'续时金额合计','值':round(sum(r['金额'] for r in renew_rows),2)},
]

# Minimal XLSX writer
def col_letter(n):
    s=''
    while n:
        n,rem=divmod(n-1,26); s=chr(65+rem)+s
    return s

def write_sheet_xml(rows):
    headers=list(rows[0].keys()) if rows else ['提示']
    if not rows: rows=[{'提示':'没有查询到符合条件的数据'}]
    widths=[max(10, min(45, max(len(str(r.get(h,''))) for r in rows+[dict(zip(headers,headers))]) + 2)) for h in headers]
    xml=['<?xml version="1.0" encoding="UTF-8" standalone="yes"?>','<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">']
    xml.append('<cols>' + ''.join(f'<col min="{i+1}" max="{i+1}" width="{w}" customWidth="1"/>' for i,w in enumerate(widths)) + '</cols>')
    xml.append('<sheetData>')
    def cell(v, r, c, style=0):
        ref=f'{col_letter(c)}{r}'
        if isinstance(v,(int,float)) and not isinstance(v,bool):
            return f'<c r="{ref}" s="{style}"><v>{v}</v></c>'
        text=html.escape('' if v is None else str(v))
        return f'<c r="{ref}" t="inlineStr" s="{style}"><is><t>{text}</t></is></c>'
    xml.append('<row r="1">' + ''.join(cell(h,1,i+1,1) for i,h in enumerate(headers)) + '</row>')
    for ri,row in enumerate(rows, start=2):
        xml.append(f'<row r="{ri}">' + ''.join(cell(row.get(h,''),ri,ci+1,0) for ci,h in enumerate(headers)) + '</row>')
    xml.append('</sheetData><autoFilter ref="A1:%s%d"/>' % (col_letter(len(headers)), len(rows)+1))
    xml.append('</worksheet>')
    return ''.join(xml)

def make_xlsx(path, sheets):
    path.parent.mkdir(parents=True, exist_ok=True)
    with zipfile.ZipFile(path,'w',zipfile.ZIP_DEFLATED) as z:
        z.writestr('[Content_Types].xml','''<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/><Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>''' + ''.join(f'<Override PartName="/xl/worksheets/sheet{i}.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>' for i in range(1,len(sheets)+1)) + '</Types>')
        z.writestr('_rels/.rels','''<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>''')
        z.writestr('xl/_rels/workbook.xml.rels','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' + ''.join(f'<Relationship Id="rId{i}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet{i}.xml"/>' for i in range(1,len(sheets)+1)) + f'<Relationship Id="rId{len(sheets)+1}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>')
        z.writestr('xl/workbook.xml','<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' + ''.join(f'<sheet name="{html.escape(name)}" sheetId="{i}" r:id="rId{i}"/>' for i,(name,_) in enumerate(sheets, start=1)) + '</sheets></workbook>')
        z.writestr('xl/styles.xml','''<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs></styleSheet>''')
        for i,(name,rows) in enumerate(sheets, start=1): z.writestr(f'xl/worksheets/sheet{i}.xml', write_sheet_xml(rows))

make_xlsx(OUT, [('汇总',summary),('主订单明细',main_rows),('续时明细',renew_rows),('预约明细',prebook_rows),('支付记录',pay_rows)])
print('OUT=', OUT)
print('main=',len(main_rows),'renew=',len(renew_rows),'prebook=',len(prebook_rows),'pay=',len(pay_rows))
for r in main_rows[:10]: print(r['订单号'], r['房间名称'], r['下单时间'], r['订单总额'])
