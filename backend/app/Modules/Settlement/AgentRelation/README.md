# AgentRelation Submodule

This submodule exists to keep franchisee-to-agent relations separate from merchant login identities, merchant permissions, and store visibility.

Core rules:

- Agent relation truth belongs to SettlementCenter
- Relation status changes must leave append-only operation logs
- Settlement rule inheritance may reference agent relations but may not store rule truth on `hy_com` forever
