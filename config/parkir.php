<?php

return [
    // Hanya berpengaruh di luar produksi. Di produksi OTP selalu aktif untuk akun yang mewajibkannya.
    'otp_enabled' => (bool) env('OTP_ENABLED', true),
];