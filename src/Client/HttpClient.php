<?php

declare(strict_types=1);

namespace OussamaMadjmaa\SofizPay\Client;

use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use OussamaMadjmaa\SofizPay\Exceptions\SofizPayRequestException;
use OussamaMadjmaa\SofizPay\Helpers\Encryption;

/**
 * Sends requests to the SofizPay API and normalizes failed HTTP responses.
 *
 * @internal
 */
final class HttpClient
{
    const SANDBOX_API_BASE_URL = 'https://sofizpay.com/sandbox';

    const LIVE_API_BASE_URL = 'https://sofizpay.com';

    const EPAY_API_BASE_URL = 'https://epay.sofizpay.com/api';

    protected string $apiBaseUrl;

    public function __construct(protected bool $sandbox)
    {
        $this->apiBaseUrl = $this->sandbox ? self::SANDBOX_API_BASE_URL : self::LIVE_API_BASE_URL;

        $this->setupFakeResponses();
    }

    public function get(string $endpoint, array $data = []): Response
    {
        return Http::get($this->apiBaseUrl.$endpoint, $data)
            ->throw($this->throwCallback(...));
    }

    public function post(string $endpoint, array $data = []): Response
    {
        return Http::post($this->apiBaseUrl.$endpoint, $data)
            ->throw($this->throwCallback(...));
    }

    public function postToEpay(string $endpoint, array $data = []): Response
    {
        if (isset($data['encrypted_sk'])) {
            $data['encrypted_sk'] = Encryption::encryptSofizPaySkIfNeeded($data['encrypted_sk']);
        }

        return Http::post(self::EPAY_API_BASE_URL.$endpoint, $data)
            ->throw($this->throwCallback(...));
    }

    public function getWithBody(string $endpoint, array $data = [], bool $forceLive = false): Response
    {
        return Http::withBody(json_encode($data), 'application/json')
            ->get(($forceLive ? self::LIVE_API_BASE_URL : $this->apiBaseUrl).$endpoint)
            ->throw($this->throwCallback(...));
    }

    public function getApiBaseUrl(): string
    {
        return $this->apiBaseUrl;
    }

    public function getLiveApiBaseUrl(): string
    {
        return self::LIVE_API_BASE_URL;
    }

    public function getSandboxApiBaseUrl(): string
    {
        return self::SANDBOX_API_BASE_URL;
    }

    private function throwCallback(Response $response, \Throwable $exception): void
    {
        throw new SofizPayRequestException($exception->getMessage(), $response, previous: $exception);
    }

    private function setupFakeResponses(): void
    {
        if ($this->sandbox || app()->environment('testing')) {
            $this->setupServiceOperationFakeResponses();
        }

        if (app()->environment('testing')) {
            $this->setupTestingResponses();
        }
    }

    private function setupServiceOperationFakeResponses(): void
    {
        Http::fake([
            self::EPAY_API_BASE_URL.'/operations/fetch/idoom/' => [
                'numFact' => '',
                'montant' => '645.00',
                'ncli' => 'sandbox-id',
                'nd' => '021000000',
            ],
            self::EPAY_API_BASE_URL.'/operations/fetch/*' => [
                'bills' => [[
                    'value' => '000000000000',
                    'label' => '[1500.00 DZD] [000000000000]',
                    'amount' => 1500.00,
                    'bill_number' => '000000000000',
                    'customer_num' => '00000000000',
                    'ebb' => '000',
                    'isIdoom' => false,
                ]],
                'customer_num' => '00000000000',
            ],
            self::EPAY_API_BASE_URL.'/operations/facture-data/' => [
                'status' => 'success',
            ],
            $this->apiBaseUrl.'/services/operation_post' => [
                'status' => 'success',
                'message' => 'Operation submitted successfully (Sandbox)',
                'operation_id' => Str::uuid()->toString(),
                'transaction_id' => Str::uuid()->toString(),
                'transaction_status' => 'confirmed',
            ],
            $this->apiBaseUrl.'/services/operation-detail/INVALID_OPERATION_ID*' => Http::response([
                'status' => 'error',
                'message' => 'Operation not found',
            ], 404),
            $this->apiBaseUrl.'/services/operation-detail/*' => [
                'status' => 'success',
                'data' => [
                    'id' => 'YOUR_OPERATION_ID',
                    'operation_type' => 'topup',
                    'phone' => '+213123456789',
                    'operator' => 'xxxxxx',
                    'amount' => 'XXX',
                    'offer' => 'XXXXX',
                    'status' => 'completed',
                    'status_message' => 'Operation completed successfully (Sandbox)',
                    'created_at' => '2024-01-15T10:30:00Z',
                    'updated_at' => '2024-01-15T10:35:00Z',
                    'blockchain_transactions' => [],
                    'transaction_logs' => [],
                ],
            ],
            $this->apiBaseUrl.'/services/operation-history*' => [
                'status' => 'success',
                'data' => [
                    'operations' => [
                        [
                            'id' => 'YOUR_OPERATION_ID',
                            'operation_type' => 'topup',
                            'phone' => '+213123456789',
                            'operator' => 'xxxxxx',
                            'amount' => 'XXX',
                            'offer' => 'XXXXX',
                            'status' => 'completed',
                            'status_message' => 'Operation completed successfully',
                            'created_at' => '2024-01-15T10:30:00Z',
                            'updated_at' => '2024-01-15T10:35:00Z',
                        ],
                    ],
                    'pagination' => [
                        'total_count' => 1,
                        'limit' => 10,
                        'offset' => 0,
                        'has_more' => false,
                    ],
                ],
            ],
        ]);
    }

    /**
     * Fake sandbox responses so CIB transactions can be built and tested
     * end-to-end without hitting the live SofizPay API, mirroring the
     * sandbox behaviour of ServiceOperation.
     */
    private function setupTestingResponses(): void
    {
        Http::fake([
            $this->apiBaseUrl.'/make-cib-transaction/' => [
                'success' => true,
                'transaction_id' => Str::uuid()->toString(),
                'cib_transaction_id' => Str::uuid()->toString(),
                'payment_url' => 'https://sofizpay.com/sandbox/pay/'.Str::uuid()->toString(),
                'amount' => 0,
                'status' => 'pending',
                'more_info_url' => 'https://sofizpay.com/sandbox/info',
                'cib_response' => [],
            ],
            $this->apiBaseUrl.'/cib-transaction-check/*' => [
                'order_number' => 'SANDBOX_ORDER_NUMBER',
                'orderStatus' => 2,
                'errorCode' => 0,
                'errorMessage' => '',
                'actionCodeDescription' => 'Approved',
                'respCode_desc' => 'Approved',
                'respCode' => '00',
                'destination_account' => 'SANDBOX_ACCOUNT',
                'Amount' => 0,
            ],
            self::LIVE_API_BASE_URL.'/services/get_products/' => function (Request $request) {
                if ($request->data()['search'] ?? '') {
                    return Http::response([
                        'status' => 'success',
                        'count' => 1,
                        'products' => [
                            [
                                'name' => 'PUBG 325 UC',
                                'price' => '1294.27',
                                'operator' => 'pubg',
                                'offer' => 'G2PUBG325',
                            ],
                        ],
                    ]);
                }

                return Http::response([
                    'status' => 'success',
                    'count' => 3,
                    'products' => [
                        ['name' => 'PUBG'],
                        ['name' => 'Free Fire'],
                        ['name' => 'Steam Global'],
                    ],
                ]);
            },
        ]);
    }
}
