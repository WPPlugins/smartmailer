<?php
// https://smartmailer.cz/docs/

defined( 'ABSPATH' ) || exit;

class SmartMailer_Api
{
    /**
     * @var string|null
     */
    private $accessToken = null;
    private $url = 'smartmailer.cz';


    /**
     * @param string $accessToken
     * @throws Exception
     */
    public function __construct($accessToken)
    {
        $this->setAccessToken($accessToken);
    }


    /**
     * @param string $token
     * @throws Exception
     */
    public function setAccessToken($token)
    {
        if ($token === '') {
            throw new Exception('Invalid token');
        }
        $this->accessToken = $token;
    }


    private function request($endpoint, $method, $body = null)
    {
        $args = array(
            'method'  => $method,
            'timeout' => 10,
            'headers' => array(
                'Content-Type'  => 'application/json',
                'Authorization' => 'Bearer ' . $this->accessToken,
            ),
        );

        if ($body !== null) {
            $args['body'] = wp_json_encode($body);
        }

        $response = wp_remote_request(rtrim((string) apply_filters('smartmailer_api_base_url', 'https://' . $this->url), '/') . $endpoint, $args);

        if (is_wp_error($response)) {
            return array(
                'http_code' => 0,
                'body'      => '',
                'error'     => $response->get_error_message(),
            );
        }

        return array(
            'http_code' => wp_remote_retrieve_response_code($response),
            'body'      => wp_remote_retrieve_body($response),
        );
    }


    public function insertConversions(string $uuid, array $ids): array
    {
        return $this->request('/api/v1/campaign/' . $uuid . '/conversion/' . count($ids), 'POST', array('conversionIds' => array_values($ids)));
    }

    public function checkToken()
    {
        return $this->request('/api/v1/check/token', 'POST');
    }


    /**
     * @param string $uuid
     * @throws Exception
     */
    public function deleteContact($uuid)
    {
        if (!$uuid) {
            throw new Exception('Invalid contact UUID');
        }

        return $this->request('/api/v1/contacts/' . $uuid, 'DELETE');
    }


    /**
     * @param array  $contacts
     * @param string $addressBookUuid
     */
    public function deleteContacts(array $contacts, $addressBookUuid)
    {
        $body = array_key_exists('contacts', $contacts) ? $contacts : array('contacts' => $contacts);
        return $this->request('/api/v1/addressbook/' . $addressBookUuid . '/contacts', 'DELETE', $body);
    }


    /**
     * @param string $addressBookUuid
     * @param array  $contacts
     * @throws Exception
     */
    public function insertContacts($addressBookUuid, array $contacts)
    {
        if (!$addressBookUuid) {
            throw new Exception('Invalid AddressBook UUID');
        }

        if (empty($contacts)) {
            throw new Exception('No contacts');
        }

        return $this->insertContactsResult($addressBookUuid, $contacts)['body'];
    }

    public function insertContactsResult($addressBookUuid, array $contacts): array
    {
        return $this->request('/api/v1/addressbook/' . $addressBookUuid . '/contacts', 'POST', $contacts);
    }
}
