<?php
/**
 * IQSkool — English: age band names and what each band means for the learner (copy only; the age ranges live in
 * config/bands.php and the look in public/assets/css/bands.css). Spec: docs/ARCHITECTURE.md §6.3 · SG-05
 */
declare(strict_types=1);

return [
    'names' => ['little' => 'Little Explorers', 'junior' => 'Junior Builders', 'teen' => 'Teen Innovators', 'senior' => 'Senior Achievers'],
    'ages' => '{min}–{max} years',
    'about' => [
        'little' => 'Big buttons, pictures and read-aloud. Short activities, lots of praise, no chat and no leaderboards.',
        'junior' => 'Clear steps and friendly feedback. Games with children of the same band only; no free chat.',
        'teen' => 'More independence: projects, timed practice and, with a parent’s approval, the AI study buddy.',
        'senior' => 'Exam focus: mock exams, CBT practice and Olympiad preparation, with study plans they manage.',
    ],
];
