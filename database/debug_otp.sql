-- Debug OTP tokens
-- Check all OTP tokens and their expiration status

SELECT 
    id,
    email,
    otp_code,
    created_at,
    expires_at,
    NOW() as current_server_time,
    TIMESTAMPDIFF(SECOND, NOW(), expires_at) as seconds_remaining,
    is_used,
    CASE 
        WHEN expires_at > NOW() THEN 'VALID'
        ELSE 'EXPIRED'
    END as status
FROM password_reset_tokens
ORDER BY created_at DESC
LIMIT 10;

-- Clean up old tokens (optional)
-- DELETE FROM password_reset_tokens WHERE expires_at < NOW() OR is_used = TRUE;
