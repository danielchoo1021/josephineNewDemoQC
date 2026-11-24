<?php

namespace App\Http\Controllers;

use App\Agent;
use App\Services\DokuService;
use App\SettingPaymentGateway;
use App\Transaction;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * DOKU payment gateway.
 *
 *  process()        order placed -> create a DOKU checkout -> send the customer to DOKU
 *  paymentReturn()  customer comes back from DOKU -> show the result (and confirm it with DOKU)
 *  notification()   DOKU's server-to-server HTTP notification -> mark the order paid
 */
class DokuController extends Controller
{
    /**
     * Create the DOKU checkout for a pending online order and redirect the customer to it.
     */
    public function process($transactions)
    {
        $transaction = Transaction::where(DB::raw('md5(id)'), $transactions)->first();

        if (empty($transaction->id)) {
            return redirect()->route('home');
        }

        if ($transaction->status == '1') {
            return redirect()->route('doku_payment_return', ['invoice' => $transaction->transaction_no]);
        }

        if ($transaction->status != '95') {
            return redirect()->route('home');
        }

        $setting = SettingPaymentGateway::get_doku();
        $doku = new DokuService($setting);

        if (empty($setting->id) || $setting->status != '1' || !$doku->isConfigured()) {
            Log::error('DOKU: gateway is switched off or its keys are not filled in (order '.$transaction->transaction_no.')');
            return $this->errorPage($transaction, 'This payment method is currently unavailable. Please choose another payment method.');
        }

        $phone = $this->e164Phone($transaction->country_code, $transaction->phone);
        $email = trim((string) $transaction->email);
        $name = trim((string) $transaction->address_name);

        if ($name === '' || $phone === null || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return $this->errorPage($transaction, 'DOKU needs a valid name, email address and phone number for the order. Please check your delivery address and try again.');
        }

        // DOKU refuses to re-use a checkout id, so every attempt gets its own; the invoice number
        // (the order number) stays the same so notifications can be matched to the order.
        $checkoutId = $transaction->transaction_no.'-'.strtoupper(substr(md5(uniqid('', true)), 0, 6));

        $payload = [
            'id' => $checkoutId,
            'order' => [
                'amount' => round((float) $transaction->grand_total, 2),
                'invoice_number' => $transaction->transaction_no,
                'currency' => 'MYR',
                'expired_at' => gmdate('Y-m-d\TH:i:s\Z', time() + 3600),
            ],
            'checkout_experience' => [
                'language' => 'EN',
                'auto_redirect' => true,
                'callback_url' => $this->returnUrl($transaction),
            ],
            'payment' => ['type' => 'SALE'],
            'customer' => [
                'id' => substr((string) $transaction->user_id, 0, 50),
                'name' => mb_substr($name, 0, 100),
                'email' => $email,
                'phone' => $phone,
            ],
        ];

        $result = $doku->createCheckout($payload);
        $checkoutUrl = $result['data']['payment']['checkout_url'] ?? null;

        if ($result['http'] !== 200 || empty($checkoutUrl)) {
            Log::error('DOKU: create checkout failed for '.$transaction->transaction_no.' - HTTP '.$result['http'].' '.$result['raw']);

            $message = ($result['http'] === 429)
                ? 'The payment service is busy. Please wait a moment and try again.'
                : 'We could not start the payment with DOKU. Please try again, or choose another payment method.';

            return $this->errorPage($transaction, $message);
        }

        $transaction->doku_checkout_id = $checkoutId;
        $transaction->save();

        return redirect()->away($checkoutUrl);
    }

