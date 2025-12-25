<?php

/**
 * Gateway class
 */
class Payment4
{
	/**
	 * Api base url.
	 *
	 * @var string
	 */
	protected static $api_base_url = "https://service.payment4.com/api/v1";

	/**
	 * Module meta data.
	 *
	 * @return string
	 */
	public static function meta_data()
	{
		return array(
			'DisplayName' => 'Payment4 Payment Gateway',
			'APIVersion' => '1.2',
			'DisableLocalCreditCardInput' => true,
			'TokenisedStorage' => false,
		);
	}

	/**
	 * Payment4 setting.
	 *
	 * @return string
	 */
	public static function config()
	{
		return array(
			"FriendlyName" => array(
				"Type" => "System",
				"Value" => Payment4Helper::lang("Payment4 Gateway"),
			),
			"sandbox" => array(
				"FriendlyName" => Payment4Helper::lang("Sandbox"),
				"Type" => "yesno",
				"Description" => Payment4Helper::lang("Check this box to enable sandbox mode."),
			),
			"description" => array(
				"FriendlyName" => Payment4Helper::lang("Description"),
				"Type" => "textarea",
				"Rows" => "3",
				"Cols" => "40",
				"Default" => Payment4Helper::lang("Accepting Crypto Payments."),
				"Description" => Payment4Helper::lang("Enter the description for the gateway."),
			),
			"api_key" => array(
				"FriendlyName" => Payment4Helper::lang("API Key"),
				"Type" => "text",
				"Size" => "50",
				"Default" => "",
				"Description" => Payment4Helper::lang("Enter your Payment4 API key."),
			),
			"success_message" => array(
				"FriendlyName" => Payment4Helper::lang("Success Payment Message"),
				"Type" => "textarea",
				"Rows" => "5",
				"Cols" => "40",
				"Default" => Payment4Helper::lang("Payment successful!"),
				"Description" => Payment4Helper::lang("Enter the success payment message."),
			),
			"failed_message" => array(
				"FriendlyName" => Payment4Helper::lang("Failed Payment Message"),
				"Type" => "textarea",
				"Rows" => "5",
				"Cols" => "40",
				"Default" => Payment4Helper::lang("Payment failed."),
				"Description" => Payment4Helper::lang("Enter the failed payment message."),
			),
			"acceptable_message" => array(
				"FriendlyName" => Payment4Helper::lang("Acceptable Payment Message"),
				"Type" => "textarea",
				"Rows" => "5",
				"Cols" => "40",
				"Default" => Payment4Helper::lang("Payment is acceptable."),
				"Description" => Payment4Helper::lang("Enter the acceptable payment message."),
			),
			"mismatched_message" => array(
				"FriendlyName" => Payment4Helper::lang("Mismatched Payment Message"),
				"Type" => "textarea",
				"Rows" => "5",
				"Cols" => "40",
				"Default" => Payment4Helper::lang("Payment mismatched."),
				"Description" => Payment4Helper::lang("Enter the mismatched payment message."),
			),
		);
	}

	/**
	 * Get currency.
	 *
	 * @return string
	 */
	private static function get_currency($params)
	{
		$currency =  isset($params["currency"]) ? $params["currency"] : self::get("currency", "USD");

		$irt = ['irt', 'toman', 'tomaan', 'iran toman', 'iranian toman', 'تومان', 'تومان ایران'];
		if (in_array(strtolower($currency), $irt)) {
			$currency = 'IRT';
		}

		$irr = ['irr', 'rial', 'iran rial', 'iranian rial', 'ریال', 'ریال ایران'];
		if (in_array(strtolower($currency), $irr)) {
			$currency = 'IRR';
		}

		return $currency;
	}

	/**
	 * Get callback url.
	 *
	 * @return string
	 */
	private static function get_callback_url($params)
	{
		$invoice_id = $params['invoiceid'];
		return [
			"url" => $params["systemurl"] . 'modules/gateways/callback/payment4.php',
			"params" => ["action" => "callback", "invoice_id" => $invoice_id, "amount" => $params["amount"], "currency" => $params["currency"]],
		];
	}

	/**
	 * Get webhook url.
	 *
	 * @return string
	 */
	private static function get_webhook_url($params)
	{
		$invoice_id = $params['invoiceid'];
		return [
			"url" => $params["systemurl"] . 'modules/gateways/callback/payment4.php',
			"params" => ["action" => "webhook", "invoice_id" => $invoice_id, "amount" => $params["amount"], "currency" => $params["currency"]],
		];
	}

	/**
	 * Get language.
	 *
	 * @return string
	 */
	private static function get_language($params = [])
	{
		$language = "EN";


		$default_language = \WHMCS\Config\Setting::getValue('Language');
		$user_language = isset($_SESSION['Language']) ? $_SESSION['Language'] : $default_language;

		$iso = [
			"english" => "EN",
			"farsi" => "FA",
			"france" => "FR",
			"spain" => "ES",
			"turkey" => "TR",
			"arabic" => "AR",
		];

		$current_lang = isset($iso[$user_language]) ? $iso[$user_language] : "EN";

		$response = file_get_contents("https://storage.payment4.com/wp/languages.json");

		$data = json_decode($response, true);
		if (is_array($data) && count($data) > 1) {
			if (in_array($current_lang, $data))
				$language = $current_lang;
		}


		return $language;
	}

