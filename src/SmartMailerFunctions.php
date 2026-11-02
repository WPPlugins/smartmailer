<?php
declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/Api.php';

class SmartMailerFunctions
{

    public static function sendToSmartMailer(array $data, bool $consent = false): bool
    {
        if (get_option('smartmailer_consent_only', true) && !$consent) {
            return false;
        }
        unset($data['CONSENT']);
        $apiToken = get_option('smartmailer_api_token', null);
        $addressBookUuid = get_option('smartmailer_subscribe_uuid', null);

        if (!empty($apiToken) && !empty($addressBookUuid)) {
            try {
                $api = new SmartMailer_Api($apiToken);
                $response = $api->insertContactsResult($addressBookUuid, self::getSerializedData($data));
                $body = json_decode($response['body'], true);
                return $response['http_code'] >= 200 && $response['http_code'] < 300
                    && (!is_array($body) || ($body['status'] ?? '') !== 'error');
            } catch (\Exception $e) {
                // Vypadek SmartMailer API nesmi shodit objednavku/registraci/odeslani formulare
            }
        }
        return false;
    }

    private static function sanitizeCsvCell($value): string
    {
        $value = (string) $value;
        if ($value !== '' && in_array($value[0], array('=', '+', '-', '@', "\t", "\r"), true)) {
            $value = "'" . $value;
        }

        return $value;
    }

    private static function getSerializedData($data): array
    {
        $result = array();

        foreach ($data as $key => $contact) {
            $value = $contact['value'];
            if (is_array($value)) {
                $value = implode(', ', $value);
            }
            $result[$key] = $value === null ? null : (string) $value;
        }

        return array(
            'contacts' => array(
                $result,
            ),
        );
    }

    public static function isWooCommerceActive(): bool
    {
        return is_plugin_active('woocommerce/woocommerce.php');
    }

    public static function isContactForm7Active(): bool
    {
        return is_plugin_active('contact-form-7/wp-contact-form-7.php');
    }

    public static function isWPFormsActive(): bool
    {
        return is_plugin_active('wpforms-lite/wpforms.php') || is_plugin_active('wpforms/wpforms.php') || is_plugin_active('wpforms-pro/wpforms.php');
    }

    public static function getWPUserFields(): array
    {
        return array(
            'EMAIL' => array(
                'key' => 'user_email',
                'value' => null,
            ),
            'FNAME' => array(
                'key' => 'first_name',
                'value' => null,
            ),
            'LNAME' => array(
                'key' => 'last_name',
                'value' => null,
            ),
        );
    }

    public static function getWCFields(): array
    {
        return array(
            'EMAIL' => array(
                'key' => 'email',
                'value' => null,
            ),
            'FNAME' => array(
                'key' => 'first_name',
                'value' => null,
            ),
            'LNAME' => array(
                'key' => 'last_name',
                'value' => null,
            ),
        );
    }

    public static function getCF7Fields(int $form_id = 0): array
    {
        $form_options = get_option('smartmailer_cf7_' . $form_id, array());

        if (empty($form_options)) {
            return array(
                'EMAIL' => array(
                    'key' => 'email',
                    'value' => null,
                ),
                'FNAME' => array(
                    'key' => 'firstname',
                    'value' => null,
                ),
                'LNAME' => array(
                    'key' => 'lastname',
                    'value' => null,
                ),
            );
        }

        $result = array();

        foreach ($form_options as $key => $option) {
            if (!empty($option)) {
                $result[$option] = array(
                    'key' => $key,
                    'value' => null,
                );
            }
        }

        return $result;
    }

    public static function getWPFormsFields(int $form_id = 0): array
    {
        $form_options = get_option('smartmailer_wpforms_' . $form_id, array());

        if (empty($form_options)) {
            return array(
                'EMAIL' => array(
                    'key' => 'E-mail',
                    'value' => null,
                ),
                'FNAME' => array(
                    'key' => 'Jméno',
                    'value' => null,
                ),
                'LNAME' => array(
                    'key' => 'Příjmení',
                    'value' => null,
                ),
            );
        }

        $result = array();

        foreach ($form_options as $key => $option) {
            if (!empty($option)) {
                $result[$option] = array(
                    'key' => $key,
                    'value' => null,
                );
            }
        }

        return $result;
    }

    private static function getWoocommerceData(): array
    {
        $data = array();

        $orders = wc_get_orders(
            array(
                'limit' => -1,
            )
        );

        if (!empty($orders)) {
            foreach ($orders as $order) {
                if ($order instanceof WC_Order) {
                    $email = $order->get_billing_email();
                    $data[$email] = array(
                        $email,
                        $order->get_billing_first_name(),
                        $order->get_billing_last_name(),
                    );
                }
            }
        }

        return $data;
    }

    private static function getUsersData(): array
    {
        $data = array();

        $users = get_users(
            array(
                'fields' => array('display_name', 'user_email'),
                'role__not_in' => array('administrator'),
            )
        );

        if (!empty($users)) {
            foreach ($users as $user) {
                $names = explode(' ', $user->display_name);
                $firstName = $names[0] ?? '';
                $lastName = $names[1] ?? '';
                $data[$user->user_email] = array(
                    $user->user_email,
                    $firstName,
                    $lastName,
                );
            }
        }

        return $data;
    }

    private static function getCommentData(): array
    {
        $data = array();

        $comments = get_comments();

        if (!empty($comments)) {
            foreach ($comments as $comment) {
                $name = $comment->comment_author;
                $name = explode(' ', $name);
                $data[$comment->comment_author_email] = array(
                    $comment->comment_author_email,
                    $name[0] ?? '',
                    $name[1] ?? '',
                );
            }
        }

        return $data;
    }

    private static function getFullData(): array
    {
        $data = array();

        if ((bool)get_option('smartmailer_int_wordpress', false) === true) {
            $data = array_merge($data, self::getUsersData());
            $data = array_merge($data, self::getCommentData());
        }
        if (self::isWooCommerceActive() && (bool)get_option('smartmailer_int_woocommerce', false) === true) {
            $data = array_merge($data, self::getWoocommerceData());
        }

        return $data;
    }

    public static function exportCsv(): void
    {
        $delimiter = ';';
        $rows      = array();
        $rows[]    = self::csvRow(array('EMAIL', 'FNAME', 'LNAME'), $delimiter);

        foreach (self::getFullData() as $contact) {
            $rows[] = self::csvRow(array_map(array(self::class, 'sanitizeCsvCell'), $contact), $delimiter);
        }

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="smartmailer_wp_' . gmdate('Y-m-d') . '.csv"');

        // CSV obsah, nesmi byt HTML-escapovany (rozbilo by data); kazde pole je quotovane v csvRow.
        echo implode("\r\n", $rows) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped

        exit;
    }

    private static function csvRow(array $fields, string $delimiter): string
    {
        $escaped = array();
        foreach ($fields as $field) {
            $escaped[] = '"' . str_replace('"', '""', (string) $field) . '"';
        }

        return implode($delimiter, $escaped);
    }

    public static function get_wpforms_forms(): array
    {
        $args = array(
            'post_type' => 'wpforms',
            'posts_per_page' => -1,
            'post_status' => 'publish',
        );

        return (new WP_Query($args))->get_posts();
    }

    public static function get_cf7_forms(): array
    {
        $args = array(
            'post_type' => 'wpcf7_contact_form',
            'posts_per_page' => -1,
            'post_status' => 'publish',
        );

        return (new WP_Query($args))->get_posts();
    }
}
