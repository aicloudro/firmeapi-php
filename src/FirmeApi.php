<?php

declare(strict_types=1);

namespace FirmeApi;

use FirmeApi\Exceptions\AuthenticationException;
use FirmeApi\Exceptions\FirmeApiException;
use FirmeApi\Exceptions\InsufficientCreditsException;
use FirmeApi\Exceptions\NetworkException;
use FirmeApi\Exceptions\NotFoundException;
use FirmeApi\Exceptions\RateLimitException;
use FirmeApi\Exceptions\ValidationException;

/**
 * FirmeAPI PHP Client
 *
 * Official PHP SDK for FirmeAPI.ro - Romanian company data API
 *
 * @example
 * ```php
 * use FirmeApi\FirmeApi;
 *
 * $client = new FirmeApi('your_api_key');
 *
 * // Get company details
 * $company = $client->getCompany('12345678');
 * echo $company['denumire'];
 *
 * // Enable sandbox mode
 * $client = new FirmeApi('your_api_key', ['sandbox' => true]);
 * ```
 */
class FirmeApi
{
    private const DEFAULT_BASE_URL = 'https://firmeapi.ro/api';
    private const DEFAULT_TIMEOUT = 30;
    private const SDK_VERSION = '1.1.0';

    private string $apiKey;
    private bool $sandbox;
    private string $baseUrl;
    private int $timeout;

    /**
     * Create a new FirmeAPI client
     *
     * @param string $apiKey Your FirmeAPI API key
     * @param array{
     *     sandbox?: bool,
     *     baseUrl?: string,
     *     timeout?: int
     * } $options Configuration options
     */
    public function __construct(string $apiKey, array $options = [])
    {
        if (empty($apiKey)) {
            throw new ValidationException('API key is required', 'MISSING_API_KEY');
        }

        $this->apiKey = $apiKey;
        $this->sandbox = $options['sandbox'] ?? false;
        $this->baseUrl = $options['baseUrl'] ?? self::DEFAULT_BASE_URL;
        $this->timeout = $options['timeout'] ?? self::DEFAULT_TIMEOUT;
    }

    /**
     * Get company details by CUI
     *
     * @param string $cui The company's CUI (unique identification code)
     * @return array<string, mixed> Company details
     * @throws FirmeApiException
     */
    public function getCompany(string $cui): array
    {
        $cleanCui = $this->cleanCui($cui);
        $response = $this->request("/v1/firma/{$cleanCui}");
        return $response['data'];
    }

    /**
     * Get company balance sheet (bilant) by CUI
     *
     * @param string $cui The company's CUI
     * @return array<string, mixed> Balance sheet data
     * @throws FirmeApiException
     */
    public function getBilant(string $cui): array
    {
        $cleanCui = $this->cleanCui($cui);
        $response = $this->request("/v1/bilant/{$cleanCui}");
        return $response['data'];
    }

    /**
     * Get company ANAF debts (restante) by CUI
     *
     * @param string $cui The company's CUI
     * @return array<string, mixed> ANAF debt information
     * @throws FirmeApiException
     */
    public function getRestante(string $cui): array
    {
        $cleanCui = $this->cleanCui($cui);
        $response = $this->request("/v1/restante/{$cleanCui}");
        return $response['data'];
    }

    /**
     * Get company Monitorul Oficial publications by CUI
     *
     * @param string $cui The company's CUI
     * @return array<string, mixed> MOF publications
     * @throws FirmeApiException
     */
    public function getMof(string $cui): array
    {
        $cleanCui = $this->cleanCui($cui);
        $response = $this->request("/v1/mof/{$cleanCui}");
        return $response['data'];
    }