    /**
     * Where DOKU sends the customer back to. Shows paid / failed / still processing.
     */
    public function paymentReturn(Request $request)
    {
        $transaction = Transaction::where('transaction_no', $request->invoice)->first();

        if (empty($transaction->id)) {
            return redirect()->route('home');
        }

        $result = ($transaction->status == '1') ? 'success' : 'pending';

        if ($result === 'pending' && !empty($transaction->doku_checkout_id)) {
            // The notification can be late (or unable to reach a test site), so ask DOKU directly.
            $doku = new DokuService();

            if ($doku->isConfigured()) {
                $status = $doku->retrieveCheckout($transaction->doku_checkout_id);
                $orderStatus = $status['data']['order']['status'] ?? null;
                $paymentStatus = $status['data']['payment']['status'] ?? null;

                if ($orderStatus === 'PAID' || $paymentStatus === 'SUCCESS') {
                    $done = $this->completeTransaction($transaction->id, $status['data']['payment']['channel'] ?? null);
                    $result = ($done === true) ? 'success' : 'pending';
                } elseif ($orderStatus === 'EXPIRED' || in_array($paymentStatus, ['FAILED', 'EXPIRED'], true)) {
                    $result = 'failed';
                }
            }
        }

        return view('frontend.doku_payment_status', compact('result', 'transaction'));
    }

    /**
     * DOKU HTTP notification (server to server). Must answer HTTP 2xx once handled.
     */
    public function notification(Request $request)
    {
        $rawBody = $request->getContent();

        $doku = new DokuService();

        $valid = $doku->verifyNotification(
            (string) $request->header('Client-Id'),
            (string) $request->header('Request-Timestamp'),
            (string) $request->header('Signature'),
            '/'.ltrim($request->getPathInfo(), '/'),
            $rawBody
        );

        if (!$valid) {
            Log::warning('DOKU: notification with an invalid signature was rejected');
            return response()->json(['error' => 'invalid_signature'], 401);
        }

        $data = json_decode($rawBody, true);
        $invoice = $data['order']['invoice_number'] ?? null;
        $status = $data['payment']['status'] ?? null;

        $transaction = !empty($invoice) ? Transaction::where('transaction_no', $invoice)->first() : null;

        if (empty($transaction->id)) {
            Log::warning('DOKU: notification for an unknown order '.$invoice);
            return response()->json(['status' => 'ignored']);
        }

        if ($status === 'SUCCESS') {
            $paid = (float) ($data['order']['amount'] ?? 0);

            if (abs($paid - (float) $transaction->grand_total) > 0.01) {
                Log::error('DOKU: amount mismatch for '.$invoice.' (paid '.$paid.', order '.$transaction->grand_total.') - order NOT marked paid');
                return response()->json(['status' => 'amount_mismatch']);
            }

            $done = $this->completeTransaction($transaction->id, $data['payment']['channel'] ?? null);

            if ($done !== true) {
                Log::error('DOKU: could not complete '.$invoice.': '.$done);
                return response()->json(['error' => 'processing_failed'], 500);
            }
        }

        return response()->json(['status' => 'ok']);
    }

