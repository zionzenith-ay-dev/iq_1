<?php
/**
 * IQSkool — TechKids skill tracks (the client's list of 24, in the client's order) with their photos and the courses
 * that teach each one. A track with no courses yet shows as "coming soon". Titles: lang/en/marketing.php
 * (techkids.tracks.items.<key>). A course takes the photo of the first track that lists it.
 *
 * Photos are Unsplash photos (Unsplash License). Run `php scripts/fetch-course-images.php` on a machine with internet
 * access to copy them into public/assets/img/courses/<key>.jpg; the site then serves its own copies (no request to
 * Unsplash from visitors' browsers). Until then the pages load them from images.unsplash.com.
 */
declare(strict_types=1);

$u = static fn (string $id): string => "https://images.unsplash.com/photo-$id?w=600&h=400&fit=crop";

return [
    'ic3' => ['image' => $u('1522202176988-66273c2fd55f'), 'courses' => ['computer-literacy']],
    'microsoft' => ['image' => $u('1649433391420-542fcd3835ea'), 'courses' => ['computer-literacy']],
    'scratch' => ['image' => $u('1603354350317-6f7aaa5911c5'), 'courses' => ['scratch']],
    'python' => ['image' => $u('1542831371-29b0f74f9713'), 'courses' => ['python', 'game-development']],
    'mobile-apps' => ['image' => $u('1551650975-87deedd944c3'), 'courses' => ['mobile-app-development']],
    'web-design' => ['image' => $u('1547658719-da2b51169166'), 'courses' => ['web-design']],
    'ui-ux' => ['image' => $u('1545235617-9465d2a55698'), 'courses' => ['app-design']],
    'full-stack' => ['image' => $u('1461749280684-dccba630e2f6'), 'courses' => []],
    'cloud' => ['image' => $u('1558494949-ef010cbdcc31'), 'courses' => ['cloud-computing']],
    'web3' => ['image' => $u('1639762681485-074b7f938ba0'), 'courses' => ['web3']],
    'software-engineering' => ['image' => $u('1555949963-aa79dcee981c'), 'courses' => ['java']],
    'graphics' => ['image' => $u('1561070791-2526d30994b5'), 'courses' => ['graphics-design']],
    'media' => ['image' => $u('1516035069371-29a1b244cc32'), 'courses' => ['media-production']],
    'cad' => ['image' => $u('1503387762-592deb58ef4e'), 'courses' => []],
    'no-code' => ['image' => $u('1558618666-fcd25c85cd64'), 'courses' => []],
    'digital-marketing' => ['image' => $u('1460925895917-afdab827c52f'), 'courses' => ['digital-marketing', 'business-development', 'project-management']],
    'data' => ['image' => $u('1551288049-bebda4e38f71'), 'courses' => ['data-analysis', 'business-intelligence']],
    'ai-data-science' => ['image' => $u('1620712943543-bcc4688e7485'), 'courses' => ['data-science', 'ai-engineering']],
    'sysadmin' => ['image' => $u('1544197150-b99a580bb7a8'), 'courses' => ['sysadmin']],
    'hardware' => ['image' => $u('1518770660439-4636190af475'), 'courses' => []],
    'robotics' => ['image' => $u('1485827404703-89b55fcc595e'), 'courses' => ['iot-and-robotics']],
    'networking' => ['image' => $u('1560253023-3ec5d502959f'), 'courses' => ['networking']],
    'cybersecurity' => ['image' => $u('1550751827-4bd374c3f58b'), 'courses' => ['cybersecurity']],
    'informatics' => ['image' => $u('1576091160399-112ba8d25d1d'), 'courses' => []],
];
