<?php
/**
 * webview.php
 * Main Flutterwave payment webview - renders payment interface
 * 
 * Place in: movvack.com/assets/libraries/webview/flutterwave/webview.php
 * 
 * Access via: https://movvack.com/assets/libraries/webview/flutterwave/webview.php?order_id=123&amount=100
 */

// Initialize Flutterwave library
require_once __DIR__ . '/index.php';

header('Content-Type: text/html; charset=utf-8');

class FlutterwaveWebview {
    private $config;
    private $logger;
    private $error = null;
    private $order_id = null;
    private $amount = null;
    private $currency = null;
    private $customer_email = null;
    private $customer_name = null;

    public function __construct() {
        $this->config = FlutterwaveConfig::getInstance();
        $this->logger = $GLOBALS['_FLW_LOGGER'] ?? new FlutterwaveLogger($this->config);

        if (!$this->config->isActive()) {
            $this->error = 'Flutterwave payment gateway is not active. Please contact support.';
            $this->logger->error('webview_init', ['reason' => 'gateway_inactive']);
            return;
        }

        $this->parseRequestData();
    }

    private function parseRequestData() {
        // Get parameters from GET or POST
        $this->order_id = $_REQUEST['order_id'] ?? $_REQUEST['iOrderId'] ?? null;
        $this->amount = isset($_REQUEST['amount']) ? (float)$_REQUEST['amount'] : null;
        $this->currency = $_REQUEST['currency'] ?? $_REQUEST['vCurrency'] ?? $this->config->defaultCurrency;
        $this->customer_email = $_REQUEST['email'] ?? $_REQUEST['customer_email'] ?? null;
        $this->customer_name = $_REQUEST['name'] ?? $_REQUEST['customer_name'] ?? null;

        // Validate required fields
        if (!$this->order_id) {
            $this->error = 'Order ID is required';
            $this->logger->error('webview_validation', ['missing' => 'order_id']);
            return;
        }

        if (!$this->amount || $this->amount <= 0) {
            $this->error = 'Valid amount is required';
            $this->logger->error('webview_validation', ['missing' => 'amount']);
            return;
        }

        // Validate amount against limits
        if ($this->amount < $this->config->minTransactionAmount) {
            $this->error = "Minimum amount is {$this->config->minTransactionAmount}";
            $this->logger->error('webview_validation', ['reason' => 'min_amount']);
            return;
        }

        if ($this->amount > $this->config->maxTransactionAmount) {
            $this->error = "Maximum amount is {$this->config->maxTransactionAmount}";
            $this->logger->error('webview_validation', ['reason' => 'max_amount']);
            return;
        }

        $this->logger->info('webview_initialized', [
            'order_id' => $this->order_id,
            'amount' => $this->amount,
            'currency' => $this->currency
        ]);
    }

    public function render() {
        if ($this->error) {
            $this->renderError($this->error);
            return;
        }

        $this->renderPaymentForm();
    }

