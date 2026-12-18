# Fine-tuning

> Owner: ML engineer · Status: Current · Pipeline: [../../docs/OPERATIONS.md P6](../../docs/OPERATIONS.md)

LoRA / QLoRA adapters for: Socratic tutoring per age band; Nigerian, Ghanaian and Kenyan curriculum vocabulary; Nigerian English and Pidgin understanding; WAEC/JAMB-style marking rubrics. Preference tuning (DPO) from teacher-rated responses.

**Data policy:** author-created, licensed and synthetic data reviewed by teachers. **No learner conversations** unless separate guardian consent exists and the data is de-identified and reviewed (default: not used). Training runs in an isolated GPU pool with no production data access. Every adapter passes the eval gate before shadow and canary rollout.
