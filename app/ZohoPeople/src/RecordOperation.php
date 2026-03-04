<?php

namespace ZohoPeople;

use DateTime;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Arr;
use App\Models\Oauth2Client;
// Oauth2Token removed in new structure
use Carbon\Carbon;

class RecordOperation
{
    private $baseUrl;
    private $headers;
    private $clientId;
    private $clientSecret;
    private $refreshToken;
    private $accessToken;
    private $serviceSlug;

    /**
     * Construct with service slug (e.g., 'zoho-people') and load credentials from DB.
     */
    public function __construct($serviceSlug = null)
    {
        $this->serviceSlug = $serviceSlug ?? 'zoho-people';
        $this->loadClientFromDatabase($this->serviceSlug);
        $this->baseUrl = env('ZOHOPEOPLE_BASEURL', "https://people.zoho.com/people/api");
        $this->headers = [
            'Content-Type' => "application/json",
            'Accept' => "application/json",
        ];
    }

    private function buildUrl(string $path): string
    {
        $base = rtrim((string) $this->baseUrl, '/');
        $p = '/' . ltrim($path, '/');
        return $base . $p;
    }

    public static function makeFor(string $serviceSlug): self
    {
        return new self($serviceSlug);
    }

    protected function loadClientFromDatabase(string $serviceSlug): void
    {
        $client = Oauth2Client::where('service_slug', $serviceSlug)->first();
        if ($client) {
            $this->clientId = $client->client_id;
            $this->clientSecret = $client->client_secret;
            $this->refreshToken = $client->refresh_token;
            $this->accessToken = $client->access_token;
        } else {
            throw new \Exception("Client not found for service slug: $serviceSlug");
        }
    }

    protected function getHeaders()
    {
        return Arr::collapse([
            ['Authorization' => "Zoho-oauthtoken " . $this->getAccessToken()],
            $this->headers
        ]);
    }

    public function send(string $url, array $params = [], string $method = 'POST')
    {
        $headers = $this->getHeaders();

        $sendRequest = Http::asForm()->withHeaders($headers);

        if ($method == 'POST') return $sendRequest->post($url, $params);

        return $sendRequest->get($url, $params);
    }

    protected function getAccessToken()
    {
        // First, try to get token from OAuth2 tables using the provided service slug
        $dbClient = Oauth2Client::where('service_slug', $this->serviceSlug)->first();
        if ($dbClient) {
            $needsRefresh = false;
            $refreshTokenValue = $dbClient->refresh_token;
            $expiresAt = $dbClient->expires_at ? Carbon::parse($dbClient->expires_at) : null;
            if (!$dbClient->access_token) {
                $needsRefresh = !empty($refreshTokenValue);
            } else if ($expiresAt) {
                $skewedExpiry = $expiresAt->copy()->subMinutes(10);
                $needsRefresh = now()->greaterThanOrEqualTo($skewedExpiry);
            }

            if ($needsRefresh && !empty($refreshTokenValue)) {
                $data = $this->refreshToken();
                if (is_array($data) && isset($data['access_token'])) {
                    $this->accessToken = $data['access_token'];
                    return $this->accessToken;
                }
                // If refresh failed but existing token exists, try to use it
                if ($dbClient->access_token) {
                    $this->accessToken = $dbClient->access_token;
                    return $this->accessToken;
                }
            }

            if ($dbClient->access_token) {
                $this->accessToken = $dbClient->access_token;
                return $this->accessToken;
            }
            // If no token in DB at all, fall back to legacy method below
        }

        $this->accessToken = $this->refreshToken()['access_token'];
        return $this->accessToken;
    }