    /**
     * Search companies with filters
     *
     * @param array{
     *     q?: string,
     *     judet?: string,
     *     localitate?: string,
     *     caen?: string,
     *     stare?: string,
     *     data?: string,
     *     data_start?: string,
     *     data_end?: string,
     *     tva?: bool,
     *     telefon?: bool,
     *     page?: int
     * } $filters Search filters
     * @return array<string, mixed> Paginated list of companies
     * @throws FirmeApiException
     */
    public function searchCompanies(array $filters = []): array
    {
        $queryParams = [];

        if (isset($filters['q'])) {
            $queryParams['q'] = $filters['q'];
        }
        if (isset($filters['judet'])) {
            $queryParams['judet'] = $filters['judet'];
        }
        if (isset($filters['localitate'])) {
            $queryParams['localitate'] = $filters['localitate'];
        }
        if (isset($filters['caen'])) {
            $queryParams['caen'] = $filters['caen'];
        }
        if (isset($filters['stare'])) {
            $queryParams['stare'] = $filters['stare'];
        }
        if (isset($filters['data'])) {
            $queryParams['data'] = $filters['data'];
        }
        if (isset($filters['data_start'])) {
            $queryParams['data_start'] = $filters['data_start'];
        }
        if (isset($filters['data_end'])) {
            $queryParams['data_end'] = $filters['data_end'];
        }
        if (isset($filters['tva'])) {
            $queryParams['tva'] = $filters['tva'] ? '1' : '0';
        }
        if (isset($filters['telefon'])) {
            $queryParams['telefon'] = $filters['telefon'] ? '1' : '0';
        }
        if (isset($filters['page'])) {
            $queryParams['page'] = (string) $filters['page'];
        }

        $queryString = !empty($queryParams) ? '?' . http_build_query($queryParams) : '';
        $response = $this->request("/v1/firme{$queryString}");

        return $response['data'];
    }

    /** Get company administrators by CUI */
    public function getAdministratori(string $cui): array
    {
        $cui = $this->cleanCui($cui);
        $response = $this->request("/v1/administratori/{$cui}");
        return $response['data'];
    }

    /** Search work points with filters */
    public function getPuncteLucru(array $filters = []): array
    {
        $params = [];
        foreach (['q', 'judet', 'localitate', 'caen', 'stare', 'data_start', 'data_end', 'telefon', 'page', 'per_page'] as $key) {
            if (isset($filters[$key])) $params[$key] = $filters[$key];
        }
        $query = http_build_query($params);
        $response = $this->request("/v1/puncte-lucru" . ($query ? "?{$query}" : ''));
        return $response['data'];
    }

    /** Get ARR transport licenses by CUI */
    public function getArr(string $cui): array
    {
        $cui = $this->cleanCui($cui);
        $response = $this->request("/v1/arr/{$cui}");
        return $response['data'];
    }

    /** Get alternative transport authorizations by CUI */
    public function getAlternativ(string $cui): array
    {
        $cui = $this->cleanCui($cui);
        $response = $this->request("/v1/alternativ/{$cui}");
        return $response['data'];
    }

    /** Get BPI insolvency publications by CUI */
    public function getBpiCui(string $cui, array $options = []): array
    {
        $cui = $this->cleanCui($cui);
        $params = [];
        foreach (['page', 'per_page', 'include_document'] as $key) {
            if (isset($options[$key])) $params[$key] = $options[$key];
        }
        $query = http_build_query($params);
        $response = $this->request("/v1/bpi/cui/{$cui}" . ($query ? "?{$query}" : ''));
        return $response['data'];
    }

    /** Get BPI publications by case number */
    public function getBpiDosar(string $numarDosar, array $options = []): array
    {
        $params = [];
        foreach (['page', 'per_page'] as $key) {
            if (isset($options[$key])) $params[$key] = $options[$key];
        }
        $query = http_build_query($params);
        $response = $this->request("/v1/bpi/dosar/" . rawurlencode($numarDosar) . ($query ? "?{$query}" : ''));
        return $response['data'];
    }

    /** Search BPI publications */
    public function getBpiSearch(string $searchQuery, array $options = []): array
    {
        $params = [];
        foreach (['page', 'per_page'] as $key) {
            if (isset($options[$key])) $params[$key] = $options[$key];
        }
        $query = http_build_query($params);
        $response = $this->request("/v1/bpi/cauta/" . rawurlencode($searchQuery) . ($query ? "?{$query}" : ''));
        return $response['data'];
    }

    /** Get BPI publication by BPI number */
    public function getBpiByNumber(string $numarBpi, array $options = []): array
    {
        $params = [];
        foreach (['include_document'] as $key) {
            if (isset($options[$key])) $params[$key] = $options[$key];
        }
        $query = http_build_query($params);
        $response = $this->request("/v1/bpi/" . rawurlencode($numarBpi) . ($query ? "?{$query}" : ''));
        return $response['data'];
    }

