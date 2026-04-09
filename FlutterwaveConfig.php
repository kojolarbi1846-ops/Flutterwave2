<?php
/**
 * FlutterwaveConfig.php (FIXED VERSION)
 * Loads Flutterwave settings from database with proper error handling
 * 
 * Place in: assets/libraries/webview/flutterwave/FlutterwaveConfig.php
 */

require_once __DIR__ . '/db-connection.php';

class FlutterwaveConfig {
    private static $instance = null;
    private $settings = [];
    private $error = null;
    
    // Configuration properties
    public $environment = 'Test';
    public $publicKey = '';
    public $secretKey = '';
    public $encryptionKey = '';
    public $webhookUrl = '';
    public $webhookSecret = '';
    public $cardEnabled = true;
    public $accountTransferEnabled = true;
    public $mobileMoneyyEnabled = true;
    public $ussdEnabled = false;
    public $africaStaplesEnabled = false;
    public $defaultCurrency = 'GHS';
    public $supportedCurrencies = ['GHS'];
    public $currencyConversionEnabled = false;
    public $minTransactionAmount = 1.00;
    public $maxTransactionAmount = 999999.00;
    public $transferMinBalance = 15.00;
    public $maxTransferAmount = 10000.00;
    public $maxTransferDaily = 50000.00;
    public $transferOtpExpiry = 5;
    public $autoRefundEnabled = true;
    public $refundDays = 3;
    public $refundEmailsEnabled = true;
    public $fraudCheckEnabled = true;
    public $fraudLevel = 'Medium';
    public $apiTimeout = 30;
    public $retryAttempts = 3;
    public $paymentFlow = 'Standard';
    public $loggingEnabled = true;
    public $logSensitiveData = false;
    public $status = 'Inactive';
    public $isConfigured = false;
    public $configVersion = '1.0';
    public $autoSettlementEnabled = false;
    public $settlementFrequency = 'Daily';
    public $paymentMode = 'Card';
    public $paymentMethod = 'Flutterwave';
    public $restrictToWallet = false;
    public $extraMoneyMethod = 'Cash';

