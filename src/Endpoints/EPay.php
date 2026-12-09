<?php

declare(strict_types=1);

namespace OussamaMadjmaa\SofizPay\Endpoints;

use Illuminate\Http\Client\Response;
use InvalidArgumentException;
use OussamaMadjmaa\SofizPay\Client\HttpClient;
use OussamaMadjmaa\SofizPay\Enums\BillPaymentLookupService;
use OussamaMadjmaa\SofizPay\Exceptions\SofizPayRequestException;

/**
 * EPay bill lookup and metadata endpoints.
 */
final class EPay
{
    public function __construct(
        private readonly HttpClient $httpClient,
        private readonly string $encryptedSK,
    ) {}

    /**
     * Fetch bill data for a provider.
     *
     * @param  array<string, mixed>  $data  Provider-specific lookup fields.
     * @return array<string, mixed> The raw JSON response body.
     *
     * @throws InvalidArgumentException
     * @throws SofizPayRequestException
     */
    public function fetch(BillPaymentLookupService $service, array $data): array
    {
        return $this->postJson("/operations/fetch/{$service->value}/", $data);
    }

    /**
     * Save provider metadata before submitting a bill payment.
     *
     * @param  array<string, mixed>  $data  Provider-specific metadata fields.
     * @return array<string, mixed> The undocumented JSON response body.
     *
     * @throws InvalidArgumentException
     * @throws SofizPayRequestException
     */
    public function saveBillPaymentData(array $data): array
    {
        $response = $this->post('/operations/facture-data/', $data);

        return $this->responseJson($response);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function postJson(string $endpoint, array $data): array
    {
        return $this->responseJson($this->post($endpoint, $data));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function post(string $endpoint, array $data): Response
    {
        if (trim($this->encryptedSK) === '') {
            throw new InvalidArgumentException('A SofizPay secret key is required to call EPay endpoints.');
        }

        $data['encrypted_sk'] = $this->encryptedSK;

        return $this->httpClient->postToEpay($endpoint, $data);
    }

    /**
     * @return array<string, mixed>
     */
    private function responseJson(Response $response): array
    {
        $json = $response->json();

        if (! is_array($json)) {
            throw new SofizPayRequestException('SofizPay returned an invalid JSON response.', $response);
        }

        return $json;
    }
}
