<?php
// api/slip_validator.php

class SlipValidator {
    // API Keys (Configure your real keys here)
    private const SLIPOK_API_KEY = 'SLIPOK7IK09T0'; 
    private const EASYSLIP_API_KEY = '';

    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    /**
     * Main validation entry point
     * @param string $filePath Absolute path to the uploaded slip image
     * @param float $expectedAmount The total price of the order
     * @return array Array containing success boolean, message, and transaction details
     */
    public function validate($filePath, $expectedAmount) {
        // 1. Check if we should run in simulation mode
        if (empty(self::SLIPOK_API_KEY) && empty(self::EASYSLIP_API_KEY)) {
            return $this->runSimulation($filePath, $expectedAmount);
        }

        // 2. Run real API validation (using SlipOK by default)
        if (!empty(self::SLIPOK_API_KEY)) {
            return $this->validateSlipOK($filePath, $expectedAmount);
        }

        // 3. Fallback to EasySlip if set
        return $this->validateEasySlip($filePath, $expectedAmount);
    }

    /**
     * Simulation mode to test the system without active API keys
     */
    private function runSimulation($filePath, $expectedAmount) {
        $fileName = strtolower(basename($filePath));

        // If the filename contains "fail", simulate a verification failure
        if (strpos($fileName, 'fail') !== false) {
            return [
                'success' => false,
                'message' => 'ตรวจสอบสลิปไม่ผ่าน: ยอดเงินหรือข้อมูลไม่สอดคล้องกับใบสั่งซื้อ (จำลองข้อมูล)',
                'data' => [
                    'trans_ref' => null,
                    'payer_name' => null,
                    'amount' => 0.00,
                    'auto_verify_status' => 'failed'
                ]
            ];
        }

        // Otherwise, simulate a successful scan
        // Generate a random transaction reference starting with year-month-day
        $transRef = date('Ymd') . str_pad(rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT);
        
        return [
            'success' => true,
            'message' => 'ตรวจสอบสลิปสำเร็จผ่านระบบอัตโนมัติ (จำลองข้อมูล)',
            'data' => [
                'trans_ref' => $transRef,
                'payer_name' => 'นายสมชาย ใจดี (จำลอง)',
                'amount' => $expectedAmount,
                'auto_verify_status' => 'verified'
            ]
        ];
    }

    /**
     * Validate using SlipOK API (V2 detect endpoint)
     */
    private function validateSlipOK($filePath, $expectedAmount) {
        if (!function_exists('curl_file_create')) {
            return [
                'success' => false,
                'message' => 'cURL file create extension is missing on server.',
                'data' => null
            ];
        }

        $url = 'https://api.slipok.com/api/line/apikey/68533';
        
        $curl = curl_init();
        $cfile = curl_file_create($filePath);

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => [
                'files' => $cfile
            ],
            CURLOPT_HTTPHEADER => [
                'x-authorization: ' . self::SLIPOK_API_KEY
            ],
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            return [
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการเชื่อมต่อ SlipOK API: ' . $err,
                'data' => null
            ];
        }

        $result = json_decode($response, true);
        
        if (!isset($result['success']) || !$result['success']) {
            $msg = $result['message'] ?? 'รูปภาพสลิปไม่สามารถสแกนได้';
            return [
                'success' => false,
                'message' => 'SlipOK: ' . $msg,
                'data' => null
            ];
        }

        $data = $result['data'];
        $transRef = $data['transRef'] ?? '';
        $amount = isset($data['amount']) ? (float)$data['amount'] : 0.00;
        
        // Extract sender name
        $senderName = 'ไม่ทราบชื่อ';
        if (isset($data['sender']['displayName'])) {
            $senderName = $data['sender']['displayName'];
        } elseif (isset($data['sender']['name'])) {
            $senderName = $data['sender']['name'];
        }