    private function renderError($message) {
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Error</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f5f5f5; padding: 20px; }
        .container { max-width: 500px; margin: 50px auto; }
        .error-box { 
            background: #fff3cd; 
            border: 1px solid #ffc107; 
            border-radius: 8px; 
            padding: 20px; 
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .error-icon { font-size: 48px; margin-bottom: 10px; }
        .error-title { font-size: 24px; font-weight: bold; color: #856404; margin-bottom: 10px; }
        .error-message { color: #856404; font-size: 14px; line-height: 1.6; }
        .error-actions { margin-top: 20px; }
        .btn { 
            display: inline-block; 
            padding: 12px 24px; 
            margin: 5px; 
            border: none; 
            border-radius: 5px; 
            cursor: pointer; 
            font-size: 14px; 
            text-decoration: none;
        }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #5a6268; }
    </style>
</head>
<body>
    <div class="container">
        <div class="error-box">
            <div class="error-icon">⚠️</div>
            <div class="error-title">Payment Error</div>
            <div class="error-message"><?php echo htmlspecialchars($message); ?></div>
            <div class="error-actions">
                <button class="btn btn-secondary" onclick="history.back()">Go Back</button>
            </div>
        </div>
    </div>
</body>
</html>
        <?php
    }

    private function renderPaymentForm() {
        $tx_ref = 'tx-' . time() . '-' . mt_rand(10000, 99999);
        $publicKey = $this->config->publicKey;
        $currency = strtoupper($this->currency);
        
        ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment - Movvack</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            min-height: 100vh; 
            display: flex; 
            align-items: center; 
            justify-content: center; 
            padding: 20px; 
        }
        .container { width: 100%; max-width: 450px; }
        .card { 
            background: white; 
            border-radius: 12px; 
            box-shadow: 0 10px 40px rgba(0,0,0,0.2); 
            overflow: hidden;
        }
        .card-header { 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            padding: 30px 20px; 
            text-align: center;
        }
        .card-header h1 { font-size: 24px; margin-bottom: 5px; }
        .card-header p { font-size: 13px; opacity: 0.9; }
        .card-body { padding: 30px 20px; }
        .form-group { margin-bottom: 20px; }
        .form-label { 
            display: block; 
            font-weight: 500; 
            margin-bottom: 8px; 
            color: #333; 
            font-size: 14px;
        }
        .form-control { 
            width: 100%; 
            padding: 12px; 
            border: 1px solid #ddd; 
            border-radius: 6px; 
            font-size: 14px; 
            transition: border-color 0.3s;
        }
        .form-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 3px rgba(102,126,234,0.1); }
        .amount-display { 
            background: #f8f9fa; 
            border-radius: 6px; 
            padding: 15px; 
            margin-bottom: 20px; 
            text-align: center;
        }
        .amount-label { color: #666; font-size: 13px; margin-bottom: 5px; }
        .amount-value { 
            font-size: 32px; 
            font-weight: bold; 
            color: #667eea;
            font-family: 'Arial', sans-serif;
        }
        .btn-pay { 
            width: 100%; 
            padding: 14px; 
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); 
            color: white; 
            border: none; 
            border-radius: 6px; 
            font-size: 16px; 
            font-weight: 600; 
            cursor: pointer; 
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn-pay:hover { transform: translateY(-2px); box-shadow: 0 8px 20px rgba(102,126,234,0.3); }
        .btn-pay:active { transform: translateY(0); }
        .btn-pay:disabled { opacity: 0.6; cursor: not-allowed; }
        .loading { display: none; }
        .spinner { 
            border: 3px solid rgba(255,255,255,0.3); 
            border-top-color: white; 
            border-radius: 50%; 
            width: 20px; 
            height: 20px; 
            animation: spin 0.8s linear infinite; 
            display: inline-block; 
            margin-right: 10px; 
            vertical-align: middle;
        }
        @keyframes spin { to { transform: rotate(360deg); } }
        .security-badge { 
            text-align: center; 
            margin-top: 15px; 
            font-size: 12px; 
            color: #999;
        }
        .security-badge svg { width: 16px; height: 16px; display: inline; margin-right: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="card">
            <div class="card-header">
                <h1>💳 Payment</h1>
                <p>Secure payment via Flutterwave</p>
            </div>
            
            <div class="card-body">
                <form id="paymentForm">
                    <!-- Amount Display -->
                    <div class="amount-display">
                        <div class="amount-label">Total Amount</div>
                        <div class="amount-value"><?php echo number_format($this->amount, 2); ?> <?php echo $currency; ?></div>
                    </div>

                    <!-- Customer Email -->
                    <div class="form-group">
                        <label class="form-label">Email Address *</label>
                        <input type="email" class="form-control" id="email" name="email" 
                               value="<?php echo htmlspecialchars($this->customer_email ?? ''); ?>" 
                               required>
                    </div>

                    <!-- Customer Name -->
                    <div class="form-group">
                        <label class="form-label">Full Name *</label>
                        <input type="text" class="form-control" id="name" name="name" 
                               value="<?php echo htmlspecialchars($this->customer_name ?? ''); ?>" 
                               required>
                    </div>

                    <!-- Payment Button -->
                    <button type="button" class="btn-pay" id="payButton" onclick="initiatePayment()">
                        <span id="buttonText">Pay <?php echo number_format($this->amount, 2); ?> <?php echo $currency; ?></span>
                        <span class="loading" id="loadingSpinner"><span class="spinner"></span>Processing...</span>
                    </button>

                    <!-- Security Info -->
                    <div class="security-badge">
                        🔒 Your payment is secure and encrypted
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Flutterwave Script -->
    <script src="https://checkout.flutterwave.com/v3.js"></script>
    
    <script>
        const paymentData = {
            public_key: '<?php echo $publicKey; ?>',
            tx_ref: '<?php echo $tx_ref; ?>',
            amount: <?php echo $this->amount; ?>,
            currency: '<?php echo $currency; ?>',
            customer: {
                email: '<?php echo $this->customer_email ?? ''; ?>',
                name: '<?php echo $this->customer_name ?? ''; ?>',
                phonenumber: document.getElementById('phone')?.value || ''
            },
            customizations: {
                title: 'Movvack Payment',
                description: 'Order #<?php echo $this->order_id; ?>',
                logo: 'https://movvack.com/assets/img/logo.png'
            },
            meta: {
                order_id: '<?php echo $this->order_id; ?>',
                environment: '<?php echo $this->config->environment; ?>'
            }
        };

        function initiatePayment() {
            const email = document.getElementById('email').value.trim();
            const name = document.getElementById('name').value.trim();

            if (!email) {
                alert('Please enter your email address');
                return;
            }

            if (!name) {
                alert('Please enter your full name');
                return;
            }

            // Update payment data
            paymentData.customer.email = email;
            paymentData.customer.name = name;

            // Update button state
            const btn = document.getElementById('payButton');
            const buttonText = document.getElementById('buttonText');
            const loadingSpinner = document.getElementById('loadingSpinner');

            btn.disabled = true;
            buttonText.style.display = 'none';
            loadingSpinner.style.display = 'inline';

            // Initiate Flutterwave payment
            FlutterwaveCheckout({
                ...paymentData,
                onclose: () => {
                    btn.disabled = false;
                    buttonText.style.display = 'inline';
                    loadingSpinner.style.display = 'none';
                    console.log('Payment modal closed');
                },
                callback: (response) => {
                    handlePaymentResponse(response);
                }
            });
        }

        function handlePaymentResponse(response) {
            console.log('Payment response:', response);

            if (response.status === 'successful') {
                // Payment successful
                notifyParent({
                    status: 'success',
                    transaction_id: response.transaction_id,
                    tx_ref: response.tx_ref,
                    amount: response.amount,
                    currency: response.currency,
                    order_id: '<?php echo $this->order_id; ?>'
                });

                // Redirect or close based on context
                if (window.parent !== window) {
                    window.parent.postMessage({
                        type: 'payment_success',
                        data: response
                    }, '*');
                }
            } else {
                alert('Payment failed. Please try again.');
                location.reload();
            }
        }

        function notifyParent(data) {
            // For iframe integration
            if (window.parent !== window) {
                window.parent.postMessage({
                    type: 'payment_complete',
                    ...data
                }, '*');
            }

            // For AJAX callback
            if (window.paymentCallback) {
                window.paymentCallback(data);
            }
        }

        // Handle window messages from parent
        window.addEventListener('message', (event) => {
            if (event.data.type === 'payment_init') {
                Object.assign(paymentData, event.data.payload);
                initiatePayment();
            }
        });
    </script>
</body>
</html>
        <?php
    }
}

// Initialize and render
$webview = new FlutterwaveWebview();
$webview->render();
?>