    protected function refreshToken()
    {
        $client = Oauth2Client::where('service_slug', $this->serviceSlug)->firstOrFail();
        $currentRefreshToken = $client->refresh_token ?: $this->refreshToken;

        $response = Http::asForm()->post($client->refresh_token_url, [
            'grant_type' => 'refresh_token',
            'refresh_token' => $currentRefreshToken,
            'client_id' => $client->client_id,
            'client_secret' => $client->client_secret,
        ]);

        $data = $response->json();

        if (!is_array($data) || !isset($data['access_token'])) {
            return [
                'error' => 'refresh_failed',
                'response' => $response->body(),
            ];
        }

        $expiresAt = isset($data['expires_in']) ? now()->addSeconds((int) $data['expires_in']) : null;

        // Persist back to client inline
        $client->access_token = $data['access_token'];
        $client->refresh_token = $data['refresh_token'] ?? $currentRefreshToken;
        $client->expires_at = $expiresAt;
        $client->save();

        // Update in-memory tokens
        $this->accessToken = $client->access_token;
        $this->refreshToken = $client->refresh_token;

        return [
            'access_token' => $client->access_token,
            'refresh_token' => $client->refresh_token,
            'expires_in' => isset($data['expires_in']) ? (int) $data['expires_in'] : null,
            'expires_at' => $expiresAt?->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * [
     *  'inputData' = json_encode(array $inputData, JSON_UNESCAPED_UNICODE);
     *  'tabularData' = json_encode(array $tabularData, JSON_UNESCAPED_UNICODE);
     *  'skipMandatoryFields' = "true";
     * ]
     */
    public function insertRecord(string $formLinkName, array $params)
    {
        $url = $this->buildUrl("forms/json/$formLinkName/insertRecord");

        $response = $this->send($url, $params);
        return $response->json();
    }

    public function getDataByID(string $formLinkName, int $recordId)
    {
        $url = $this->buildUrl("forms/$formLinkName/getDataByID");

        $response = $this->send($url, [
            'recordId' => $recordId
        ]);

        return $response->json();
    }

    public function getRecordByID(string $formLinkName, int $recordId)
    {
        $url = $this->buildUrl("forms/$formLinkName/getRecordByID");

        $response = $this->send($url, [
            'recordId' => $recordId
        ]);
        $result = $this->convertZohoBody($response, $url);
        return $result;
    }
    protected function convertZohoBody($body = [], $type = '')
    {
        if (empty($body)) {
            return [];
        }

        $response = [];
        if (isset($body['response']['status']) && $body['response']['status'] == 0) {

            if (strpos($type, 'getRecordByID') == true) {
                $resault = isset($body['response']['result'][0]) ? $body['response']['result'][0] : [];
                if (!empty($resault)) {
                    foreach ($resault as $r => $item) {
                        if ($r === 'tabularSections') {
                            $response['tabularSections'] = $item;
                        } else {
                            if (is_array($item)) {
                                if (!empty($item)) {
                                    foreach ($item as $field => $val) {
                                        $response[$field] = $val;
                                    }
                                }
                            } else {
                                $response[$r] = $item;
                            }
                        }
                    }
                }
            } elseif (strpos($type, 'getDataByID') == true) {
                $response = isset($body['response']['result'][0]) ? $body['response']['result'][0] : [];
            } elseif (strpos($type, 'components') == true) {
                foreach ($body['response']['result'] as $value) {
                    if (isset($value['tabularSections'])) {
                        foreach ($value['tabularSections'] as $key => $item) {
                            foreach ($item as $keyI => $valueI) {
                                if ($keyI !== "sectionId") {
                                    $words = $keyI;
                                    foreach ($valueI as $last_value) {
                                        foreach ($last_value as $key_last => $value_last) {
                                            $response[$words]['sectionId'] = $item['sectionId'];
                                            if ($key_last == 'comptype' && $value_last == 'Picklist') {
                                                $response[$words] = $last_value['Options'];
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            } elseif (strpos($type, 'getHolidays') == true) {
                return $body['response']['result'];
            } else {
                if (!empty($body['response']['result'])) {
                    if (isset($body['response']['result']['pkId'])) {
                        return $body['response'];
                    } else {
                        foreach ($body['response']['result'] as $data) {
                            if ((!empty($data))) {
                                foreach ($data as $key => $item) {
                                    if (isset($item[0])) {
                                        $response[] = $item[0];
                                    } else {
                                        $response[] = $item;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        } elseif (isset($body['response']['status']) && $body['response']['status'] == 1) {
            $response = $body['response'];
        } else {
            if (strpos($type, 'getRegularizationRecords') == true) {
                $response = $body['result'];
            } else {
                $response = $body;
            }
        }
        return $response;
    }
    public function getRecords(string $formLinkName, $sIndex = 0, $limit = 200, $searchCriteria = null)
    {
        $url = $this->buildUrl("forms/$formLinkName/getRecords");

        $params = [
            'sIndex' => $sIndex,
            'limit' => $limit
        ];

        if ($searchCriteria && is_array($searchCriteria)) {
            $arrSearch = [];
            foreach ($searchCriteria as $data) {
                // Build Zoho-specific format: {searchField:'value',searchOperator:'value',searchText:'value'}
                $arrSearch[] = $this->buildZohoSearchParam($data);
            }

            $params['searchParams'] = implode(' | ', $arrSearch);
        }
        
        $response = $this->send($url, $params);
        return $response->json();
    }

    /**
     * Build Zoho-specific search parameter format.
     * Zoho expects: {searchField:'ModifiedTime',searchOperator:'Between',searchText:'01-Dec-2020 09:31:03;04-Dec-2025 09:31:03'}
     * 
     * @param array $data Search criteria with searchField, searchOperator, searchText
     * @return string Formatted search parameter
     */
    protected function buildZohoSearchParam(array $data): string
    {
        $parts = [];
        foreach ($data as $key => $value) {
            $parts[] = "{$key}:'{$value}'";
        }
        return '{' . implode(',', $parts) . '}';
    }

    public function fetchForms()
    {
        $headers = $this->getHeaders();
        $url = $this->buildUrl("forms");

        $response = Http::withHeaders($headers)->get($url);

        return $response->json();
    }

    public function fetchComponents(string $formLinkName)
    {
        $headers = $this->getHeaders();
        $url = $this->buildUrl("forms/$formLinkName/components");

        $response = Http::withHeaders($headers)->get($url);

        return $response->json();
    }

    public function getEmployeeCount()
    {
        $url = $this->buildUrl("employee/counts");
        $response = $this->send($url);
        return $response->json();
    }

    public function getRecordCount(string $formLinkName)
    {
        $url = $this->buildUrl("forms/$formLinkName/getRecordCount");
        $response = $this->send($url);
        return $response->json();
    }

    public function attendanceGetUserReport($sDate, $eDate, $dateFormat = "yyyy-MM-dd")
    {
        $url = $this->buildUrl("attendance/getUserReport")."?sdate=$sDate&edate=$eDate&dateFormat=$dateFormat";
        $response = $this->send($url);
        return $response->json();
    }

    public function getAllHoliday($data = [])
    {
        $url = $this->buildUrl("leave/v2/holidays/get");
        $response = $this->send($url);
        return $response->json();
    }

    public function getEmployeeLeaves($employeeId)
    {
        $url = $this->buildUrl("leave/getEmployeeLeaves")."?empErecNo=$employeeId";
        $response = $this->send($url);
        return $response->json();
    }

    public function getApprovalDetails(array $params)
    {
        $url = $this->buildUrl("getApprovalDetails");

        $response = $this->send($url, $params);
        return $response->json();
    }

    /**
     * Download a file from a Zoho People download link and persist to storage and database.
     * Saves to public disk under 'zoho/' and creates File record in folder_id = 1.
     *
     * @return array
     */
    public function downloadFile(string $downloadLink, ?string $preferredFileName = null): array
    {
        // Use same auth headers for download
        $headers = $this->getHeaders();
        $response = Http::withHeaders($headers)->get($downloadLink);
        if (!$response->ok()) {
            throw new \RuntimeException('Failed to download file: ' . $response->status());
        }

        $content = $response->body();
        $mime = $response->header('Content-Type') ?: 'application/octet-stream';

        // Determine filename
        $filename = $preferredFileName;
        if (!$filename) {
            $disposition = $response->header('Content-Disposition');
            if ($disposition && preg_match('/filename\*=UTF-8\'\'?([^\s;]+)|filename="?([^";]+)"?/i', $disposition, $m)) {
                $filename = $m[1] ?: $m[2] ?? null;
            }
        }
        if (!$filename) {
            $filename = basename(parse_url($downloadLink, PHP_URL_PATH) ?: ('file_' . time()));
        }
        $filename = urldecode($filename);
        return [$filename, $mime, $content];
    }
}