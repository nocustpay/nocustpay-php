<?php

declare(strict_types=1);

namespace NoCustPay;

use NoCustPay\Http\CurlTransport;
use NoCustPay\Http\Requester;
use NoCustPay\Http\Transport;
use NoCustPay\Service\BillingService;
use NoCustPay\Service\AppearanceService;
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
    private const LIVE_URL = 'https://api.nocustpay.com/v1';
    private const SANDBOX_URL = 'https://sandbox-api.nocustpay.com/v1';

    private string $apiKey;

    private bool $sandbox;

    public CheckoutSessionService $checkoutSessions;

    public PaymentService $payments;

    public InvoiceService $invoices;

    public CustomerService $customers;

    public WalletService $wallets;

    public BrandingService $branding;

    public AppearanceService $appearance;

    public WebhookSecretService $webhookSecret;

    public ReportService $reports;

    public BillingService $billing;

    private function __construct(string $apiKey, bool $sandbox, Transport $transport)
    {
        $this->apiKey = $apiKey;
        $this->sandbox = $sandbox;
        $requester = new Requester($apiKey, $sandbox ? self::SANDBOX_URL : self::LIVE_URL, $transport);

        $this->checkoutSessions = new CheckoutSessionService($requester);
        $this->payments = new PaymentService($requester);
        $this->invoices = new InvoiceService($requester);
        $this->customers = new CustomerService($requester);
        $this->wallets = new WalletService($requester);
        $this->branding = new BrandingService($requester);
        $this->appearance = new AppearanceService($requester);
        $this->webhookSecret = new WebhookSecretService($requester);
        $this->reports = new ReportService($requester);
        $this->billing = new BillingService($requester);
    }

    public static function make(string $apiKey, bool $sandbox = false): self
    {
        return new self($apiKey, $sandbox, new CurlTransport());
    }

    public function withTransport(Transport $transport): self
    {
        return new self($this->apiKey, $this->sandbox, $transport);
    }
}
