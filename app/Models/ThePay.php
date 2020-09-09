<?php

namespace App\Models;

use Nette\Database\Context;
use Nette\Database\Table\ActiveRow;
use Nette\Database\UniqueConstraintViolationException;
use Nette\SmartObject;
use Nette\Utils\DateTime;

final class ThePay
{
    use SmartObject;

    /** @var Settings */
    private $settings;

    /** @var \TpMerchantConfig */
    private $config;

    /** @var Context */
    private $database;

    const PLAN_1 = 1250;
    const PLAN_2 = 4999;

    public function __construct(Settings $settings, Context $database)
    {
        $this->config = new \TpMerchantConfig();
        $this->config->merchantId = $settings['thePayMerchantId'];
        $this->config->accountId = $settings['thePayAccountId'];
        $this->config->password = $settings['thePayPassword'];
        $this->config->gateUrl = $settings['thePayGateUrl'];

        $this->settings = $settings;
        $this->database = $database;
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
        $payment->setReturnUrl($this->settings['websiteUrl'] . '/sign/payment');

        return $payment;
    }

    /**
     * @param array $payload
     * @return bool
     * @throws PaymentResultException
     * @throws \TpInvalidSignatureException
     * @throws \TpMissingParameterException
     */
    public function process(array $payload) : bool
    {
        $stateCheck = new \TpReturnedPayment($this->config, $payload);

        if ($stateCheck->verifySignature()) {
            switch ($stateCheck->getStatus()) {
                case \TpReturnedPayment::STATUS_OK:
                case \TpReturnedPayment::STATUS_CARD_DEPOSIT:
                    try {
                        $this->database->table('invoices')->insert([
                            'user_id' => $stateCheck->getMerchantData(),
                            'created' => new DateTime(),
                            'plan' => $stateCheck->getValue() == self::PLAN_1 ? 1 : 2,
                            'price' => $stateCheck->getValue(),
                            'payment_id' => $stateCheck->getPaymentId()
                        ]);

                        $expiration = new DateTime();
                        $expiration->add(new \DateInterval('P14D'));

                        $this->database->table('users')->get($stateCheck->getMerchantData())->update([
                            'paid' => $stateCheck->getValue() == self::PLAN_1 ? 1 : 2,
                            'expiration' => $expiration
                        ]);
                    } catch (UniqueConstraintViolationException $ex) {

                    }

                    return true;
                    break;
                case \TpReturnedPayment::STATUS_UNDERPAID:
                    throw new PaymentResultException('Zaplacená částka je nižší, než předepsaná platba.');
                    break;
                case \TpReturnedPayment::STATUS_ERROR:
                case \TpReturnedPayment::STATUS_CANCELED:
                    throw new PaymentResultException('Platba neproběhla v pořádku, zkuste to prosím znovu, případně kontaktujte podporu.');
                    break;
                case \TpReturnedPayment::STATUS_WAITING:
                    throw new PaymentResultException('Platba čeká na zpracování, pokud chcete aktivovat služby bez čekání, prosím kontaktujte podporu s potvrzením o zaplacení.');
                    break;
            }
        }

        return false;
    }

    /**
     * @param int $user_id
     * @return array
     */
    public function getInvoices(int $user_id) : array
    {
        return $this->database->table('invoices')->where('user_id', $user_id)->order('created DESC')->fetchAll();
    }

    /**
     * @param int $id
     * @return ActiveRow|null
     */
    public function getInvoice(int $id) : ?ActiveRow
    {
        return $this->database->table('invoices')->get($id);
    }

    /**
     * @param \TpPayment $payment
     * @return string
     */
    public function render(\TpPayment $payment) : string
    {
        $helper = new \TpDivMerchantHelper($payment);
        $helper->disableButtonCss();
        return $helper->render();
    }

}