<?php


class CTU_FIT_2FA_KD_Security
{

    public static function generate_code($length)
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $charactersLength = strlen($characters);
        $randomCode = '';

        for ($i = 0; $i < $length; $i++) {
            $randomCode .= $characters[random_int(0, $charactersLength - 1)];

        }

        return $randomCode;
    }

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