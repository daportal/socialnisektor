<?php

namespace App\Models;

use Nette\SmartObject;

final class ThePay
{
    use SmartObject;

    /** @var Settings */
    private $settings;

    /** @var \TpMerchantConfig */
    private $config;

    public function __construct(Settings $settings)
    {
        $this->config = new \TpMerchantConfig();
        $this->config->merchantId = $settings['thePayMerchantId'];
        $this->config->accountId = $settings['thePayAccountId'];
        $this->config->password = $settings['thePayPassword'];
        $this->config->gateUrl = $settings['thePayGateUrl'];
    }

    /**
     * @param int $user_id
     * @param string $email
     * @param float $price
     * @return \TpPayment
     * @throws \TpInvalidParameterException
     */
    public function createPayment(int $user_id, string $email, float $price) : \TpPayment
    {
        $payment = new \TpPayment($this->config);

        $payment->setValue($price);
        $payment->setCustomerEmail($email);
        $payment->setCurrency('CZK');
        $payment->setDescription($this->settings['websiteName']);
        $payment->setMerchantData($user_id);
        $payment->setReturnUrl($this->settings['websiteUrl'] . '/webhooks/payment');

        return $payment;
    }

    public function process()
    {

    }

    /**
     * @param \TpPayment $payment
     * @return string
     */
    public function render(\TpPayment $payment) : string
    {
        $helper = new \TpDivMerchantHelper($payment);

        return $helper->render();
    }

}