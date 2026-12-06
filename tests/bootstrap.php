<?php
declare(strict_types=1);

namespace {
    if (! defined('MINUTE_IN_SECONDS')) {
        define('MINUTE_IN_SECONDS', 60);
    }

    class WP_Error
    {
        public function __construct(private string $message)
        {
        }

        public function get_error_message(): string
        {
            return $this->message;
        }
    }

    class WP_REST_Request
    {
        public function __construct(private array $params = [])
        {
        }

        public function get_param(string $key): mixed
        {
            return $this->params[$key] ?? null;
        }
    }

    function get_option(string $key, mixed $default = false): mixed
    {
        return $GLOBALS['wmc_test_options'][$key] ?? $default;
    }

    function sanitize_text_field(string $value): string
    {
        return trim(strip_tags($value));
    }

    function esc_url_raw(string $url): string
    {
        return trim($url);
    }

    function esc_attr( string $value ): string {
        return htmlspecialchars( $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8' );
    }

    function esc_html__( string $text, string $domain = 'default' ): string {
        return $text;
    }

    function get_transient(string $key): mixed
    {
        return $GLOBALS['wmc_test_transients'][$key] ?? false;
    }

    function set_transient(string $key, mixed $value, int $expiration): bool
    {
        $GLOBALS['wmc_test_transients'][$key] = $value;
        return true;
    }

    function add_query_arg(array $args, string $url): string
    {
        return $url . '?' . http_build_query($args);
    }

    function wp_remote_get(string $url, array $args = []): mixed
    {
        $GLOBALS['wmc_test_requests'][] = [$url, $args];
        $callback = $GLOBALS['wmc_test_remote_callback'] ?? null;

        if (! is_callable($callback)) {
            throw new RuntimeException('No HTTP response has been configured.');
        }

        return $callback($url, $args);
    }

    function is_wp_error(mixed $value): bool
    {
        return $value instanceof WP_Error;
    }

    function wp_remote_retrieve_response_code(array $response): int
    {
        return (int) ($response['response']['code'] ?? 0);
    }

    function wp_remote_retrieve_body(array $response): string
    {
        return (string) ($response['body'] ?? '');
    }

    function wp_strip_all_tags(string $value): string
    {
        return strip_tags($value);
    }

    function wp_http_validate_url( string $url ): bool {
        $parts = parse_url( $url );

        return is_array( $parts )
            && isset( $parts['scheme'], $parts['host'] )
            && in_array( $parts['scheme'], array( 'http', 'https' ), true );
    }

    function wp_parse_url( string $url, int $component = -1 ): mixed {
        return parse_url( $url, $component );
    }

    function current_user_can(string $capability, mixed ...$args): bool
    {
        $callback = $GLOBALS['wmc_test_capability_callback'] ?? null;
        return is_callable($callback) ? (bool) $callback($capability, ...$args) : false;
    }

    require_once dirname(__DIR__) . '/vendor/autoload.php';
}
