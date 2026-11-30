<?php

namespace SimPay\Laravel\Services\Payment;

use Illuminate\Http\Request;
use SimPay\Laravel\Exceptions\SimPayException;
use SimPay\Laravel\Helpers\ArrayHelper;
use SimPay\Laravel\Responses\Payment\ServiceChannel\ChannelResponse;
use SimPay\Laravel\Responses\Payment\ServiceCurrency\CurrencyResponse;
use SimPay\Laravel\Responses\Payment\TransactionInfoResponse;
use SimPay\Laravel\Services\Payment\BlikAliases\PaymentBlikAlias;
use SimPay\Laravel\Services\Payment\Subscriptions\PaymentSubscription;
use SimPay\Laravel\Services\Service;

final class Payment extends Service
{
    /**
     * @throws SimPayException
     */
    public function generate(): GenerateTransaction
    {
        return (new GenerateTransaction());
    }

    /**
     * @throws SimPayException
     */
    public function transactionInfo(string $transactionId): TransactionInfoResponse
    {
        return (new TransactionInfo())->get($transactionId);
    }

    public function ipnSignatureValid(Request $request): bool
    {
        // Sign only the body SimPay sent. $request->all() also contains query parameters
        // from the IPN URL (e.g. ?token=), which SimPay does not sign.
        $fields = json_decode($request->getContent(), true);
        if (!is_array($fields)) {
            $fields = $request->request->all();
        }

        $provided = $fields['signature'] ?? null;
        if (!is_string($provided) || '' === $provided) {
            return false;
        }
        unset($fields['signature']);

        $data = ArrayHelper::flatten($fields);
        $data[] = config('simpay.payment.hash');

        $signature = hash('sha256', implode('|', $data));

        return hash_equals($signature, $provided);
    }

    /**
     * @return ChannelResponse[]
     * @throws SimPayException
     */
    public function channels(): array
    {
        return (new ServiceChannels())->get();
    }

    /**
     * @return CurrencyResponse[]
     * @throws SimPayException
     */
    public function currencies(): array
    {
        return (new ServiceCurrencies())->get();
    }

    /**
     * @throws SimPayException
     */
    public function blikLevel0(): InitiateBlikLevel0
    {
        return (new InitiateBlikLevel0());
    }

    public function subscriptions(): PaymentSubscription
    {
        return (new PaymentSubscription());
    }

    public function blikAliases(): PaymentBlikAlias
    {
        return (new PaymentBlikAlias());
    }
}