    /**
     * Mark an online order as paid: same steps every other gateway runs when a payment succeeds.
     * Safe to call twice (an order that is already paid is left alone).
     *
     * @return true|string  true when done, otherwise the error message
     */
    protected function completeTransaction($transactionId, $channel = null)
    {
        try {
            DB::beginTransaction();

            $transaction = Transaction::lockForUpdate()->find($transactionId);

            if (empty($transaction->id)) {
                throw new \Exception('Transaction not found');
            }

            if ($transaction->status != '1') {
                $isMember = User::where('code', $transaction->user_id)->first();
                $isAgent = Agent::where('code', $transaction->user_id)->first();
                $get_merchant_register = Agent::where('register_transaction', $transaction->transaction_no)->first();

                if (!empty($get_merchant_register->id)) {
                    $get_merchant_register->status = 1;
                    $get_merchant_register->verify_status = 1;
                    $get_merchant_register->save();

                    $add_affiliates = GlobalController::add_affiliates($get_merchant_register->code, $get_merchant_register->master_id);
                    if ($add_affiliates != 'ok') {
                        throw new \Exception($add_affiliates);
                    }
                }

                $transaction_voucher_assign = GlobalController::transaction_voucher_assign($transaction->id);
                if ($transaction_voucher_assign != 'ok') {
                    throw new \Exception($transaction_voucher_assign);
                }

                if (!empty($isMember->id) || !empty($isAgent->id)) {
                    $upgrade_agent_with_package = GlobalController::upgrade_agent_with_package($transaction->transaction_no);
                    if ($upgrade_agent_with_package != 'ok') {
                        throw new \Exception($upgrade_agent_with_package);
                    }
                }

                if (empty($transaction->commission_disabled)) {
                    $rebate_commission = GlobalController::rebate_commission($transaction->user_id, $transaction->transaction_no);
                    if ($rebate_commission != 'ok') {
                        throw new \Exception($rebate_commission);
                    }

                    $heirarchy_commission = GlobalController::heirarchy_commission($transaction->user_id, $transaction->transaction_no);
                    if ($heirarchy_commission != 'ok') {
                        throw new \Exception($heirarchy_commission);
                    }

                    $override_hierarchy_commission = GlobalController::override_hierarchy_commission($transaction->user_id, $transaction->transaction_no);
                    if ($override_hierarchy_commission != 'ok') {
                        throw new \Exception($override_hierarchy_commission);
                    }
                }

                $purchase_from_customer_deduct_stock_commission = GlobalController::purchase_from_customer_deduct_stock_commission($transaction->transaction_no);
                if ($purchase_from_customer_deduct_stock_commission != 'ok') {
                    throw new \Exception($purchase_from_customer_deduct_stock_commission);
                }

                $transaction->status = 1;
                if (!empty($channel)) {
                    $transaction->online_payment_method = substr($channel, 0, 191);
                }
                $transaction->save();

                GlobalController::send_aisoceo_payment_notification($transaction->transaction_no);
            }

            DB::commit();

            return true;
        } catch (\Throwable $e) {
            DB::rollback();
            Log::error('DOKU: completing order failed - '.$e->getMessage().' @'.$e->getLine());

            return $e->getMessage();
        }
    }

    /**
     * The address DOKU sends the customer back to. DOKU only accepts a public https address.
     */
    protected function returnUrl($transaction)
    {
        $path = '/doku_payment_return?invoice='.rawurlencode($transaction->transaction_no);
        $base = rtrim((string) config('doku.callback_base_url'), '/');

        if ($base !== '') {
            return $base.$path;
        }

        $url = route('doku_payment_return', ['invoice' => $transaction->transaction_no]);
        $host = parse_url($url, PHP_URL_HOST);

        if (strpos($url, 'https://') !== 0 || in_array($host, ['localhost', '127.0.0.1', '::1'], true) || preg_match('/\.(test|local|localhost)$/', (string) $host)) {
            // a local test site: DOKU would refuse this address, so use a placeholder to be able to test the payment
            return 'https://example.com'.$path;
        }

        return $url;
    }

    /**
     * Phone number in the E.164 form DOKU asks for (+60123456789), or null if it can't be made.
     */
    protected function e164Phone($countryCode, $phone)
    {
        $countryCode = preg_replace('/\D/', '', (string) $countryCode);
        $digits = preg_replace('/\D/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if ($countryCode !== '' && strpos($digits, $countryCode) === 0 && strlen($digits) > strlen($countryCode) + 6) {
            $digits = substr($digits, strlen($countryCode));
        }

        $digits = ltrim($digits, '0');
        $number = '+'.($countryCode !== '' ? $countryCode : '60').$digits;

        return preg_match('/^\+[1-9]\d{1,14}$/', $number) ? $number : null;
    }

    protected function errorPage($transaction, $message)
    {
        return view('frontend.doku_payment_status', [
            'result' => 'error',
            'transaction' => $transaction,
            'message' => $message,
        ]);
    }
}
