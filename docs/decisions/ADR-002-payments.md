# ADR-002: Paystack first, Flutterwave second, Stripe for the diaspora

- **Date:** 2026-11-18
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Finance

## Context

Nigerian parents pay by card, bank transfer and USSD; schools pay by invoice and transfer; diaspora families pay in GBP/USD/EUR. Payment outages happen.

## Decision

Paystack at launch (cards, bank transfer, USSD); Flutterwave in phase 2 (mobile money, wider Africa, failover); Stripe in phase 3 when non-NGN prices are decided. All providers sit behind adapters; entitlements never depend on a provider directly.

## Options considered

| Option | Pros | Cons |
|---|---|---|
| Paystack + Flutterwave + Stripe (chosen) | Local methods, failover, diaspora coverage | Three integrations to maintain |
| One provider only | Simpler | Single point of failure; weaker coverage |

## Consequences

Webhooks are verified, stored raw, processed idempotently and confirmed server-to-server; daily reconciliation; double-entry ledger. See [../billing.md](../billing.md).

## Follow-up

Paystack business account (remaining work #12); Flutterwave in step 2.5; Stripe in step 3.5.
