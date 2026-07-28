export interface MerchantCollabMeta {
  total?: number;
}

export interface MerchantCollabSummaryCard {
  open_issue_count: number;
  resolved_issue_count: number;
  pending_cleaning_count: number;
  in_progress_cleaning_count: number;
  overdue_cleaning_count: number;
  room_recovery_anomaly_count: number;
  active_cleaner_count: number;
  tracked_store_count: number;
}

export interface MerchantStoreOperationSummary {
  store_id: number;
  store_name: string;
  open_status: string;
  today_order_count: number;
  in_use_room_count: number;
  wait_clean_room_count: number;
  cleaning_room_count: number;
  open_issue_count: number;
  resolved_issue_count: number;
}

export interface MerchantAnomalyHighlight {
  code: string;
  label: string;
  count: number;
}

export interface MerchantCollaborationOverview {
  summary: MerchantCollabSummaryCard;
  store_operation_summary: MerchantStoreOperationSummary[];
  anomaly_highlights: MerchantAnomalyHighlight[];
  generated_at: string;
}

export interface MerchantCleanerSummary {
  merchant_user_id: number;
  display_name: string;
  mobile?: string | null;
  status: string;
  role_code: string;
  role_name: string;
  default_store_id?: number | null;
  default_store_name?: string | null;
  pending_task_count: number;
  in_progress_task_count: number;
  overdue_task_count: number;
  latest_task_room_name?: string | null;
  latest_task_status?: string | null;
}

export interface MerchantCleaningTask {
  room_id: number;
  store_id: number;
  store_name?: string | null;
  room_name: string;
  order_no?: string | null;
  current_state: string;
  task_status: 'pending' | 'in_progress';
  task_status_text: string;
  wait_clean_at?: string | null;
  cleaning_started_at?: string | null;
  cleaning_finished_at?: string | null;
  assigned_cleaner_user_id?: number | null;
  assigned_cleaner_name?: string | null;
  assigned_cleaner_mobile?: string | null;
  elapsed_minutes: number;
  is_overdue: boolean;
  latest_recovery_at?: string | null;
}

export interface MerchantRecoverySteps {
  order_finished_at?: string | null;
  wait_clean_at?: string | null;
  cleaning_started_at?: string | null;
  cleaning_finished_at?: string | null;
  room_recovered_at?: string | null;
}

export interface MerchantRecoveryFlow {
  order_id: number;
  order_no: string;
  store_id?: number | null;
  store_name?: string | null;
  room_id?: number | null;
  room_name?: string | null;
  order_status: string;
  room_current_state: string;
  steps: MerchantRecoverySteps;
  issues: string[];
  healthy: boolean;
}

export interface MerchantIssueTicket {
  ticket_no: string;
  store_id?: number | null;
  store_name?: string | null;
  room_id?: number | null;
  room_name?: string | null;
  merchant_user_id?: number | null;
  assigned_cleaner_user_id?: number | null;
  assigned_cleaner_name?: string | null;
  order_no?: string | null;
  anomaly_type: string;
  severity: string;
  title: string;
  description?: string | null;
  status: string;
  latest_follow_up?: string | null;
  resolution_summary?: string | null;
  resolved_at?: string | null;
  created_at?: string | null;
  updated_at?: string | null;
  meta?: Record<string, unknown> | null;
}

export interface MerchantIssueCreatePayload {
  store_id?: number | null;
  room_id?: number | null;
  merchant_user_id?: number | null;
  assigned_cleaner_user_id?: number | null;
  order_no?: string | null;
  anomaly_type: string;
  severity?: string;
  title: string;
  description?: string;
  status?: string;
  latest_follow_up?: string;
}

export interface MerchantIssueFollowUpPayload {
  follow_up: string;
  status?: string;
}

export interface MerchantIssueResolvePayload {
  resolution_summary: string;
  follow_up?: string;
}

export interface MerchantCollabListResponse<T> {
  items: T[];
  meta: MerchantCollabMeta;
}
