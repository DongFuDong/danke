export interface SystemConfigSummaryCards {
  group_total: number;
  overridden_entry_total: number;
  high_risk_entry_total: number;
  recent_change_total: number;
}

export interface SystemConfigGroupCard {
  code: string;
  label: string;
  description: string;
  entry_total: number;
  overridden_entry_total: number;
  high_risk_entry_total: number;
  client_surfaces: string[];
  last_updated_at?: string | null;
}

export interface SystemConfigRiskGlossaryItem {
  code: string;
  label: string;
  description: string;
}

export interface SystemConfigOverviewResponse {
  summary_cards: SystemConfigSummaryCards;
  group_cards: SystemConfigGroupCard[];
  risk_glossary: SystemConfigRiskGlossaryItem[];
  generated_at?: string;
}

export interface SystemConfigOption {
  label: string;
  value: string;
}

export interface SystemConfigEntry {
  group_code: string;
  config_key: string;
  label: string;
  description: string;
  input_type: 'text' | 'textarea' | 'json' | 'switch' | 'select' | 'url' | 'password' | string;
  value_type: 'string' | 'boolean' | 'number' | 'json' | string;
  risk_level: 'low' | 'medium' | 'high' | string;
  client_surfaces: string[];
  is_secret: boolean;
  is_overridden: boolean;
  default_source: string;
  default_value?: unknown;
  effective_value?: unknown;
  has_effective_value: boolean;
  masked_value?: string | null;
  placeholder?: string | null;
  options?: SystemConfigOption[];
  updated_at?: string | null;
}

export interface SystemConfigRecentChange {
  id: number;
  version_no: string;
  change_action: string;
  changed_keys: string[];
  operator_id?: number | null;
  operator_type?: string | null;
  trace_id?: string | null;
  created_at?: string | null;
  before_payload?: Record<string, unknown>;
  after_payload?: Record<string, unknown>;
}

export interface SystemConfigGroupResponse {
  group: SystemConfigGroupCard;
  entries: SystemConfigEntry[];
  recent_changes: SystemConfigRecentChange[];
}

export interface SystemConfigUpdateEntry {
  config_key: string;
  value: unknown;
}

export interface SystemConfigUpdatePayload {
  entries: SystemConfigUpdateEntry[];
  change_note?: string;
}
