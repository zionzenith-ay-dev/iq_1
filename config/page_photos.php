<?php
/**
 * IQSkool — photos on the product, EdNet and Q-fit Academy pages. Unsplash photos (Unsplash License).
 * `php scripts/fetch-course-images.php` copies them into public/assets/img/pages/<key>.jpg so visitors' browsers never
 * contact Unsplash; until then the page loads them from images.unsplash.com. If a photo cannot load, the page shows
 * the matching illustration (public/assets/img/pages/<key>.svg). Shown by page_photo() in includes/view_functions.php.
 * qfit-hero, qfit-taekwondo, studymate and studymate-inside are IQSkool's own images (committed under public/assets/img/pages/),
 * so they are not listed.
 */
declare(strict_types=1);

$u = static fn (string $id): string => "https://images.unsplash.com/photo-$id?w=900&h=650&fit=crop";

return [
    'mindgames' => $u('1604948501466-4e9c339b9c24'),      // a chess king toppling on the board
    'resources' => $u('1497633762265-9d179a990aa6'),      // a colourful stack of books
    'ednet' => $u('1501504905252-473c47e087f8'),          // a laptop, notebook and coffee on a desk
    'parents' => $u('1588072432904-843af37f03ed'),        // children sharing a book at a classroom table
    'schools' => $u('1588075592446-265fd1e6e76f'),        // a class sitting on the carpet with their teacher
    'teachers' => $u('1509062522246-3755977927d7'),       // a teacher at the front of a busy classroom
    'qfit-chess' => $u('1529699211952-734e80c4d42b'),     // wooden chess pieces set up on a board
    'qfit-trophy' => $u('1514820720301-4c4790309f46'),    // a row of silver trophies
    'olympiad' => $u('1606326608606-aa0b62935f2b'),      // a pencil filling in a contest answer sheet
    'qfit-active' => $u('1606092195730-5d7b9af1efc5'),    // children playing with a rainbow parachute outdoors
];
