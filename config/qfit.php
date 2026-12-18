<?php
/**
 * IQSkool — Q-fit Academy settings: the two club locations, the media links (Facebook and YouTube) and the local
 * sample photo library shown on /q-fit-academy (media card) and /q-fit-academy/media.
 *
 * Locations: only the two physical sites the club registers for. Street addresses are not published yet — the club team
 * sends the venue details when it confirms a registration.
 * Facebook: QFIT_FACEBOOK_URL is the Q-fit page (falls back to SOCIAL_FACEBOOK); add album links to 'facebook_albums'.
 * YouTube: QFIT_YOUTUBE_URL is the channel; QFIT_YOUTUBE_VIDEOS is a comma-separated list of video IDs (11 characters).
 * Videos open on YouTube (no embedded player, so the page's content security policy stays strict and no Google
 * cookies are set until the visitor chooses to watch); the thumbnail comes from i.ytimg.com.
 * Photos: SAMPLE images until real club photos are added — public/assets/img/qfit/media-NN.jpg. 01 and 02 are crops of
 * IQSkool's own Q-fit artwork; 03–07 are Unsplash photos (Unsplash License) saved locally; 08 and 09 are the page photos.
 */
declare(strict_types=1);

$videos = array_values(array_filter(array_map('trim', explode(',', (string) env('QFIT_YOUTUBE_VIDEOS', ''))),
    static fn (string $id): bool => (bool) preg_match('/^[A-Za-z0-9_-]{11}$/', $id)));

return [
    'locations' => [
        'akobo' => ['name' => 'Akobo', 'area' => 'Akobo, Ibadan'],
        'ui' => ['name' => 'University of Ibadan (UI)', 'area' => 'UI campus, Ibadan'],
    ],
    'min_age' => 5,
    'max_age' => 17,
    'facebook_url' => (string) env('QFIT_FACEBOOK_URL', '') ?: (string) env('SOCIAL_FACEBOOK', 'https://www.facebook.com/'),
    'facebook_albums' => [],   // [['title' => 'Club day, March 2027', 'url' => 'https://www.facebook.com/media/set/?set=…'], …]
    'youtube_url' => (string) env('QFIT_YOUTUBE_URL', '') ?: 'https://www.youtube.com/',
    'youtube_videos' => $videos,
    'photos' => [
        ['file' => 'media-01.jpg', 'tag' => 'chess', 'alt' => 'A wooden chess game in progress on a polished board'],
        ['file' => 'media-02.jpg', 'tag' => 'taekwondo', 'alt' => 'Two young taekwondo students in helmets and chest guards sparring on a blue and red mat'],
        ['file' => 'media-03.jpg', 'tag' => 'taekwondo', 'alt' => 'A child in a white uniform practising a martial arts stance on a beach at sunset'],
        ['file' => 'media-04.jpg', 'tag' => 'taekwondo', 'alt' => 'A martial arts class resting on mats in a bright training hall'],
        ['file' => 'media-05.jpg', 'tag' => 'chess', 'alt' => 'Black and white chess pieces in the middle of a game, one king knocked over'],
        ['file' => 'media-06.jpg', 'tag' => 'chess', 'alt' => 'A black knight and a white knight facing each other on a chess board'],
        ['file' => 'media-07.jpg', 'tag' => 'chess', 'alt' => 'Chess pieces lined up on a board, a white king in focus'],
        ['file' => 'media-08.jpg', 'tag' => 'awards', 'alt' => 'A row of silver trophies on a shelf'],
        ['file' => 'media-09.jpg', 'tag' => 'club', 'alt' => 'Children playing an outdoor game with a rainbow parachute'],
    ],
];
