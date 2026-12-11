<?php

declare(strict_types=1);

namespace NoorInfotech\AdminUtilities;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WordPress wiring layer.
 *
 * This class is intentionally thin: it reads the saved settings,
 * registers the settings page with the Settings API, and connects
 * each enabled feature to its WordPress hook. All decisions about
 * what a setting means live in Settings and Decisions, which make
 * no WordPress calls and are unit tested without WordPress.
 *
 * No tracking, no external calls, no upsell banners. The plugin
 * only ever talks to the site it is installed on.
 */
final class Plugin
{
    private const SETTINGS_GROUP = 'niss_admin_utilities';
    private const SETTINGS_PAGE = 'niss-admin-utilities';
    private const DUPLICATE_ACTION = 'niss_duplicate_post';

    /** @var array<string, mixed> Sanitized settings. */
    private array $settings;

    public function __construct()
    {
        $this->settings = Settings::withDefaults(get_option(Settings::OPTION_NAME, []));
    }

    public function register(): void
    {
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_menu', [$this, 'addSettingsPage']);

        if (Decisions::isEnabled('disable_comments', $this->settings)) {
            $this->disableComments();
        }

        if (Decisions::isEnabled('hide_admin_bar_non_admins', $this->settings)) {
            add_filter('show_admin_bar', [$this, 'filterShowAdminBar']);
        }

        if (Decisions::isEnabled('duplicate_post', $this->settings)) {
            add_filter('post_row_actions', [$this, 'addDuplicateRowAction'], 10, 2);
            add_filter('page_row_actions', [$this, 'addDuplicateRowAction'], 10, 2);
            add_action('admin_post_' . self::DUPLICATE_ACTION, [$this, 'handleDuplicatePost']);
        }

        add_filter('login_redirect', [$this, 'filterLoginRedirect'], 10, 3);

        if (Decisions::isEnabled('disable_xmlrpc', $this->settings)) {
            add_filter('xmlrpc_enabled', '__return_false');
        }

        if (Decisions::revisionLimit($this->settings) !== null) {
            add_filter('wp_revisions_to_keep', [$this, 'filterRevisionsToKeep']);
        }

        if (Decisions::isEnabled('custom_admin_footer', $this->settings)) {
            add_filter('admin_footer_text', [$this, 'filterAdminFooterText']);
        }

        $heartbeat = Decisions::heartbeat($this->settings);
        if (!$heartbeat['enabled']) {
            add_action('init', [$this, 'disableHeartbeat'], 1);
        } elseif ($heartbeat['interval'] !== null) {
            add_filter('heartbeat_settings', [$this, 'filterHeartbeatSettings']);
        }
    }

    // -----------------------------------------------------------------
    // Settings API
    // -----------------------------------------------------------------

    public function registerSettings(): void
    {
        register_setting(self::SETTINGS_GROUP, Settings::OPTION_NAME, [
            'type' => 'array',
            'sanitize_callback' => [Settings::class, 'sanitize'],
            'default' => Settings::defaults(),
        ]);
    }

    public function addSettingsPage(): void
    {
        add_options_page(
            __('NISS Admin Utilities', 'niss-admin-utilities'),
            __('Admin Utilities', 'niss-admin-utilities'),
            'manage_options',
            self::SETTINGS_PAGE,
            [$this, 'renderSettingsPage']
        );
    }

