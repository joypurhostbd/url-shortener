<?php
/**
 * Plugin Name: JoypurHost URL Shortener Companion
 * Plugin URI:  https://joypurhost.com
 * Description: Automatically shorten WordPress post permalinks using your JoypurHost URL Shortener REST API v1 token and display via [jph_shortlink].
 * Version:     1.0.0
 * Author:      JoypurHost
 * License:     Proprietary
 * Requires PHP: 8.1
 */
if (! defined('ABSPATH')) {
    exit;
}

final class JoypurHostShortenerPlugin
{
    private const OPTION_API_URL = 'jph_shortener_api_url';

    private const OPTION_API_TOKEN = 'jph_shortener_api_token';

    private const OPTION_AUTO_SHORTEN = 'jph_shortener_auto_shorten';

    private const META_SHORT_URL = '_jph_short_url';

    public static function boot(): void
    {
        add_action('admin_menu', [self::class, 'registerSettingsPage']);
        add_action('admin_init', [self::class, 'registerSettings']);
        add_action('save_post', [self::class, 'maybeShortenOnPublish'], 10, 2);
        add_shortcode('jph_shortlink', [self::class, 'renderShortcode']);
    }

    public static function registerSettingsPage(): void
    {
        add_options_page(
            'JoypurHost Shortener',
            'JoypurHost Shortener',
            'manage_options',
            'joypurhost-shortener',
            [self::class, 'renderSettingsPage']
        );
    }

    public static function registerSettings(): void
    {
        register_setting('jph_shortener_group', self::OPTION_API_URL, ['sanitize_callback' => 'esc_url_raw']);
        register_setting('jph_shortener_group', self::OPTION_API_TOKEN, ['sanitize_callback' => 'sanitize_text_field']);
        register_setting('jph_shortener_group', self::OPTION_AUTO_SHORTEN, ['sanitize_callback' => 'absint']);
    }

    public static function renderSettingsPage(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }
        ?>
        <div class="wrap">
            <h1>JoypurHost URL Shortener Settings</h1>
            <form method="post" action="options.php">
                <?php settings_fields('jph_shortener_group'); ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="jph_api_url">Shortener Base URL</label></th>
                        <td>
                            <input type="url" id="jph_api_url" name="<?php echo esc_attr(self::OPTION_API_URL); ?>"
                                   value="<?php echo esc_attr((string) get_option(self::OPTION_API_URL, '')); ?>"
                                   class="regular-text" placeholder="https://sho.joypurhost.com" required />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="jph_api_token">Sanctum API Token</label></th>
                        <td>
                            <input type="password" id="jph_api_token" name="<?php echo esc_attr(self::OPTION_API_TOKEN); ?>"
                                   value="<?php echo esc_attr((string) get_option(self::OPTION_API_TOKEN, '')); ?>"
                                   class="regular-text" autocomplete="off" required />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Auto-Shorten Published Posts</th>
                        <td>
                            <label>
                                <input type="checkbox" name="<?php echo esc_attr(self::OPTION_AUTO_SHORTEN); ?>" value="1"
                                    <?php checked(1, (int) get_option(self::OPTION_AUTO_SHORTEN, 1)); ?> />
                                Automatically create a short URL when a post is published
                            </label>
                        </td>
                    </tr>
                </table>
                <?php submit_button('Save Shortener Settings'); ?>
            </form>
        </div>
        <?php
    }

    public static function maybeShortenOnPublish(int $postId, WP_Post $post): void
    {
        if (wp_is_post_revision($postId) || $post->post_status !== 'publish') {
            return;
        }

        if ((int) get_option(self::OPTION_AUTO_SHORTEN, 1) !== 1) {
            return;
        }

        if (get_post_meta($postId, self::META_SHORT_URL, true)) {
            return;
        }

        $baseUrl = rtrim((string) get_option(self::OPTION_API_URL, ''), '/');
        $token = trim((string) get_option(self::OPTION_API_TOKEN, ''));

        if ($baseUrl === '' || $token === '') {
            return;
        }

        $permalink = get_permalink($postId);
        if (! is_string($permalink) || $permalink === '') {
            return;
        }

        $response = wp_remote_post($baseUrl.'/api/v1/links', [
            'timeout' => 10,
            'headers' => [
                'Authorization' => 'Bearer '.$token,
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
            ],
            'body' => wp_json_encode([
                'url' => $permalink,
                'title' => get_the_title($postId),
            ]),
        ]);

        if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 201) {
            return;
        }

        $decoded = json_decode((string) wp_remote_retrieve_body($response), true);
        if (is_array($decoded) && ! empty($decoded['data']['short_url'])) {
            update_post_meta($postId, self::META_SHORT_URL, esc_url_raw((string) $decoded['data']['short_url']));
        }
    }

    public static function renderShortcode(): string
    {
        $postId = get_the_ID();
        if (! $postId) {
            return '';
        }

        $shortUrl = (string) get_post_meta($postId, self::META_SHORT_URL, true);
        if ($shortUrl === '') {
            return '';
        }

        return '<a href="'.esc_url($shortUrl).'" rel="nofollow noopener">'.esc_html($shortUrl).'</a>';
    }
}

JoypurHostShortenerPlugin::boot();
