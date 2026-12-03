# IQSkool runbook — Production access (named people, MFA everywhere)

> Owner: Tech lead · Last reviewed: 2026-12-03 · Status: Current
> Purpose: who may reach production, how, and how access is granted, reviewed and removed. Related: [README](./README.md) · [security-qa-checklist.md SQ-V12, SQ-N01–N06, SQ-D01](../security-qa-checklist.md) · [rotate-secrets.md](./rotate-secrets.md)

**Severity:** Routine · **Applies:** production and staging

## 1. What it means

Only named people reach production, each with MFA, through one door, with the least access their job needs. The rules:

1. **Named accounts only.** No shared logins anywhere: servers, database, Cloudflare, Paystack, Kuda, GitHub, the hosting provider, the mail provider, Grafana. Every person has their own account.
2. **MFA on every console**, with a hardware key (FIDO2/WebAuthn) or an authenticator app; never SMS. Cloudflare, GitHub, Paystack, Kuda and the hosting provider are set to *require* it for the whole team.
3. **SSH through the bastion only**, with a hardware-backed key (`ssh-keygen -t ed25519-sk`). The app servers accept SSH only from the bastion (`bastion_cidr`), only for the `iqs-admins` group, keys only, no root (`infra/ansible/files/sshd-hardening.conf`).
4. **Least privilege.** The app uses `iqs_app` (no DDL, audit log append-only); releases use `iqs_migrator`; reports use `iqs_report_ro` on the replica (`php scripts/db-grants.php`). People use their own read-only database login; writes go through the app or a reviewed migration.
5. **Secrets live in the vault** (`group_vars/*/vault.yml`) and the providers' dashboards, never in the repository, chat or tickets. Gitleaks runs on every push.

## 2. Check (every quarter, and when anyone changes role)

1. Export members from each console and compare with the register; remove anyone not on it.
2. Check MFA is on for every account (GitHub org settings, Cloudflare members, Paystack team).
3. Check `/admin/staff` in IQSkool: every staff account has two-step sign-in and the smallest role.

## 3. Fix: grant access

1. The tech lead approves a request in writing (who, which systems, why, until when).
2. Add the person to `iqs_admins` in the vault with their `sk-ssh-ed25519` public key; run `ansible-playbook … site.yml --limit all --tags common` (or the whole play).
3. Invite them to the consoles they need with the smallest role (Cloudflare: *Administrator Read Only* unless they run DNS; Paystack: *Developer* or *Viewer*; GitHub: *Write*, never *Admin*).
4. Record the grant in the access register (date, approver, systems, expiry).

### Fix: remove access (the same day someone leaves or no longer needs it)

1. Move their name from `iqs_admins` to `iqs_removed_admins` in the vault and run the common play: the account and keys are deleted.
2. Remove them from every console; revoke their personal API tokens.
3. If they ever saw a shared secret (Paystack secret key, database root, APP_KEY), rotate it: [rotate-secrets.md](./rotate-secrets.md).
4. Suspend their IQSkool staff account (`/admin/staff`).

### Fix: break-glass

The database root password and a recovery SSH key are sealed in the vault; using either pages the tech lead, is written in the incident log with the reason, and both are rotated afterwards.

## 4. Confirm it is fixed

- The access register, the consoles' member lists and `iqs_admins` in the vault name the same people; every account shows MFA on; a removed person's SSH key is refused.

## 5. Escalate and record

Tech lead for any exception to these rules. Every grant, review and removal goes in the access register.
