<?php
/**
 * IQSkool — renders a real page for feature tests: runs public/<page>.php in a separate PHP process (CLI mode: no
 * session, signed out) with the request URI and query set, and returns the HTML, the HTTP status the page set and
 * anything written to STDERR. A separate process keeps each page's output, exit() and globals away from PHPUnit.
 * Step 0.6 · docs/qa-guide.md
 */
declare(strict_types=1);

namespace IQSkool\Tests\Support;

final class PageClient
{
    /** File that serves a URL path: /a/b → public/a/b.php or public/a/b/index.php; / → public/index.php. */
    public static function file(string $path): string
    {
        $root = dirname(__DIR__, 2) . '/public';
        $path = '/' . trim($path, '/');
        if ($path === '/') {
            return "$root/index.php";
        }
        return is_file("$root$path.php") ? "$root$path.php" : "$root$path/index.php";
    }

    /**
     * @param array<string, string> $query
     * @param array<string, string> $env  extra environment variables, e.g. ['APP_ENV' => 'local']
     * @return array{status: int, html: string, location: ?string, stderr: string, exit: int}
     */
    public static function get(string $url, array $query = [], ?string $file = null, array $env = []): array
    {
        $path = (string) parse_url($url, PHP_URL_PATH);
        $file ??= self::file($path);
        $uri = $path . ($query === [] ? '' : '?' . http_build_query($query));
        $code = '$_SERVER["REQUEST_METHOD"]="GET";$_SERVER["REQUEST_URI"]=' . var_export($uri, true) . ';'
              . '$_SERVER["HTTP_HOST"]="localhost";$_SERVER["HTTPS"]="";$_GET=' . var_export($query, true) . ';'
              . 'register_shutdown_function(static function(){fwrite(STDERR,"\nIQS_STATUS:".(int)(http_response_code()?:200));});'
              . 'chdir(' . var_export(dirname($file), true) . ');require ' . var_export($file, true) . ';';
        $proc = proc_open([PHP_BINARY, '-d', 'display_errors=stderr', '-r', $code], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, null, array_merge(getenv(), ['IQS_PAGE_CLIENT' => '1'], $env));
        if (!is_resource($proc)) {
            throw new \RuntimeException('Could not start PHP');
        }
        $html = (string) stream_get_contents($pipes[1]);
        $err = (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($proc);
        $status = preg_match('/IQS_STATUS:(\d+)/', $err, $m) ? (int) $m[1] : 0;
        $location = preg_match('/IQS_LOCATION:(\S+)/', $err, $m) ? $m[1] : null;
        $err = (string) preg_replace('/IQS_(STATUS|LOCATION):\S+/', '', $err);
        // structured app_log() lines (JSON) are expected output, not errors
        $err = implode("\n", array_filter(array_map('trim', explode("\n", $err)), fn ($l) => $l !== '' && !str_starts_with($l, '{"ts"')));
        return ['status' => $status, 'html' => $html, 'location' => $location, 'stderr' => $err, 'exit' => $exit];
    }
}
