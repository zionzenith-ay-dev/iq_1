# ADR-006: Under-13 learners have no email or password

- **Date:** 2026-11-18
- **Status:** Accepted
- **Deciders:** Client, Lead Product Developer, Tech lead

## Context

Children under 13 can't give consent and shouldn't hold credentials that can be phished or shared.

## Decision

Guardians add children as profiles with a 4-digit PIN or a 4-picture password, usable only on devices the guardian trusts; consent is recorded with the policy version; 13–17s may self-register with guardian approval by email.

## Consequences

Good: no child email collected; lockout alerts go to parents. Bad: a child needs a trusted device or a class code. Built in step 0.7b.
