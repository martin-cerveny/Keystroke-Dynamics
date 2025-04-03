<?php

class CTU_FIT_2FA_KD_Keystroke
{
    const PROFILE_DATABASE_KEY = 'ctu_fit_2fa_kd_profile';
    const PHRASE_FOR_USER_DATABASE_KEY = 'ctu_fit_2fa_kd_phase_for_user';
    const MAX_TYPO_RATIO = 0.1;
    const MINIMUM_SAMPLE_COUNT = 2;

    const PROFILE_CALIBRATION_SAMPLE_COUNT = 3;

    const LANGUAGES_OF_PHRASES_DB_KEY = 'ctu_fit_2fa_languages_of_phrases';

    const PHRASES_DB_KEY = 'ctu_fit_2fa_phrase';

//======================================================================================================================

    public static function activate()
    {


        global $wpdb;

        $charset_collate = $wpdb->get_charset_collate();
        $languages_table = $wpdb->prefix . self::LANGUAGES_OF_PHRASES_DB_KEY;
        $phrases_table = $wpdb->prefix . self::PHRASES_DB_KEY;

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql_languages = "CREATE TABLE $languages_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            name tinytext NOT NULL,
            code varchar(15) NOT NULL,
            PRIMARY  KEY (id),
            UNIQUE KEY code (code)
        ) $charset_collate;";

        $sql_phrases = "CREATE TABLE $phrases_table (
            id mediumint(9) NOT NULL AUTO_INCREMENT,
            language_id mediumint(9) NOT NULL,
            text text NOT NULL,
            PRIMARY  KEY (id),
            KEY language_id (language_id)
        ) $charset_collate;";


        dbDelta($sql_languages);
        dbDelta($sql_phrases);

        $data = [
            [
                'language_name' => 'Čeština',
                'language_code' => 'cs_CZ',
                'phrases' => [
                    'Zelený kůň běžel přes louku',
                    'Růžový míč spadl pod stůl',
                ],
            ],
            [
                'language_name' => 'English',
                'language_code' => 'en_US',
                'phrases' => [
                    'The green horse ran across the field',
                    'A pink ball fell under the table',
                ],
            ],
            [
                'language_name' => 'Deutsch',
                'language_code' => 'de_DE',
                'phrases' => [
                    'Das grüne Pferd lief über das Feld',
                    'Ein rosa Ball fiel unter den Tisch',
                ],
            ],
        ];

        foreach ($data as $entry) {
            $code = $entry['language_code'];
            $name = $entry['language_name'];
            $phrases = $entry['phrases'];


            $language_id = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM $languages_table WHERE code = %s", $code
            ));

            if (!$language_id) {
                $wpdb->insert($languages_table, [
                    'name' => $name,
                    'code' => $code
                ]);
                $language_id = $wpdb->insert_id;
            }

            foreach ($phrases as $phrase) {
                $exists = $wpdb->get_var($wpdb->prepare(
                    "SELECT COUNT(*) FROM $phrases_table WHERE language_id = %d AND text = %s",
                    $language_id,
                    $phrase
                ));

                if (!$exists) {
                    $wpdb->insert($phrases_table, [
                        'language_id' => $language_id,
                        'text' => $phrase
                    ]);
                }
            }
        }

    }

    /**
     * Delete plugin data on uninstall
     * @return void
     */
    public static function uninstall()
    {
        $user_meta_keys = array(
            self::PROFILE_DATABASE_KEY,
            self::PHRASE_FOR_USER_DATABASE_KEY,
        );
        foreach ($user_meta_keys as $meta_key) {
            delete_metadata('user', null, $meta_key, null, true);
        }

        global $wpdb;
        $db_tables = array(
            self::LANGUAGES_OF_PHRASES_DB_KEY,
            self::PHRASES_DB_KEY,
        );
        foreach ($db_tables as $table) {
            $name_with_prefix = $wpdb->prefix . $table;
            $wpdb->query("DROP TABLE IF EXISTS $name_with_prefix");
        }
    }



    public static function add_hooks()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_verify_route'));
        add_action('rest_api_init', array(__CLASS__, 'register_calibrate_route'));
        add_action('rest_api_init', array(__CLASS__, 'register_calibrate_change_phrase_route'));
        add_action('admin_post_set_keystroke_dynamics_profile', array(__CLASS__, 'set_keystroke_dynamics_profile'));

    }

    /**
     * Register API endpoint for keystroke verification
     * @return void
     */
    public static function register_verify_route()
    {
        register_rest_route('ctu-fit-2fa-kd/v1', '/2fa-verify-keystroke-dynamics', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'verify_keystroke'),
            'permission_callback' => '__return_true',
            'args' => array(
                'user_login' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'nonce' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'keys' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return self::validate_sample($param);
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return self::sanitize_sample($param);
                    },
                ),
            ),
        ));
    }

    public static function register_calibrate_route()
    {
        register_rest_route('ctu-fit-2fa-kd/v1', '/2fa-calibrate-keystroke', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'calibrate_keystroke'),
            'permission_callback' => function () {
                return is_user_logged_in();
            },
            'args' => array(
                'profile' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return self::validate_profile($param);
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return self::sanitize_profile($param);
                    },
                ),
                'phrase_id' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_numeric($param) && (int)$param >= 0;
                    },
                    'sanitize_callback' => function ($param) {
                        return (int)$param;
                    },
                ),
            ),
        ));
    }

    public static function register_calibrate_change_phrase_route()
    {
        register_rest_route('ctu-fit-2fa-kd/v1', '/2fa-calibrate-change-phrase-keystroke', array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'calibrate_change_phrase_keystroke'),
            'permission_callback' => function () {
                return is_user_logged_in();
            },
            'args' => array(
                'language_code' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => 'sanitize_text_field',
                ),
                'old_phrase_id' => array(
                    'required' => false,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_numeric($param) && (int)$param >= 0;
                    },
                    'sanitize_callback' => function ($param) {
                        return (int)$param;
                    },
                ),
            ),
        ));
    }