        return $this->runVerificationRules($transRef, $amount, $senderName, $expectedAmount);
    }

    /**
     * Validate using EasySlip API
     */
    private function validateEasySlip($filePath, $expectedAmount) {
        if (!function_exists('curl_file_create')) {
            return [
                'success' => false,
                'message' => 'cURL file create extension is missing on server.',
                'data' => null
            ];
        }

        $url = 'https://api.easyslip.com/v2/verify/bank';
        
        $curl = curl_init();
        $cfile = curl_file_create($filePath);

        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_ENCODING => '',
            CURLOPT_MAXREDIRS => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
            CURLOPT_CUSTOMREQUEST => 'POST',
            CURLOPT_POSTFIELDS => [
                'image' => $cfile
            ],
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . self::EASYSLIP_API_KEY
            ],
        ]);

        $response = curl_exec($curl);
        $err = curl_error($curl);
        curl_close($curl);

        if ($err) {
            return [
                'success' => false,
                'message' => 'เกิดข้อผิดพลาดในการเชื่อมต่อ EasySlip API: ' . $err,
                'data' => null
            ];
        }

        $result = json_decode($response, true);
        
        if (!isset($result['success']) || !$result['success']) {
            $msg = $result['error']['message'] ?? $result['message'] ?? 'รูปภาพสลิปไม่สามารถสแกนหรือตรวจสอบได้';
            return [
                'success' => false,
                'message' => 'EasySlip: ' . $msg,
                'data' => null
            ];
        }

        $data = $result['data'];
        $transRef = $data['transRef'] ?? '';
        
        // Extract amount safely
        $amount = 0.00;
        if (isset($data['amount'])) {
            if (is_array($data['amount']) && isset($data['amount']['amount'])) {
                $amount = (float)$data['amount']['amount'];
            } elseif (is_numeric($data['amount'])) {
                $amount = (float)$data['amount'];
            }
        }
        
        // Extract sender name
        $senderName = 'ไม่ทราบชื่อ';
        if (isset($data['sender']['account']['name']['th'])) {
            $senderName = $data['sender']['account']['name']['th'];
        } elseif (isset($data['sender']['account']['name']['en'])) {
            $senderName = $data['sender']['account']['name']['en'];
        } elseif (isset($data['sender']['displayName'])) {
            $senderName = $data['sender']['displayName'];
        } elseif (isset($data['sender']['name'])) {
            $senderName = $data['sender']['name'];
        }

        return $this->runVerificationRules($transRef, $amount, $senderName, $expectedAmount);
    }

    /**
     * Run business rules verification on data retrieved from OCR
     */
    private function runVerificationRules($transRef, $amount, $senderName, $expectedAmount) {
        if (empty($transRef)) {
            return [
                'success' => false,
                'message' => 'ตรวจสอบสลิปไม่ผ่าน: ไม่พบเลขอ้างอิงทำรายการ (Ref No.)',
                'data' => null
            ];
        }

        // Rule 1: Check Amount
        // Allow a small delta of 0.01 for floating-point calculations
        if (abs($amount - $expectedAmount) > 0.01) {
            return [
                'success' => false,
                'message' => 'ตรวจสอบสลิปไม่ผ่าน: ยอดเงินโอน (' . number_format($amount, 2) . ' ฿) ไม่ตรงกับยอดสั่งซื้อ (' . number_format($expectedAmount, 2) . ' ฿)',
                'data' => [
                    'trans_ref' => $transRef,
                    'payer_name' => $senderName,
                    'amount' => $amount,
                    'auto_verify_status' => 'failed'
                ]
            ];
        }

        // Rule 2: Check Duplicate transaction_ref (Anti-Fraud protection)
        try {
            $stmt = $this->pdo->prepare("SELECT id FROM payments WHERE transaction_ref = ? AND status = 'approved'");
            $stmt->execute([$transRef]);
            if ($stmt->fetch()) {
                return [
                    'success' => false,
                    'message' => 'ตรวจสอบสลิปไม่ผ่าน: สลิปการโอนเงินนี้ถูกใช้ชำระเงินในระบบไปแล้ว (เลขอ้างอิงซ้ำ: ' . $transRef . ')',
                    'data' => [
                        'trans_ref' => $transRef,
                        'payer_name' => $senderName,
                        'amount' => $amount,
                        'auto_verify_status' => 'failed'
                    ]
                ];
            }
        } catch (PDOException $e) {
            // Log error, proceed
        }

        // Verification Passed
        return [
            'success' => true,
            'message' => 'ตรวจสอบสลิปสำเร็จและถูกต้อง',
            'data' => [
                'trans_ref' => $transRef,
                'payer_name' => $senderName,
                'amount' => $amount,
                'auto_verify_status' => 'verified'
            ]
        ];
    }
}
