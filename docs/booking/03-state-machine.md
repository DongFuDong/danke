# Booking State Machine

## Status Enum

`BookingStatus` currently defines these states:

- `CREATED`
- `PENDING_PAYMENT`
- `PAID`
- `WAIT_USE`
- `IN_USE`
- `COMPLETED`
- `CANCELLED`
- `EXPIRED`
- `REFUNDING`
- `REFUNDED`
- `EXCEPTION`

## Legacy Status Mapping

Legacy `hy_prebook.status` and `hy_prebook_sub.status` values map as follows:

- `0 -> CANCELLED`
- `1 -> PENDING_PAYMENT`
- `2 -> WAIT_USE`
- `3 -> IN_USE`
- `4 -> COMPLETED`

Unknown legacy values fall back to `EXCEPTION` in the mapper.

## Transition Placeholder Rules

The current skeleton keeps explicit allowed-transition placeholders:

- `CREATED -> PENDING_PAYMENT | PAID | CANCELLED | EXCEPTION`
- `PENDING_PAYMENT -> PAID | CANCELLED | EXPIRED | EXCEPTION`
- `PAID -> WAIT_USE | CANCELLED | REFUNDING | EXCEPTION`
- `WAIT_USE -> IN_USE | CANCELLED | REFUNDING | EXCEPTION`
- `IN_USE -> COMPLETED | EXCEPTION`
- `REFUNDING -> REFUNDED | EXCEPTION`

Terminal placeholders for now:

- `COMPLETED`
- `CANCELLED`
- `EXPIRED`
- `REFUNDED`
- `EXCEPTION`

## Why The Placeholder Matters

The goal in C32 is not to finalize every reservation rule. The goal is to create a stable home for:

- the canonical enum
- allowed transition declaration
- transition validation hooks
- later booking, payment, refund, and order-transfer rules

This already prevents ad hoc state changes from being scattered across controllers and services.
