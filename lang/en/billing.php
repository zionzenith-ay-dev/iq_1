<?php
/** IQSkool — English: checkout, plans, receipts. Spec: docs/billing.md */
declare(strict_types=1);

return [
    'terms' => [3 => '3 months', 6 => '6 months (−10%)', 12 => '12 months (−20%)'],
    'term_short' => [3 => '3 months', 6 => '6 months', 12 => '12 months'],
    'plan_line' => '{plan} plan, {months} months', 'course_line' => 'Course: {course} ({months} months access)', 'resource_line' => '{item} ({months} months access)',
    'tutoring_line' => 'Live tutoring with {tutor}: {exam}, {months} months', 'covers' => 'Covers {name}',
    'bad_term' => 'Choose 3, 6 or 12 months.', 'not_for_sale' => 'This item can’t be bought right now.', 'choose_learner' => 'Choose which child this plan is for.',
    'bulk_children' => 'Choose between {min} and {max} children for this plan.', 'not_your_child' => 'You can only pay for your own children (or yourself if you are 18).',
    'ask_parent' => 'Ask your parent or guardian to buy this for you.', 'payments_off' => 'Payments are not switched on for this server yet.',
    'provider_down' => 'We couldn’t reach the payment provider. Nothing was charged — please try again in a minute.',
    'checkout' => 'Checkout', 'checkout_lead' => 'Review your order. Payment is handled securely by Paystack (card, bank transfer or USSD).',
    'term' => 'How long?', 'learner' => 'For which child?', 'learners' => 'Which children?', 'order' => 'Your order', 'total' => 'Total', 'per_month' => '{amount} per month',
    'pay' => 'Pay {amount} with Paystack', 'update' => 'Update total', 'no_renew' => 'One-off payment for the period you choose. It does not renew automatically.',
    'secure' => 'Secured by Paystack. IQSkool never sees or stores your card details.',
    'return_paid' => 'Payment received — thank you!', 'return_pending' => 'We’re waiting for Paystack to confirm your payment. This page updates when you refresh.',
    'return_failed' => 'The payment didn’t go through. You haven’t been charged. You can try again.', 'return_unknown' => 'We couldn’t find that payment.',
    'return_mismatch' => 'The amount paid didn’t match the invoice. Our team has been alerted and will contact you.',
    'go_dashboard' => 'Go to dashboard', 'try_again' => 'Try again', 'view_receipt' => 'View receipt',
    'billing_title' => 'Billing', 'invoices' => 'Receipts and invoices', 'no_invoices' => 'No payments yet.', 'active_access' => 'Active access',
    'none_active' => 'Nothing active yet.', 'number' => 'Number', 'date' => 'Date', 'status' => 'Status', 'statuses' => ['open' => 'Awaiting payment', 'paid' => 'Paid', 'void' => 'Cancelled', 'draft' => 'Draft', 'uncollectible' => 'Unpaid'],
    'until' => 'until {date}', 'item' => 'Item', 'amount' => 'Amount', 'receipt' => 'Receipt {number}', 'print' => 'Print or save as PDF', 'back' => 'Back to billing',
    'feature_names' => ['plan' => 'Plan', 'course' => 'Course', 'resource' => 'Resource Hub item'],
    'family_title' => 'Plans for your children', 'family_lead' => 'Each child needs a plan for full StudyMate, ExamPrep, MindGames and Olympiad access. Buy for 3, 6 or 12 months — no automatic renewal.',
    'current_plan' => 'Current plan', 'free_plan' => 'Free', 'buy_for' => 'Choose a plan', 'renew' => 'Extend', 'family_bundles' => 'Family bundles',
    'family_bundle_lead' => 'Family (2 children) and Family Plus (3–5 children) cover several children at once with Pro-level access.',
    'buy_bundle' => 'Buy {plan}', 'from' => 'from {amount}',
    // plan gate on learner pages
    'gate_title' => 'This needs the {tier} plan', 'gate_lead' => 'Your plan: {plan}. {page} is part of {tier} and above.',
    'gate_child' => 'Ask your parent or guardian to upgrade your plan.', 'gate_adult' => 'See plans', 'gate_parent' => 'Your parent can upgrade from their Billing page.',
    'plan_chip' => '{plan} plan', 'plan_chip_until' => '{plan} · until {date}',
    'mock_title' => 'Paystack test checkout (local only)', 'mock_lead' => 'No real money moves. Choose what the payment provider should report.',
    'mock_pay' => 'Simulate successful payment', 'mock_fail' => 'Simulate failed payment', 'mock_invoice' => 'Invoice {number} · {amount}',
    'buy' => 'Buy', 'book' => 'Book this course', 'book_lead' => 'Choose how long you want access. Lessons, quizzes and the certificate are included.',
    'access_until' => 'Your access runs until {date}.', 'access_expired' => 'Your access to this course has ended. Book again to continue where you left off.',
    'buy_resource' => 'Buy for 3, 6 or 12 months', 'resource_for' => 'For', 'myself' => 'Myself',
];
