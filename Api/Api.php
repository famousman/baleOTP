<?php
/**
 * Bale.ai Bot V2 Class .
 *
 * @author1 Saeb Khanzadeh <saeb.bnam@gmail.com>
 * first editation: 2019/07/15
 * second editation: 2019/09/01
 * third editation: 2019/10/09
 * fourth editaton: 2022/12/10
 */
class balebot{
    private $client_id;
    private $client_secret;
    private $access_token;

    /**
     * @param $data['client_id', 'client_secret', 'phone', 'otpnumber']
     */
    public function __construct($data = ['client_id', 'client_secret'])
    {
        // بررسی وجود کلیه فیلدهای ضروری
        $required_fields = ['client_id', 'client_secret'];

        foreach ($required_fields as $field) {
            if (!isset($data[$field]) || empty(trim($data[$field]))) {
                throw new InvalidArgumentException("{$field} is required and cannot be empty");
            }
        }

        // صحت‌سنجی client_id و client_secret (حداقل طول)
        if (strlen($data['client_id']) < 10) {
            throw new InvalidArgumentException('client_id must be at least 10 characters long');
        }

        if (strlen($data['client_secret']) < 10) {
            throw new InvalidArgumentException('client_secret must be at least 10 characters long');
        }

        $this->client_id = trim($data["client_id"]);
        $this->client_secret = trim($data["client_secret"]);
        $this->phone = trim($data["phone"]);
        $this->otpnumber = trim($data["otpnumber"]);

        $result=$this->getAuthToken($this->client_id,$this->client_secret);
        $this->access_token=$result["data"]["access_token"];
    }
    public function getAuthToken($client_id, $client_secret, $scope = 'read') {
        $url = "https://safir.bale.ai/api/v2/auth/token";

        $data = [
            'grant_type' => 'client_credentials',
            'client_secret' => $client_secret,
            'scope' => $scope,
            'client_id' => $client_id
        ];

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded'
            ],
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);

        curl_close($ch);

        if ($error) {
            return ['error' => true, 'message' => $error];
        }

        $result = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return ['error' => true, 'message' => 'خطا در پردازش JSON پاسخ'];
        }

        return [
            'error' => false,
            'http_code' => $http_code,
            'data' => $result
        ];
    }

    public function sendOtp($phone, $otp, $options = [])
    {
        // صحت‌سنجی فرمت شماره تلفن (شروع با 98)
        if (!preg_match('/^98\d{10}$/', $phone)) {
            throw new InvalidArgumentException('Phone number must start with 98 and be 12 digits long');
        }
        // صحت‌سنجی OTP (عدد 6 رقمی)
        if (!preg_match('/^\d{4,}$/', $otp)) {
            throw new InvalidArgumentException('OTP must be a 4-digit number');
        }


        $url = "https://safir.bale.ai/api/v2/send_otp";

        // داده‌های اصلی
        $data = [
            'phone' => $phone,
            'otp' => $otp
        ];

        var_dump($data);
        $ch = curl_init();

        $curl_options = [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->access_token,
                'Content-Type: application/json',
                'Accept: application/json',
                'User-Agent: PHP-Client/1.0'
            ],
            CURLOPT_TIMEOUT => isset($options['timeout']) ? $options['timeout'] : 30,
            CURLOPT_SSL_VERIFYPEER => isset($options['verify_ssl']) ? $options['verify_ssl'] : false
        ];

        curl_setopt_array($ch, $curl_options);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        $curl_info = curl_getinfo($ch);

        curl_close($ch);

        // ساختار نتیجه
        $result = [
            'success' => false,
            'http_code' => $http_code,
            'error' => null,
            'data' => null,
            'response_time' => $curl_info['total_time'] ?? 0,
            'request_info' => [
                'url' => $url,
                'method' => 'POST',
                'headers' => $curl_options[CURLOPT_HTTPHEADER]
            ]
        ];
        var_dump($response);
        if ($error) {
            $result['error'] = [
                'type' => 'curl_error',
                'message' => $error
            ];
            return $result;
        }

        // پردازش پاسخ JSON
        $response_data = json_decode($response, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $result['error'] = [
                'type' => 'json_parse_error',
                'message' => 'خطا در پردازش JSON پاسخ: ' . json_last_error_msg(),
                'raw_response' => $response
            ];
            return $result;
        }

        // بررسی موفقیت آمیز بودن
        if ($http_code >= 200 && $http_code < 300) {
            $result['success'] = true;
            $result['data'] = $response_data;
        } else {
            $result['error'] = [
                'type' => 'api_error',
                'message' => $response_data['message'] ?? 'خطای ناشناخته از سرور',
                'code' => $response_data['code'] ?? null,
                'details' => $response_data
            ];
            $result['data'] = $response_data;
        }

        return $result;
    }
}
?>