//======================================================================================================================
    public static function validate_sample($param)
    {

        if (!is_array($param)) {
            return false;
        }


        foreach ($param as $key) {

            foreach (['timeToNextPress', 'holdTime'] as $field) {
                if (!array_key_exists($field, $key)) {
                    return false;
                }


                $value = $key[$field];

                if (!is_null($value) && (!is_numeric($value) || $value < 0)) {
                    return false;
                }
            }

        }


        // check count of typos
        // count of typos = number of keys with missing hold time
        $typo_count = 0;
        $length = count($param);

        foreach ($param as $i => $item) {
            if ($item['holdTime'] === null) {
                $typo_count++;
            }
            if ($item['timeToNextPress'] === null && $i + 1 < $length) {
                $typo_count++;
            }
        }
        $vector_length = 2 * $length - 1;
        $max_typo_count = (int)floor(self::MAX_TYPO_RATIO * $vector_length);
        if ($typo_count > $max_typo_count) {
            return false;
        }


        return true;
    }

    public static function validate_profile($param)
    {
        if (!is_array($param) || count($param) !== self::PROFILE_CALIBRATION_SAMPLE_COUNT) {
            return false;
        }
        foreach ($param as $sample) {
            if (!self::validate_sample($sample)) {
                return false;
            }
        }
        return true;
    }

    public static function sanitize_sample($param)
    {
        $sanitized = [];
        foreach ($param as $item) {
            foreach (['timeToNextPress', 'holdTime'] as $field) {
                if (array_key_exists($field, $item) && is_numeric($item[$field])) {
                    $item[$field] = intval($item[$field]);
                }
            }
            $sanitized[] = $item;
        }
        return $sanitized;


    }

    public static function sanitize_profile($param)
    {
        $sanitized = [];
        foreach ($param as $item) {
            $sanitized[] = self::sanitize_sample($item);
        }
        return $sanitized;
    }

    public static function store_user_keystroke_profile($user_id, $profile)
    {
        update_user_meta($user_id, self::PROFILE_DATABASE_KEY, $profile);
    }

    public static function is_keystroke_profile_available($user)
    {
        $profile = self::get_user_keystroke_profile($user);
        return !empty($profile);
    }

    public static function get_user_keystroke_profile($user)
    {
        $profile = get_user_meta($user->ID, self::PROFILE_DATABASE_KEY, true);
        if (empty($profile)) {
            return false;
        }
        return $profile;
    }


