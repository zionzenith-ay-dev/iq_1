<?php
/** IQSkool — English: admin and finance consoles (step 0.10). Spec: docs/roles.md §3 · docs/billing.md §8 */
declare(strict_types=1);

return [
    // overview
    'overview_title' => 'Platform overview', 'overview_lead' => 'People, sign-ups and what each team has waiting.',
    'stat_users' => 'Accounts', 'stat_signups' => 'Sign-ups (7 days)', 'stat_learners' => 'Learner profiles', 'stat_pending_consent' => 'Waiting for a parent',
    'stat_locked' => 'Locked accounts', 'stat_deletions' => 'Deletions scheduled',
    'queues' => 'Queues by team', 'q_orgs' => 'Schools and clubs to verify', 'q_refunds' => 'Refunds waiting', 'q_failed' => 'Failed payments (7 days)',
    'q_subjects' => 'Tutor subjects in review', 'q_webhooks' => 'Webhook errors', 'open' => 'Open',
    'health' => 'Health', 'health_db' => 'Database', 'health_payments' => 'Payments (Paystack or local mock)', 'health_mail' => 'Email', 'health_storage' => 'Storage writable',
    'ok' => 'OK', 'problem' => 'Needs attention', 'migrations' => '{n} migrations applied',
    // users
    'users_title' => 'Users and roles', 'users_lead' => 'Find an account, lock or unlock it, and grant staff roles. Every change is recorded in the audit log.',
    'search' => 'Search', 'search_users' => 'Name or email', 'status' => 'Status', 'any' => 'Any', 'staff_only' => 'Staff only', 'filter' => 'Filter',
    'name' => 'Name', 'email' => 'Email', 'role' => 'Role', 'joined' => 'Joined', 'last_seen' => 'Last sign-in', 'staff_roles' => 'Staff roles', 'none' => 'None',
    'no_users' => 'No accounts match.', 'manage' => 'Manage', 'back_users' => 'Back to users',
    'statuses' => ['pending_verification' => 'Email not verified', 'pending_consent' => 'Waiting for a parent', 'active' => 'Active', 'locked' => 'Locked', 'deleted' => 'Deleted'],
    'staff_role_names' => ['admin' => 'Admin', 'safeguarding' => 'Safeguarding', 'support' => 'Support', 'finance' => 'Finance', 'game_manager' => 'Game manager',
                           'exam_manager' => 'Exam manager', 'author' => 'Author', 'ml' => 'ML engineer'],
    'memberships' => 'Organisations', 'lock' => 'Lock account', 'unlock' => 'Unlock account', 'lock_note' => 'Locking signs the person out on every device.',
    'grant' => 'Grant role', 'revoke' => 'Remove', 'grant_note' => 'Staff must turn on two-step verification at their next sign-in.',
    'user_missing' => 'That account doesn’t exist.', 'not_yourself' => 'You can’t do that to your own account.', 'not_locked' => 'That account isn’t locked.',
    'bad_role' => 'Choose a staff role from the list.', 'bad_action' => 'That action isn’t available.', 'saved' => 'Saved.',
    // organisations
    'orgs_title' => 'Organisations', 'orgs_lead' => 'Schools, clubs and tutor organisations can’t buy seats until they are verified. Check the school’s registration before verifying.',
    'search_orgs' => 'Organisation name', 'type' => 'Type', 'types' => ['household' => 'Household', 'school' => 'School', 'club' => 'Club', 'tutor_org' => 'Tutor organisation'],
    'unverified_only' => 'Not verified yet', 'members' => 'Members', 'verified' => 'Verified', 'not_verified' => 'Not verified', 'verify' => 'Verify', 'unverify' => 'Remove verification',
    'no_orgs' => 'No organisations match.', 'org_verified' => 'Organisation verified.', 'org_unverified' => 'Verification removed.', 'org_missing' => 'Households don’t need verifying.',
    // price book
    'catalog_title' => 'Price book', 'catalog_lead' => 'Prices in naira. A change starts now for new orders; past receipts keep the price that applied. Plans sell for 3, 6 and 12 months.',
    'months' => '{n} months', 'month' => '1 month', 'price' => 'Price (₦)', 'from' => 'Since', 'region' => 'Region', 'save' => 'Save', 'inactive' => 'Not for sale',
    'bad_price' => 'Enter a price between ₦1 and ₦5,000,000.', 'price_missing' => 'That price no longer exists — reload the page.', 'price_saved' => 'Price changed. New orders use it from now.',
    'kinds' => ['plan' => 'Learner plan', 'bulk_plan' => 'Family bundle', 'seat_license' => 'School seats', 'course' => 'EdNet course', 'addon' => 'Add-on'],
    // feature switches
    'features_title' => 'Feature switches', 'features_lead' => 'Turn features on for everyone, or only for organisations with early access. A feature also needs the switches it depends on.',
    'code' => 'Switch', 'depends' => 'Needs', 'early_access' => 'Early-access organisation IDs', 'early_hint' => 'One ID per line, or separated by commas.',
    'on' => 'On', 'off' => 'Off', 'on_everyone' => 'On for everyone', 'no_features' => 'No feature switches yet.', 'feature_saved' => 'Feature switch saved.', 'feature_missing' => 'That switch doesn’t exist.',
    // audit
    'audit_title' => 'Audit log', 'audit_lead' => 'Sign-ins, consent, payments, role changes and staff actions. Entries can’t be changed or deleted.',
    'action' => 'Action starts with', 'actor' => 'By (email)', 'target' => 'Target ID', 'days' => 'Last … days', 'export' => 'Export CSV', 'when' => 'When', 'by' => 'By',
    'details' => 'Details', 'no_audit' => 'No entries match.', 'system' => 'System',
    // preview
    'preview_title' => 'Preview a role', 'preview_lead' => 'See what each role’s dashboard contains and which pages are built. Read-only: nothing here signs you in as anyone.',
    'preview_role' => 'Role', 'show' => 'Show', 'built' => 'Built', 'shell' => 'Planned page', 'placeholder' => 'Placeholder', 'step' => 'Step {step}',
    'demo_note' => 'To try a role with data, sign in with its demo account on a local or staging server (docs/local-setup.md).',
    // finance
    'finance_title' => 'Finance overview', 'finance_lead' => 'Plans are prepaid for 3, 6 or 12 months, so monthly revenue is each active plan’s price spread over its months.',
    'stat_revenue' => 'Paid (30 days)', 'stat_mrr' => 'Monthly plan revenue', 'stat_active_plans' => 'Children on a paid plan', 'stat_failed' => 'Failed payments (30 days)',
    'stat_refunds_waiting' => 'Refunds waiting', 'stat_refunded' => 'Refunded (30 days)', 'stat_ending' => 'Plans ending in 14 days',
    'failed_title' => 'Recent failed payments', 'no_failed' => 'No failed payments.', 'buyer' => 'Buyer', 'invoice' => 'Invoice', 'total' => 'Total', 'date' => 'Date',
    'orders_title' => 'Orders', 'orders_lead' => 'Every checkout creates an invoice. Search by invoice number or buyer email.', 'search_orders' => 'Invoice number or email',
    'no_orders' => 'No orders match.', 'refunded' => 'Refunded', 'view' => 'View', 'back_orders' => 'Back to orders', 'lines' => 'Items', 'payment' => 'Payment',
    'method' => 'Method', 'reference' => 'Reference', 'no_payment' => 'No successful payment on this invoice.',
    'refund_request' => 'Request a refund', 'refund_lead' => 'Up to {max} can be refunded. A second person approves it before money moves. A full refund ends the access this order bought.',
    'amount' => 'Amount (₦)', 'reason' => 'Reason', 'request' => 'Request refund',
    'refunds_title' => 'Refunds', 'refunds_lead' => 'Approve or reject refunds someone else requested. Approval sends the refund to Paystack.',
    'waiting' => 'Waiting for approval', 'history' => 'History', 'no_waiting' => 'Nothing waiting.', 'no_history' => 'No refunds yet.',
    'requested_by' => 'Requested by', 'approved_by' => 'Decided by', 'approve' => 'Approve and refund', 'reject' => 'Reject', 'retry' => 'Retry refund',
    'refund_statuses' => ['requested' => 'Requested', 'approved' => 'Approved (sending)', 'rejected' => 'Rejected', 'processed' => 'Refunded'],
    'refund_nothing' => 'Nothing left to refund on this invoice.', 'refund_amount' => 'Enter an amount up to {max}.', 'refund_reason' => 'Give a reason (at least 5 characters).',
    'refund_missing' => 'That refund isn’t waiting any more.', 'refund_two_people' => 'Someone else must approve a refund you requested.',
    'refund_provider' => 'Paystack didn’t accept the refund. Nothing was booked — try again shortly.',
    'refund_requested_ok' => 'Refund requested. A second person must approve it.', 'refund_done' => 'Refund sent.', 'refund_rejected' => 'Refund rejected.',
];