    public function renderSettingsPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $s = $this->settings;
        $option = Settings::OPTION_NAME;
        ?>
        <div class="wrap">
            <h1><?php echo esc_html__('NISS Admin Utilities', 'niss-admin-utilities'); ?></h1>
            <p>
                <?php echo esc_html__('Small admin tweaks, each off until you switch it on. No tracking, no external calls, no upsells.', 'niss-admin-utilities'); ?>
            </p>
            <form method="post" action="options.php">
                <?php settings_fields(self::SETTINGS_GROUP); ?>
                <table class="form-table" role="presentation">
                    <?php
                    $this->checkboxRow(
                        'disable_comments',
                        __('Disable comments', 'niss-admin-utilities'),
                        __('Close comments and pingbacks site-wide and hide the Comments menu. Existing comments are not deleted.', 'niss-admin-utilities')
                    );
                    $this->checkboxRow(
                        'hide_admin_bar_non_admins',
                        __('Hide admin bar for non-admins', 'niss-admin-utilities'),
                        __('Users without the manage_options capability will not see the admin bar on the front end.', 'niss-admin-utilities')
                    );
                    $this->checkboxRow(
                        'duplicate_post',
                        __('Duplicate post/page', 'niss-admin-utilities'),
                        __('Add a "Duplicate" action to the posts and pages list. The copy is saved as a draft.', 'niss-admin-utilities')
                    );
                    $this->checkboxRow(
                        'disable_xmlrpc',
                        __('Disable XML-RPC', 'niss-admin-utilities'),
                        __('Turn off the XML-RPC endpoint, a common brute-force target. Note: some mobile apps and Jetpack features need XML-RPC.', 'niss-admin-utilities')
                    );
                    ?>
                    <tr>
                        <th scope="row"><?php echo esc_html__('Limit post revisions', 'niss-admin-utilities'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox"
                                       name="<?php echo esc_attr($option); ?>[limit_revisions]"
                                       value="1" <?php checked($s['limit_revisions']); ?> />
                                <?php echo esc_html__('Keep at most', 'niss-admin-utilities'); ?>
                            </label>
                            <input type="number" min="0" max="100" step="1" class="small-text"
                                   name="<?php echo esc_attr($option); ?>[revision_limit]"
                                   value="<?php echo esc_attr((string) $s['revision_limit']); ?>" />
                            <?php echo esc_html__('revisions per post (0 keeps none). A WP_POST_REVISIONS constant in wp-config.php overrides this.', 'niss-admin-utilities'); ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__('Custom admin footer', 'niss-admin-utilities'); ?></th>
                        <td>
                            <label>
                                <input type="checkbox"
                                       name="<?php echo esc_attr($option); ?>[custom_admin_footer]"
                                       value="1" <?php checked($s['custom_admin_footer']); ?> />
                                <?php echo esc_html__('Replace the admin footer text with:', 'niss-admin-utilities'); ?>
                            </label>
                            <input type="text" class="regular-text" maxlength="200"
                                   name="<?php echo esc_attr($option); ?>[admin_footer_text]"
                                   value="<?php echo esc_attr((string) $s['admin_footer_text']); ?>"
                                   placeholder="<?php echo esc_attr__('e.g. Built by Your Agency', 'niss-admin-utilities'); ?>" />
                            <p class="description"><?php echo esc_html__('Plain text only. Leave empty to keep the WordPress default.', 'niss-admin-utilities'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__('Heartbeat', 'niss-admin-utilities'); ?></th>
                        <td>
                            <select name="<?php echo esc_attr($option); ?>[heartbeat_mode]">
                                <option value="default" <?php selected($s['heartbeat_mode'], 'default'); ?>>
                                    <?php echo esc_html__('WordPress default', 'niss-admin-utilities'); ?>
                                </option>
                                <option value="slow" <?php selected($s['heartbeat_mode'], 'slow'); ?>>
                                    <?php echo esc_html__('Slow it down', 'niss-admin-utilities'); ?>
                                </option>
                                <option value="disable" <?php selected($s['heartbeat_mode'], 'disable'); ?>>
                                    <?php echo esc_html__('Disable it', 'niss-admin-utilities'); ?>
                                </option>
                            </select>
                            <label>
                                <?php echo esc_html__('Interval when slowed (seconds):', 'niss-admin-utilities'); ?>
                                <input type="number" min="15" max="300" step="1" class="small-text"
                                       name="<?php echo esc_attr($option); ?>[heartbeat_interval]"
                                       value="<?php echo esc_attr((string) $s['heartbeat_interval']); ?>" />
                            </label>
                            <p class="description"><?php echo esc_html__('Disabling Heartbeat also disables autosave and post locking notices in the editor.', 'niss-admin-utilities'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><?php echo esc_html__('Login redirects by role', 'niss-admin-utilities'); ?></th>
                        <td>
                            <?php foreach (Settings::REDIRECT_ROLES as $role) : ?>
                                <p>
                                    <label>
                                        <?php echo esc_html(ucfirst($role)); ?>
                                        <input type="text" class="regular-text"
                                               name="<?php echo esc_attr($option); ?>[login_redirects][<?php echo esc_attr($role); ?>]"
                                               value="<?php echo esc_attr((string) ($s['login_redirects'][$role] ?? '')); ?>"
                                               placeholder="/my-account/" />
                                    </label>
                                </p>
                            <?php endforeach; ?>
                            <p class="description">
                                <?php echo esc_html__('Where each role lands after login. Use a path on this site (starting with /) or a full http/https URL. Leave empty for the WordPress default. Users with several roles follow the most privileged role that has a redirect.', 'niss-admin-utilities'); ?>
                            </p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }

    private function checkboxRow(string $key, string $label, string $description): void
    {
        $option = Settings::OPTION_NAME;
        ?>
        <tr>
            <th scope="row"><?php echo esc_html($label); ?></th>
            <td>
                <label>
                    <input type="checkbox"
                           name="<?php echo esc_attr($option); ?>[<?php echo esc_attr($key); ?>]"
                           value="1" <?php checked($this->settings[$key] ?? false); ?> />
                    <?php echo esc_html($description); ?>
                </label>
            </td>
        </tr>
        <?php
    }

    // -----------------------------------------------------------------
    // Features
    // -----------------------------------------------------------------

    private function disableComments(): void
    {
        add_filter('comments_open', '__return_false', 20);
        add_filter('pings_open', '__return_false', 20);
        add_filter('comments_array', '__return_empty_array', 10);
        add_action('admin_menu', static function (): void {
            remove_menu_page('edit-comments.php');
        });
        add_action('wp_before_admin_bar_render', static function (): void {
            global $wp_admin_bar;
            if ($wp_admin_bar instanceof \WP_Admin_Bar) {
                $wp_admin_bar->remove_menu('comments');
            }
        });
    }

    public function filterShowAdminBar(bool $show): bool
    {
        return Decisions::shouldHideAdminBar(current_user_can('manage_options'), $this->settings)
            ? false
            : $show;
    }

    /**
     * @param array<string, string> $actions
     * @return array<string, string>
     */
    public function addDuplicateRowAction(array $actions, \WP_Post $post): array
    {
        if (!current_user_can('edit_post', $post->ID)) {
            return $actions;
        }

        if (in_array($post->post_type, ['attachment', 'revision', 'nav_menu_item'], true)) {
            return $actions;
        }

        $url = wp_nonce_url(
            admin_url('admin-post.php?action=' . self::DUPLICATE_ACTION . '&post=' . $post->ID),
            self::DUPLICATE_ACTION . '_' . $post->ID
        );

        $actions['niss_duplicate'] = '<a href="' . esc_url($url) . '">'
            . esc_html__('Duplicate', 'niss-admin-utilities') . '</a>';

        return $actions;
    }

    public function handleDuplicatePost(): void
    {
        $postId = isset($_GET['post']) ? absint($_GET['post']) : 0;

        if (
            $postId === 0
            || !isset($_GET['_wpnonce'])
            || !wp_verify_nonce(sanitize_text_field(wp_unslash($_GET['_wpnonce'])), self::DUPLICATE_ACTION . '_' . $postId)
        ) {
            wp_die(esc_html__('Invalid duplicate request.', 'niss-admin-utilities'));
        }

        if (!current_user_can('edit_post', $postId)) {
            wp_die(esc_html__('You are not allowed to duplicate this item.', 'niss-admin-utilities'));
        }

        $original = get_post($postId);

        if (!$original instanceof \WP_Post) {
            wp_die(esc_html__('Item not found.', 'niss-admin-utilities'));
        }

        $copy = [
            'post_author' => get_current_user_id(),
            'post_content' => $original->post_content,
            'post_excerpt' => $original->post_excerpt,
            'post_status' => 'draft',
            'post_title' => $original->post_title . ' ' . __('(copy)', 'niss-admin-utilities'),
            'post_type' => $original->post_type,
            'post_parent' => $original->post_parent,
            'menu_order' => $original->menu_order,
            'comment_status' => $original->comment_status,
            'ping_status' => $original->ping_status,
        ];

        $newId = wp_insert_post($copy, true);

        if (is_wp_error($newId)) {
            wp_die(esc_html__('Could not duplicate this item.', 'niss-admin-utilities'));
        }

        // Copy taxonomy terms.
        foreach (get_object_taxonomies($original->post_type) as $taxonomy) {
            $terms = wp_get_object_terms($postId, $taxonomy, ['fields' => 'ids']);
            if (is_array($terms) && $terms !== []) {
                wp_set_object_terms($newId, $terms, $taxonomy);
            }
        }

        // Copy post meta, skipping internal edit locks.
        $meta = get_post_meta($postId);
        if (is_array($meta)) {
            foreach ($meta as $key => $values) {
                if (in_array($key, ['_edit_lock', '_edit_last'], true) || !is_array($values)) {
                    continue;
                }
                foreach ($values as $value) {
                    add_post_meta($newId, $key, maybe_unserialize($value));
                }
            }
        }

        wp_safe_redirect(admin_url('post.php?action=edit&post=' . $newId));
        exit;
    }

    public function filterLoginRedirect(string $redirectTo, string $requestedRedirectTo, mixed $user): string
    {
        if (!$user instanceof \WP_User) {
            return $redirectTo;
        }

        return Decisions::loginRedirectTarget($user->roles, $this->settings, $redirectTo);
    }

    public function filterRevisionsToKeep(int $num): int
    {
        return Decisions::revisionLimit($this->settings) ?? $num;
    }

    public function filterAdminFooterText(string $text): string
    {
        $result = Decisions::adminFooterText($this->settings, $text);

        // The WordPress default contains a link; only escape our own
        // plain-text replacement, never the default.
        return $result === $text ? $text : esc_html($result);
    }

    public function disableHeartbeat(): void
    {
        wp_deregister_script('heartbeat');
    }

    /**
     * @param array<string, mixed> $settings
     * @return array<string, mixed>
     */
    public function filterHeartbeatSettings(array $settings): array
    {
        $decision = Decisions::heartbeat($this->settings);

        if ($decision['interval'] !== null) {
            $settings['interval'] = $decision['interval'];
        }

        return $settings;
    }
}