    private function __construct() {
        $this->load();
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function refresh() {
        self::$instance = null;
        return self::getInstance();
    }

    private function load() {
        try {
            $this->settings = $this->fetchFromDatabase();
            $this->mapProperties();
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            error_log('[FlutterwaveConfig] Load error: ' . $this->error);
            // Continue with defaults
        }
    }

    private function fetchFromDatabase() {
        $map = [];

        try {
            // Get database instance
            $db = $GLOBALS['_FLW_DB'] ?? FlutterwaveDB::getInstance();

            if (!$db->isConnected()) {
                throw new Exception('Database connection not available');
            }

            $conn = $db->getConnection();
            
            // Query configuration settings
            $query = "SELECT `vName`, `vValue` 
                     FROM `configurations_payment` 
                     WHERE `eStatus` = 'Active'
                     LIMIT 1000";

            $result = $conn->query($query);

            if (!$result) {
                throw new Exception('Query failed: ' . $conn->error);
            }

            $count = 0;
            while ($row = $result->fetch_assoc()) {
                $map[$row['vName']] = $row['vValue'];
                $count++;
            }

            error_log("[FlutterwaveConfig] Loaded $count configuration settings");

        } catch (Exception $e) {
            error_log('[FlutterwaveConfig] Database error: ' . $e->getMessage());
            throw $e;
        }

        return $map;
    }

    private function mapProperties() {
        $s = $this->settings;

        // Environment (CRITICAL)
        $this->environment = $s['SYSTEM_PAYMENT_ENVIRONMENT'] ?? 'Test';
        $isLive = ($this->environment === 'Live');

        // API Keys
        $this->publicKey = $isLive
            ? ($s['FLUTTERWAVE_PUBLIC_KEY_LIVE'] ?? '')
            : ($s['FLUTTERWAVE_PUBLIC_KEY_SANDBOX'] ?? '');

        $this->secretKey = $isLive
            ? ($s['FLUTTERWAVE_SECRET_KEY_LIVE'] ?? '')
            : ($s['FLUTTERWAVE_SECRET_KEY_SANDBOX'] ?? '');

        $this->encryptionKey = $isLive
            ? ($s['FLUTTERWAVE_ENCRYPTION_KEY_LIVE'] ?? '')
            : ($s['FLUTTERWAVE_ENCRYPTION_KEY_SANDBOX'] ?? '');

        // Webhook
        $this->webhookUrl = $s['FLUTTERWAVE_WEBHOOK_URL'] ?? '';
        $this->webhookSecret = $s['FLUTTERWAVE_WEBHOOK_SECRET'] ?? '';

        // Payment Methods
        $this->cardEnabled = $this->toBool($s['FLUTTERWAVE_CARD_ENABLED'] ?? 'Yes');
        $this->accountTransferEnabled = $this->toBool($s['FLUTTERWAVE_ACCOUNT_TRANSFER_ENABLED'] ?? 'Yes');
        $this->mobileMoneyyEnabled = $this->toBool($s['FLUTTERWAVE_MOBILE_MONEY_ENABLED'] ?? 'Yes');
        $this->ussdEnabled = $this->toBool($s['FLUTTERWAVE_USSD_ENABLED'] ?? 'No');
        $this->africaStaplesEnabled = $this->toBool($s['FLUTTERWAVE_AFRICA_STAPLES_ENABLED'] ?? 'No');

        // Currency
        $this->defaultCurrency = $s['FLUTTERWAVE_DEFAULT_CURRENCY'] ?? 'USD';
        $this->supportedCurrencies = array_map('trim', 
            explode(',', $s['FLUTTERWAVE_CURRENCIES'] ?? 'USD')
        );
        $this->currencyConversionEnabled = $this->toBool($s['FLUTTERWAVE_CURRENCY_CONVERSION_ENABLED'] ?? 'No');

        // Limits
        $this->minTransactionAmount = (float)($s['FLUTTERWAVE_MIN_AMOUNT'] ?? 1.00);
        $this->maxTransactionAmount = (float)($s['FLUTTERWAVE_MAX_AMOUNT'] ?? 999999.00);

        // Transfer Limits
        $this->transferMinBalance = (float)($s['FLUTTERWAVE_TRANSFER_MIN_BALANCE'] ?? 15.00);
        $this->maxTransferAmount = (float)($s['FLUTTERWAVE_MAX_TRANSFER_AMOUNT'] ?? 10000.00);
        $this->maxTransferDaily = (float)($s['FLUTTERWAVE_MAX_TRANSFER_DAILY'] ?? 50000.00);
        $this->transferOtpExpiry = (int)($s['FLUTTERWAVE_TRANSFER_OTP_EXPIRY'] ?? 5);

        // Refunds
        $this->autoRefundEnabled = $this->toBool($s['FLUTTERWAVE_AUTO_REFUND_ENABLED'] ?? 'Yes');
        $this->refundDays = (int)($s['FLUTTERWAVE_REFUND_DAYS'] ?? 3);
        $this->refundEmailsEnabled = $this->toBool($s['FLUTTERWAVE_REFUND_EMAILS_ENABLED'] ?? 'Yes');

        // Fraud
        $this->fraudCheckEnabled = $this->toBool($s['FLUTTERWAVE_FRAUD_CHECK_ENABLED'] ?? 'Yes');
        $this->fraudLevel = $s['FLUTTERWAVE_FRAUD_LEVEL'] ?? 'Medium';

        // Advanced
        $this->apiTimeout = (int)($s['FLUTTERWAVE_API_TIMEOUT'] ?? 30);
        $this->retryAttempts = (int)($s['FLUTTERWAVE_RETRY_ATTEMPTS'] ?? 3);
        $this->paymentFlow = $s['SYSTEM_PAYMENT_FLOW'] ?? 'Standard';
        $this->loggingEnabled = $this->toBool($s['FLUTTERWAVE_LOGGING_ENABLED'] ?? 'Yes');
        $this->logSensitiveData = $this->toBool($s['FLUTTERWAVE_LOG_SENSITIVE_DATA'] ?? 'No');

        // Status (CRITICAL)
        $this->status = $s['FLUTTERWAVE_STATUS'] ?? 'Inactive';
        $this->isConfigured = $this->toBool($s['FLUTTERWAVE_CONFIGURED'] ?? 'No');
        $this->configVersion = $s['FLUTTERWAVE_CONFIG_VERSION'] ?? '1.0';

        // Settlement
        $this->autoSettlementEnabled = $this->toBool($s['FLUTTERWAVE_AUTO_SETTLEMENT_ENABLED'] ?? 'No');
        $this->settlementFrequency = $s['FLUTTERWAVE_SETTLEMENT_FREQUENCY'] ?? 'Daily';

        // Misc
        $this->paymentMode = $s['APP_PAYMENT_MODE'] ?? 'Card';
        $this->paymentMethod = $s['APP_PAYMENT_METHOD'] ?? 'Flutterwave';
        $this->restrictToWallet = $this->toBool($s['PAYMENT_MODE_RESTRICT_TO_WALLET'] ?? 'No');
        $this->extraMoneyMethod = $s['EXTRA_MONEY_CASH_OR_OUTSTANDING'] ?? 'Cash';
    }

    public function get($key, $default = '') {
        return $this->settings[$key] ?? $default;
    }

    public function isActive() {
        $isActive = $this->status === 'Active'
            && !empty($this->secretKey)
            && !empty($this->publicKey);

        if (!$isActive) {
            error_log('[FlutterwaveConfig] Gateway inactive - Status: ' . $this->status . 
                     ', HasPublicKey: ' . (!empty($this->publicKey) ? 'Yes' : 'No') .
                     ', HasSecretKey: ' . (!empty($this->secretKey) ? 'Yes' : 'No'));
        }

        return $isActive;
    }

    public function envLabel() {
        return $this->environment;
    }

    public function enabledPaymentOptions() {
        $options = [];
        if ($this->cardEnabled) $options[] = 'card';
        if ($this->accountTransferEnabled) $options[] = 'account';
        if ($this->mobileMoneyyEnabled) $options[] = 'mobilemoney';
        if ($this->ussdEnabled) $options[] = 'ussd';
        return implode(',', $options) ?: 'card';
    }

    public function getError() {
        return $this->error;
    }

    private function toBool($value) {
        return strtolower(trim($value)) === 'yes';
    }
}
?>