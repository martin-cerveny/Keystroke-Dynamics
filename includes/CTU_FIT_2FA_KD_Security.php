<?php


class CTU_FIT_2FA_KD_Security{

    public static function generate_nonce($user_id)
    {
        return 'nonce';
    }

    public static function verify_nonce($nonce, $user_id)
    {
        return true;
    }

    public static function clear_nonce($nonce, $user_id)
    {

    }

    public static function log_user_in($user_id)
    {

    }


}