	/**
	 * Create payment.
	 *
	 * @return string
	 */
	public static function create($params)
	{
		$connect = (int)self::post("payment4", 0);
		$message = self::get("message", "");
		//connect after submit form
		if ($connect === 1) {
			$sandbox = $params['sandbox'] === "on" ? true : false;
			$currency = self::get_currency($params);
			$amount = (float)$params["amount"];
			$callback = self::get_callback_url($params);
			$webhook = self::get_webhook_url($params);

			if ($currency === "IRR") {
				$amount = $amount / 10;
				$currency = "IRT";
			}

			$data = array(
				"api_key" => $params['api_key'],
				"sandBox" => $sandbox,
				"currency" => $currency,
				"amount" => $amount,
				"callbackUrl" => $callback["url"],
				"callbackParams" => $callback["params"],
				"webhookUrl" =>  $webhook["url"],
				"webhookParams" =>  $webhook["params"],
				"language" => self::get_language($params),
			);


			$response = self::request("/payment", $data, "POST");

			if (isset($response["paymentUrl"])) {

				//log
				self::log(null, ["uid" => $response["paymentUid"], "url" => $response["paymentUrl"]], $params);

				header('Location: ' . $response['paymentUrl']);
				exit();
			}

			$message = isset($response["message"]) ? $response["message"] : "Error connecting to the payment gateway.";
		}

		//show form
		$form = "<p>$message</p>";
		$form .= '<form method="post">';
		$form .= '<input type="hidden" name="payment4" value="1" />';
		$form .= '<input type="submit" value="' . $params["langpaynow"] . '" />';
		$form .= '</form>';

		return $form;
	}

	/**
	 * Verify payment.
	 *
	 * @return string
	 */
	public static function verify($params)
	{
		$transaction_id = self::get("paymentUid");
		$invoice_id = self::get("invoice_id");


		$invoice_id = checkCbInvoiceID($invoice_id, $params['name']);


		$message  = '';
		$status = false;
		$payment_status = '';
		$amountDifference = '0';


		if (!empty($invoice_id)) {
			if (!empty($transaction_id)) {

				$sandbox = $params['sandbox'] === "on" ? true : false;
				$currency = self::get_currency($params);
				$amount = self::get("amount");

				if ($currency === "IRR") {
					$amount = $amount / 10;
					$currency = "IRT";
				}

				$data = array(
					"api_key" => $params["api_key"],
					"sandBox" => $sandbox,
					"paymentUid" => $transaction_id,
					"amount" => $amount,
					"currency" => $currency,
				);


				$response = self::request("/payment/verify", $data, "PUT");

				$amountDifference = isset($response["amountDifference"]) ? $response["amountDifference"] : "";

				if (isset($response["message"]))
					$message = $response["message"];

				if (isset($response["verified"])) {
					$payment_status = isset($response["paymentStatus"]) ? strtolower($response["paymentStatus"]) : 'failed';

					if ($response["verified"]) {
						$status = true;
						if (empty($message))
							$message = $payment_status === "acceptable" ?  $params["acceptable_message"] : $params["success_message"];
					} else {
						if (empty($message))
							$message = $payment_status === "mismatched" ?  $params["mismatched_message"] :  $params["failed_message"];
					}
				}
			} else {
				$message = Payment4Helper::lang("Payment ID not found.");
			}
		} else {
			$message = Payment4Helper::lang("Invoice ID not found.");
		}


	if ($status) {
		// Check if transaction has already been processed to prevent double spending
		checkCbTransID($transaction_id);
		
		addInvoicePayment($invoice_id, $transaction_id, $amount, "", $params["name"]);
		self::log(true, ["message" => $message, "uid" => $transaction_id, "status" => $payment_status, "amountDifference" => $amountDifference], $params);
	} else {
			$message = !empty($message) ? $message : Payment4Helper::lang('An error occurred during payment.');
			self::log(false, ["message" => $message, "uid" => $transaction_id, "status" => $payment_status, "amountDifference" => $amountDifference], $params);
		}

		$return_url = $params["systemurl"] . "viewinvoice.php?id={$invoice_id}&message=" . $message;
		header('Location: ' .  $return_url);
		exit();
	}

	/**
	 * Send request.
	 *
	 * @return array
	 */
	private static function request($endpoint, $data, $method = "POST")
	{
		$api_key = $data["api_key"];
		unset($data["api_key"]);

		$data = json_encode($data);

		$url = self::$api_base_url . $endpoint;

		$ch = curl_init($url);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_HTTPHEADER, array(
			'Content-Type: application/json',
			'x-api-key: ' . $api_key,
		));

		$response = curl_exec($ch);
		$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);

		$body = json_decode($response, true);
		return $body;
	}

	/**
	 * log messages.
	 *
	 * @return string
	 */
	private static function log($status, $data, $params = [])
	{
		$status_text = "Null";
		if ($stats !== null)
			$status_text = $status ? "Success" : "Failure";

		logTransaction($params['name'], $data, $status_text);
	}

	/**
	 * $_GET.
	 *
	 * @return string
	 */
	private static function get($name, $default = '')
	{
		return !empty($_GET[$name]) ? $_GET[$name] : $default;
	}

	/**
	 * $_POST.
	 *
	 * @return string
	 */
	private static function post($name, $default = '')
	{
		return !empty($_POST[$name]) ? $_POST[$name] : $default;
	}
}
