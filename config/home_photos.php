<?php
/**
 * IQSkool — photos on the home page (hero, StudyMate and TechKids spotlights). Unsplash photos (Unsplash License).
 * `php scripts/fetch-course-images.php` copies them into public/assets/img/home/<key>.jpg so visitors' browsers never
 * contact Unsplash; until then the page loads them from images.unsplash.com. If a photo cannot load, the page shows
 * the matching illustration (public/assets/img/home/<key>.svg).
 */
declare(strict_types=1);

$u = static fn (string $id, int $w, int $h): string => "https://images.unsplash.com/photo-$id?w=$w&h=$h&fit=crop";

return [
    'hero' => $u('1584697964358-3e14ca57658b', 900, 650),       // a girl cheering at her laptop
    'studymate' => $u('1546410531-bb4caa6b424d', 900, 650),     // "Love to learn" pencil sign (from the client's design)
    'techkids' => $u('1535223289827-42f1e9919769', 900, 650),   // a young learner trying a VR headset
];