//======================================================================================================================

    public static function verify_keystroke(WP_REST_Request $request)
    {
        $user_login = $request->get_param('user_login');
        $nonce = $request->get_param('nonce');
        $sample = $request->get_param('keys');
        $user = get_user_by('login', $user_login);

        if (!CTU_FIT_2FA_KD_Security::verify_nonce($user, $nonce)) {
            CTU_FIT_2FA_KD_Security::delete_nonce($user);
            return rest_ensure_response(array(
                'success' => false,
                'message' => __("Something went wrong. Please repeat the login process.", 'ctu-fit-2fa')
            ));
        }

        $sample_vector = self::sample_to_vector($sample);
        $profile = self::get_user_keystroke_profile($user);
        $profile_vectors = self::profile_to_vectors($profile);

        $score = self::matcher($sample_vector, $profile_vectors);
        $score_threshold = self::get_threshold($profile_vectors);

        if ($score <= $score_threshold) {

            self::update_profile($user, $sample);
            CTU_FIT_2FA_KD_Security::log_user_in($user);

            return rest_ensure_response(array(
                'success' => true,
                'message' => __("Success.", 'ctu-fit-2fa')
            ));

        } else {
            $new_nonce = CTU_FIT_2FA_KD_Security::create_nonce($user);
            return rest_ensure_response(array(
                'success' => false,
                'nonce' => $new_nonce,
                'message' => __("Your typing does not match. Please try again.", 'ctu-fit-2fa')
            ));
        }
    }

    public static function calibrate_keystroke(WP_REST_Request $request)
    {

        $nonce = $request->get_header('X-WP-Nonce');

        if (!wp_verify_nonce($nonce, 'wp_rest')) {
            return new WP_Error('rest_invalid_nonce', 'Invalid nonce', array('status' => 403));
        }

        if (!is_user_logged_in()) {
            return new WP_Error('rest_forbidden', 'You must be logged in to access this endpoint.', array('status' => 403));
        }


        $profile = $request->get_param('profile');
        $phrase_id = $request->get_param('phrase_id');
        $user = wp_get_current_user();


        self::store_phrase_for_user($user->ID, $phrase_id);
        self::store_user_keystroke_profile($user->ID, $profile);

        return rest_ensure_response(array(
            'success' => true,
            'message' => __("Profile successfully updated.", 'ctu-fit-2fa'),
        ));

    }

    public static function calibrate_change_phrase_keystroke(WP_REST_Request $request)
    {

        $nonce = $request->get_header('X-WP-Nonce');

        if (!wp_verify_nonce($nonce, 'wp_rest')) {
            return new WP_Error('rest_invalid_nonce', 'Invalid nonce', array('status' => 403));
        }

        if (!is_user_logged_in()) {
            return new WP_Error('rest_forbidden', 'You must be logged in to access this endpoint.', array('status' => 403));
        }


        $language_code = $request->get_param('language_code');
        $old_phrase_id = $request->get_param('old_phrase_id');
        $user = wp_get_current_user();


        $phrase = self::get_random_phrase($language_code, $old_phrase_id);
        if ($phrase) {
            return rest_ensure_response(array(
                'success' => true,
                'phrase_text' => $phrase->text,
                'phrase_id' => $phrase->id,
            ));
        }

        return rest_ensure_response(array(
            'success' => false,
            'message' => __("No phrase found for the selected language.", 'ctu-fit-2fa'),
        ));

    }

