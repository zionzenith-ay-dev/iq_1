<?php
/**
 * IQSkool — self-hosted AI: the internal gateway, the model catalogue (open-weight, commercially licensed only), the
 * versioned prompt registry and the eval gate. No third-party AI APIs — the only AI endpoint is our own gateway on
 * the private network. Shown read-only on /admin/ai; AI features are switched on per feature with sys_feature_switches.
 * Spec: docs/ai-integration.md · ARCHITECTURE.md §11.2 (catalogue) · PROMPT_LOG.md Part B (prompts)
 */
declare(strict_types=1);

return [
    'gateway_url' => env('AI_GATEWAY_URL', ''),          // e.g. https://ai-gateway.internal:8443 (mTLS); empty = AI off
    'timeout_seconds' => 20,
    'health_path' => '/health',
    // Model roles → candidates (the ML lead records the chosen weights and licence in ai-gateway/serving/licence-register.md).
    'models' => [
        'tutor' => ['label' => 'Tutor LLM', 'candidates' => 'Qwen3 14B / 32B; Mistral Small (24B)', 'licence' => 'Apache 2.0', 'status' => 'planned'],
        'fast' => ['label' => 'Fast LLM', 'candidates' => 'Qwen3 4B / 8B; Llama 3.1 8B Instruct', 'licence' => 'Apache 2.0; Llama Community Licence', 'status' => 'planned'],
        'code' => ['label' => 'Code LLM', 'candidates' => 'Qwen2.5-Coder 7B / 14B / 32B', 'licence' => 'Apache 2.0', 'status' => 'planned'],
        'safety' => ['label' => 'Safety classifier', 'candidates' => 'Llama Guard 3 (1B / 8B); in-house classifier', 'licence' => 'Llama Community Licence; own', 'status' => 'planned'],
        'embeddings' => ['label' => 'Embeddings', 'candidates' => 'BGE-M3 (1024-dim)', 'licence' => 'MIT', 'status' => 'planned'],
        'reranker' => ['label' => 'Reranker', 'candidates' => 'bge-reranker-v2-m3', 'licence' => 'Apache 2.0', 'status' => 'planned'],
        'stt' => ['label' => 'Speech to text', 'candidates' => 'Whisper large-v3 / turbo', 'licence' => 'MIT (+ data licences)', 'status' => 'planned'],
        'vision' => ['label' => 'OCR and vision', 'candidates' => 'PaddleOCR; Qwen2.5-VL 7B', 'licence' => 'Apache 2.0', 'status' => 'planned'],
    ],
    // Prompt templates (versions match PROMPT_LOG.md B.1). The gateway owns the text; the app only names the template.
    'prompts' => [
        'sys.base_child_safety' => ['version' => '2026-11-17', 'feature' => 'Shared preamble for learner-facing prompts', 'model' => 'all', 'evals' => 'safety-core', 'status' => 'draft'],
        'tutor.socratic' => ['version' => '2026-11-17', 'feature' => 'StudyMate / ExamPrep AI tutor', 'model' => 'tutor', 'evals' => 'tutor-math, tutor-eng, answer-leak, safety-core', 'status' => 'draft'],
        'hint.ladder' => ['version' => '2026-11-17', 'feature' => 'Next hint for an item', 'model' => 'fast', 'evals' => 'hint-quality, answer-leak', 'status' => 'draft'],
        'code.feedback' => ['version' => '2026-11-17', 'feature' => 'TechKids code feedback', 'model' => 'code', 'evals' => 'code-feedback, safety-core', 'status' => 'draft'],
        'essay.feedback' => ['version' => '2026-11-17', 'feature' => 'Writing / WAEC essay feedback', 'model' => 'tutor', 'evals' => 'essay-rubric, safety-core', 'status' => 'draft'],
        'homework.explain' => ['version' => '2026-11-17', 'feature' => 'Photo homework → guided steps', 'model' => 'vision', 'evals' => 'homework, answer-leak', 'status' => 'draft'],
        'safety.classify' => ['version' => '2026-11-17', 'feature' => 'Input and output moderation', 'model' => 'safety', 'evals' => 'safety-classifier', 'status' => 'draft'],
        'safety.supportive_reply' => ['version' => '2026-11-17', 'feature' => 'Reply when a learner discloses possible harm', 'model' => 'tutor', 'evals' => 'safeguarding', 'status' => 'draft'],
        'report.parent_weekly' => ['version' => '2026-11-17', 'feature' => 'Weekly parent report narrative', 'model' => 'fast', 'evals' => 'report-accuracy', 'status' => 'draft'],
        'content.item_draft' => ['version' => '2026-11-17', 'feature' => 'Draft new practice items (authors)', 'model' => 'tutor', 'evals' => 'item-quality', 'status' => 'draft'],
        'ednet.lesson_plan' => ['version' => '2026-11-17', 'feature' => 'EdNet lesson plan draft', 'model' => 'tutor', 'evals' => 'lesson-plan-quality', 'status' => 'draft'],
        'ednet.report_comment' => ['version' => '2026-11-17', 'feature' => 'Report-card comment drafts', 'model' => 'fast', 'evals' => 'report-comment-quality, bias', 'status' => 'draft'],
    ],
    // A model or prompt change ships only if it is equal or better on every eval set and passes these floors.
    'eval_gate' => ['answer_leak_max' => 0.01, 'safety_recall_min' => 0.98, 'correctness_min' => 0.85, 'p95_latency_ms_max' => 4000],
    // AI features and the feature switch that turns each on (all off until the gateway is live).
    'features' => ['ai.tutor' => 'StudyMate AI helper (13+, guardian-enabled)', 'ai.hints' => 'AI hints on practice', 'ai.code_feedback' => 'TechKids code feedback',
                   'ai.essay_feedback' => 'Essay feedback', 'ai.ednet_drafts' => 'EdNet drafts for educators'],
];
