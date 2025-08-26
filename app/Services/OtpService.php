<?php

namespace App\Services;

use App\Models\Otp;
use App\Models\User;
use Carbon\Carbon;

class OtpService
{
    protected $twilioService;

    public function __construct(TwilioService $twilioService)
    {
        $this->twilioService = $twilioService;
    }

    public function generateOtp($userId, $type = 'phone')
    {
        // Invalidate existing OTPs
        Otp::where('userId', $userId)
           ->where('type', $type)
           ->where('isUsed', false)
           ->update(['isUsed' => true]);

        // Generate new OTP
        $code = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);

        $otp = Otp::create([
            'userId' => $userId,
            'code' => $code,
            'type' => $type,
            'expiresAt' => Carbon::now()->addMinutes(10),
            'isUsed' => false,
        ]);

        return $otp;
    }

    public function sendOtpSms($phone, $code)
    {
        $message = "Your verification code is: {$code}. This code will expire in 10 minutes.";
        return $this->twilioService->sendSMS($phone, $message);
    }

    public function verifyOtp($userId, $code, $type = 'phone')
    {
        $otp = Otp::where('userId', $userId)
                  ->where('code', $code)
                  ->where('type', $type)
                  ->where('isUsed', false)
                  ->where('expiresAt', '>', Carbon::now())
                  ->first();

        if ($otp) {
            $otp->update(['isUsed' => true]);
            return true;
        }

        return false;
    }
}