    /** Get court cases with filters */
    public function getDosare(array $filters = []): array
    {
        $params = [];
        foreach (['cui', 'numar_dosar', 'categorie', 'institutie', 'calitate', 'stadiu', 'is_finished', 'page', 'per_page'] as $key) {
            if (isset($filters[$key])) $params[$key] = $filters[$key];
        }
        $query = http_build_query($params);
        $response = $this->request("/v1/dosar" . ($query ? "?{$query}" : ''));
        return $response['data'];
    }

    /**
     * Get basic company info using the free API (no API key required)
     *
     * @param string $cui The company's CUI
     * @return array<string, mixed> Basic company information
     * @throws FirmeApiException
     */
    public function getFreeCompany(string $cui): array
    {
        $cleanCui = $this->cleanCui($cui);
        $response = $this->request("/free/firma/{$cleanCui}", skipAuth: true);
        return $response['data'];
    }

    /**
     * Get free API usage statistics
     *
     * @return array<string, mixed> Usage information
     * @throws FirmeApiException
     */
    public function getFreeApiUsage(): array
    {
        $response = $this->request('/free/usage', skipAuth: true);
        return $response['data'];
    }

    /**
     * Clean and validate CUI
     *
     * @throws ValidationException
     */
    private function cleanCui(string $cui): string
    {
        $cleaned = preg_replace('/[^0-9]/', '', $cui);

        if ($cleaned === null || strlen($cleaned) < 2 || strlen($cleaned) > 10) {
            throw new ValidationException(
                'CUI must contain between 2 and 10 digits',
                'INVALID_CUI_FORMAT'
            );
        }

        return $cleaned;
    }

    /**
     * Make HTTP request to the API
     *
     * @param string $endpoint API endpoint
     * @param bool $skipAuth Skip authentication header
     * @return array<string, mixed> Response data
     * @throws FirmeApiException
     */
    private function request(string $endpoint, bool $skipAuth = false): array
    {
        $url = $this->baseUrl . $endpoint;

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'User-Agent: firmeapi-php/' . self::SDK_VERSION,
        ];

        if (!$skipAuth) {
            $headers[] = 'X-API-KEY: ' . $this->apiKey;
        }

        if ($this->sandbox) {
            $headers[] = 'X-Sandbox: true';
        }

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 3,
        ]);

        $response = curl_exec($ch);
        $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($response === false) {
            throw new NetworkException($error ?: 'Network request failed');
        }

        /** @var array<string, mixed>|null $data */
        $data = json_decode($response, true);

        if ($data === null) {
            throw new FirmeApiException(
                'Invalid JSON response from API',
                'INVALID_RESPONSE',
                $statusCode
            );
        }

        if ($statusCode >= 400) {
            $this->handleErrorResponse($statusCode, $data);
        }

        return $data;
    }

    /**
     * Handle error response from API
     *
     * @param int $statusCode HTTP status code
     * @param array<string, mixed> $data Response data
     * @throws FirmeApiException
     * @return never
     */
    private function handleErrorResponse(int $statusCode, array $data): never
    {
        $message = $data['message'] ?? $data['error'] ?? 'Unknown error';
        $code = $data['code'] ?? 'UNKNOWN_ERROR';

        match ($statusCode) {
            401 => throw new AuthenticationException($message, $code),

            403 => match (true) {
                $code === 'CREDITS_EXHAUSTED' || $code === 'MOF_INSUFFICIENT_CREDITS' =>
                    throw new InsufficientCreditsException(
                        $message,
                        $code,
                        (int) ($data['available_credits'] ?? 0),
                        (int) ($data['required_credits'] ?? 1)
                    ),
                default => throw new AuthenticationException($message, $code),
            },

            404 => throw new NotFoundException($message, $code),

            429 => throw new RateLimitException(
                $message,
                $code,
                (int) ($data['retry_after'] ?? 1),
                (int) ($data['current_usage'] ?? 0),
                (int) ($data['limit'] ?? 0)
            ),

            400 => throw new ValidationException($message, $code),

            default => throw new FirmeApiException($message, $code, $statusCode),
        };
    }
}