//======================================================================================================================

    public static function get_phrase_for_user($user_id)
    {

        $phrase_id = get_user_meta($user_id, self::PHRASE_FOR_USER_DATABASE_KEY, true);
        $phrase = self::get_phrase_by_id($phrase_id);
        return $phrase;
    }

    public static function store_phrase_for_user($user_id, $phrase_id)
    {
        if (!self::get_phrase_by_id($phrase_id)) {
            return false;
        }
        update_user_meta($user_id, self::PHRASE_FOR_USER_DATABASE_KEY, $phrase_id);
        return true;
    }

    public static function get_phrase_by_id($phrase_id)
    {
        global $wpdb;

        $phrases_table = $wpdb->prefix . self::PHRASES_DB_KEY;

        $phrase = $wpdb->get_row($wpdb->prepare(
            "SELECT id, text, language_id FROM $phrases_table WHERE id = %d",
            $phrase_id
        ));

        return $phrase ?: null;
    }

    public static function get_random_phrase($language_code, $except_phrase_id = null)
    {
        global $wpdb;

        $languages_table = $wpdb->prefix . self::LANGUAGES_OF_PHRASES_DB_KEY;
        $phrases_table = $wpdb->prefix . self::PHRASES_DB_KEY;

        $language_id = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $languages_table WHERE code = %s",
            $language_code
        ));

        if (!$language_id) {
            return null;
        }

        // Podmíněný dotaz podle toho, jestli máme current_phrase_id
        if ($except_phrase_id === null) {
            $phrase_row = $wpdb->get_row($wpdb->prepare(
                "SELECT id, text FROM $phrases_table 
             WHERE language_id = %d 
             ORDER BY RAND() 
             LIMIT 1",
                $language_id
            ));
        } else {
            $phrase_row = $wpdb->get_row($wpdb->prepare(
                "SELECT id, text FROM $phrases_table 
             WHERE language_id = %d AND id != %d 
             ORDER BY RAND() 
             LIMIT 1",
                $language_id,
                $except_phrase_id
            ));
        }

        return $phrase_row ?: null;
    }

    public static function get_default_phrase_language()
    {
        $languages = self::get_all_phrases_languages();

        if (empty($languages)) {
            return null;
        }

        $locale = get_locale();

        foreach ($languages as $language) {
            if ($language->code === $locale) {
                return $language->code;
            }
        }

        return null;
    }

    public static function get_all_phrases_languages()
    {
        global $wpdb;

        $table = $wpdb->prefix . 'ctu_fit_2fa_languages_of_phrases';

        $results = $wpdb->get_results("
            SELECT id, code, name
            FROM $table
            ORDER BY name ASC
        ");

        return $results;
    }

//======================================================================================================================
    public static function get_rest_url_verify_keystroke()
    {
        return rest_url('ctu-fit-2fa-kd/v1/2fa-verify-keystroke-dynamics');
    }

    public static function get_rest_url_change_phrase()
    {
        return rest_url('ctu-fit-2fa-kd/v1/2fa-calibrate-change-phrase-keystroke');
    }

    public static function get_rest_url_calibrate()
    {
        return rest_url('ctu-fit-2fa-kd/v1/2fa-calibrate-keystroke');
    }

    public static function get_page_url_calibrate()
    {
        return add_query_arg([
            'page' => '2fa-keystroke-dynamics-calibrate',
        ], admin_url('admin.php'));
    }


//======================================================================================================================
    public static function output_verify_page($user_login, $use_email_url, $nonce, $redirect_url, $interim_login)
    {

        $verify_url = self::get_rest_url_verify_keystroke();
        $user_id = username_exists($user_login);
        $phrase = self::get_phrase_for_user($user_id);
        $title = __('2FA via Keystroke Dynamics', 'ctu-fit-2fa');

        $interim_login_success = false;

        wp_enqueue_style('ctu_fit_2fa_keystroke_dynamics_form', CTU_FIT_2FA_PLUGIN_URL . 'assets/css/styles.css', array(), CTU_FIT_2FA_PLUGIN_VERSION);
        wp_enqueue_script('ctu_fit_2fa_kd_messages', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/messages.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_requests', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/requests.js', array('ctu_fit_2fa_kd_messages'), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_keystroke', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/keystroke.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_send_verify', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/send_verify.js', array('ctu_fit_2fa_kd_messages', 'ctu_fit_2fa_kd_keystroke', 'ctu_fit_2fa_kd_requests'), CTU_FIT_2FA_PLUGIN_VERSION, true);


        wp_localize_script(
            'ctu_fit_2fa_kd_send_verify',
            'ctufit2fakd_variables',
            array(
                'user_login' => $user_login,
                'nonce' => $nonce,
                'verify_url' => esc_url($verify_url),
                'redirect' => esc_url($redirect_url),
                'phrase' => $phrase->text,
                'phrseLocale' => 'cs-CZ', // todo
                'typoRatioTolerance' => self::MAX_TYPO_RATIO
            )
        );


        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/verify_keystroke.php';
    }

    public static function output_calibrate_profile_page()
    {
        if (isset($_GET['phrase'])) {
            $phrase_id = $_GET['phrase'];
            if (!ctype_digit($phrase_id)) {
                self::output_calibrate_profile_page_with_select_phrase();
                return;
            }
            $phrase = self::get_phrase_by_id($phrase_id);
            if (empty($phrase)) {
                self::output_calibrate_profile_page_with_select_phrase();
                return;
            }
            self::output_calibrate_profile_page_with_typing_input($phrase);
            return;
        }
        self::output_calibrate_profile_page_with_select_phrase();
    }

    public static function output_calibrate_profile_page_with_select_phrase(){
        $nonce = wp_create_nonce('wp_rest');
        $change_phrase_url = self::get_rest_url_change_phrase();
        wp_enqueue_style('ctu_fit_2fa_kd_calibrate', CTU_FIT_2FA_PLUGIN_URL . 'assets/css/styles.css', array(), CTU_FIT_2FA_PLUGIN_VERSION);
        wp_enqueue_script('ctu_fit_2fa_kd_messages', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/messages.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_requests', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/requests.js', array('ctu_fit_2fa_kd_messages'), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_select_phrase', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/select_phrase.js', array('ctu_fit_2fa_kd_messages', 'ctu_fit_2fa_kd_requests'), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_localize_script(
            'ctu_fit_2fa_kd_select_phrase',
            'ctufit2fakd_variables',
            array(
                'nonce' => $nonce,
                'change_phrase_url' => $change_phrase_url,
            )
        );
        $languages = self::get_all_phrases_languages();
        $default_language_code = self::get_default_phrase_language();
        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/calibrate_select_phrase.php';

    }

    public static function output_calibrate_profile_page_with_typing_input($phrase_object)
    {

        $step = isset($_GET['phrase']) ? sanitize_text_field($_GET['phrase']) : null;
        $phrase = $phrase_object->text;
        $phrase_id = $phrase_object->id;


        $user = wp_get_current_user();
        $nonce = wp_create_nonce('wp_rest');
        $calibrate_url = self::get_rest_url_calibrate();
        $exit_calibration_url = self::get_page_url_calibrate();

        wp_enqueue_style('ctu_fit_2fa_kd_calibrate', CTU_FIT_2FA_PLUGIN_URL . 'assets/css/styles.css', array(), CTU_FIT_2FA_PLUGIN_VERSION);
        wp_enqueue_script('ctu_fit_2fa_kd_messages', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/messages.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_requests', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/requests.js', array('ctu_fit_2fa_kd_messages'), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_keystroke', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/keystroke.js', array(), CTU_FIT_2FA_PLUGIN_VERSION, true);
        wp_enqueue_script('ctu_fit_2fa_kd_send_calibrate', CTU_FIT_2FA_PLUGIN_URL . 'assets/js/send_calibrate.js', array('ctu_fit_2fa_kd_messages', 'ctu_fit_2fa_kd_keystroke', 'ctu_fit_2fa_kd_requests'), CTU_FIT_2FA_PLUGIN_VERSION, true);


        wp_localize_script(
            'ctu_fit_2fa_kd_send_calibrate',
            'ctufit2fakd_variables',
            array(
                'nonce' => $nonce,
                'calibrate_url' => $calibrate_url,
                'phrase' => $phrase,
                'phrase_id' => $phrase_id,
                'typoRatioTolerance' => self::MAX_TYPO_RATIO,
                'sampleCount' => self::PROFILE_CALIBRATION_SAMPLE_COUNT,
                'select_phrase_url' => self::get_page_url_calibrate()
            )
        );


        require CTU_FIT_2FA_PLUGIN_DIR . 'templates/calibrate_typing_input.php';
    }

//======================================================================================================================

    public static function mean(array $values)
    {
        $n = count($values);
        if ($n > 0) {
            return (float) array_sum($values) / $n;
        }
        return null;
    }

    public static function median(array $values): float
    {
        sort($values);
        $count = count($values);
        $middle = intdiv($count, 2);

        if ($count % 2) {
            return $values[$middle];
        } else {
            return ($values[$middle - 1] + $values[$middle]) / 2;
        }
    }
    public static function standard_derivation(array $values)
    {
        $n = count($values);
        if ($n < 2) {
            return null;
        }
        $mean = self::mean($values);
        $sumSquaredDiffs = 0.0;
        foreach ($values as $value) {
            $sumSquaredDiffs += pow($value - $mean, 2);
        }
        return sqrt($sumSquaredDiffs / ($n - 1));
    }

    public static function sample_to_vector($sample)
    {
        $vector = [];
        foreach ($sample as $key) {
            $vector[] = $key['holdTime'];
            $vector[] = $key['timeToNextPress'];
        }
        return $vector;
    }

    public static function profile_to_vectors($profile){
        $vectors = [];
        foreach ($profile as $sample) {
            $vectors[] = self::sample_to_vector($sample);
        }
        return $vectors;
    }

    public static function profile_vectors_to_template($profile_vectors)
    {
        if(empty($profile_vectors)){
            return [];
        }
        $vectors_count = count($profile_vectors);
        $vector_length = count($profile_vectors[0]);
        foreach($profile_vectors as $profile_vector){
            if(count($profile_vector) != $vector_length){
                return false;
            }
        }
        $template = [];
        for ($i = 0; $i < $vector_length; $i++) {
            $times = [];

            foreach($profile_vectors as $profile_vector){
                if ($profile_vector[$i] !== null) {
                    $times[] = $profile_vector[$i];
                }
            }
            $times_count = count($times);
            $template[] = [
                'mean' => $times_count < self::MINIMUM_SAMPLE_COUNT ? null : self::mean($times),
                'derivation' => $times_count < self::MINIMUM_SAMPLE_COUNT ? null : self::standard_derivation($times)
            ];
        }
        return $template;
    }

    public static function matcher($sample_vector, $profile_vectors)
    {
        $template_vector = self::profile_vectors_to_template($profile_vectors);
        $distance = 0.0;
        $total = 0;
        foreach ($sample_vector as $i => $sample_value) {
            $mean = $template_vector[$i]['mean'];
            $derivation   = $template_vector[$i]['derivation'];
            if($derivation === 0.0){
                $derivation = 1;
            }

            if (!empty($mean) && !empty($derivation) && !empty($sample_value)) {

                $distance += abs((float)$sample_value - (float)$mean)/(float)$derivation;
                $total++;
            }
        }
        return $distance/$total;
    }

    public static function get_threshold($profile_vectors) {
        $results = [];

        foreach ($profile_vectors as $index => $sample_vector) {

            $others = array_filter($profile_vectors, function ($_row, $i) use ($index) {
                return $i !== $index;
            }, ARRAY_FILTER_USE_BOTH);

            $others = array_values($others);

            $results[$index] = self::matcher($sample_vector, $others);
        }

        sort($results);
        $percentil = 0.9;

        $index = (int) floor(self::PROFILE_CALIBRATION_SAMPLE_COUNT * $percentil);

        return $results[$index];
    }

    public static function update_profile($user, $sample){
        $profile = self::get_user_keystroke_profile($user);
        array_shift($profile);
        $profile[] = $sample;
        self::store_user_keystroke_profile($user->ID, $profile);
    }

}