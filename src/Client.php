<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\CurlTransport;
use NoCustPay\Http\Requester;
use NoCustPay\Http\Transport;
use NoCustPay\Service\BillingService;
use NoCustPay\Service\BrandingService;
use NoCustPay\Service\CheckoutSessionService;
use NoCustPay\Service\CustomerService;
use NoCustPay\Service\InvoiceService;
use NoCustPay\Service\PaymentService;
use NoCustPay\Service\ReportService;
use NoCustPay\Service\WalletService;
use NoCustPay\Service\WebhookSecretService;

final class Client
{
    public const VERSION = '1.0.0';
    public const DEFAULT_BASE_URL = 'https://api.nocustpay.com/v1';

    public CheckoutSessionService $checkoutSessions;

    public PaymentService $payments;

    public InvoiceService $invoices;

    public CustomerService $customers;

    public WalletService $wallets;

    public BrandingService $branding;

    public WebhookSecretService $webhookSecret;

    public ReportService $reports;

    public BillingService $billing;

    public function __construct(string $apiKey, string $baseUrl = self::DEFAULT_BASE_URL, ?Transport $transport = null)
    {
        $requester = new Requester($apiKey, $baseUrl, $transport ?? new CurlTransport());

        $this->checkoutSessions = new CheckoutSessionService($requester);
        $this->payments = new PaymentService($requester);
        $this->invoices = new InvoiceService($requester);
        $this->customers = new CustomerService($requester);
        $this->wallets = new WalletService($requester);
        $this->branding = new BrandingService($requester);
        $this->webhookSecret = new WebhookSecretService($requester);
        $this->reports = new ReportService($requester);
        $this->billing = new BillingService($requester);
    }
}
