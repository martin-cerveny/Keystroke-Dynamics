<?php

/**
 * Handles all logic related to the keystroke dynamics 2FA method.
 * Provides REST API endpoints, verification and calibration logic,
 * phrase management, and integration with the frontend.
 */
class CTUFIT2FAKD_Keystroke
{
    /**
     * User meta key for storing the user's keystroke profile.
     */
    const PROFILE_DATABASE_KEY = 'ctufit2fakd_profile';

    /**
     * User meta key for storing the selected phrase ID used in verification.
     */
    const PHRASE_FOR_USER_DATABASE_KEY = 'ctufit2fakd_phase_for_user';

    /**
     * Maximum allowed typo ratio in keystroke data (as a fraction of vector length).
     */
    const MAX_TYPO_RATIO = 0.1;

    /**
    * Minimum ratio of defined (non-null) values required in a single vector dimension
    * for that dimension to be considered valid and included in keystroke profile comparison.
    */
    const REQUIRED_RATIO_OF_DEFINED_VALUES_PER_DIMENSION = 0.8;

    /**
     * Number of samples needed for profile calibration.
     */
    const PROFILE_CALIBRATION_SAMPLE_COUNT = 10;

    /**
     * Required match acceptance percentile within the user’s own profile.
     *
     * During threshold calculation, each profile sample is compared against the rest,
     * and the threshold is set so that this percentage of the samples would be accepted.
     *
     * For example, a value of 0.9 means that 90% of the samples must match their own profile.
     */
    const MATCHER_SCORE_THRESHOLD_PERCENTILE = 0.9;

    /**
     * Database table key for supported phrase languages.
     */
    const LANGUAGES_OF_PHRASES_DB_KEY = 'ctufit2fakd_languages_of_phrases';

    /**
     * Database table key for stored phrases.
     */
    const PHRASES_DB_KEY = 'ctufit2fakd_phrase';

    /**
     * REST API route for verifying typing pattern during login.
     */
    const REST_API_VERIFY_KEYSTROKE_ROUTE = '/verify-keystroke';

    /**
     * REST API route for calibrating the keystroke profile.
     */
    const REST_API_CALIBRATE_KEYSTROKE_ROUTE = '/calibrate-keystroke';

    /**
     * REST API route for changing the phrase during calibration.
     */
    const REST_API_CALIBRATE_CHANGE_PHRASE_ROUTE = '/calibrate-change-phrase-keystroke';

    /**
     * User meta key for storing the number of consecutive failed keystroke authentication attempts.
     */
    const FAILED_ATTEMPTS_META_KEY = 'ctufit2fakd_failed_keystroke_attempts';

    /**
     * Maximum allowed number of consecutive failed keystroke authentication attempts
     * before fallback or additional verification is triggered.
     */
    const MAX_CONSECUTIVE_FAILED_ATTEMPTS = 10;

    /**
     * Registers all hooks for this 2FA method.
     *
     * @return void
     */
    public static function add_hooks()
    {
        add_action('rest_api_init', array(__CLASS__, 'register_verify_route'));
        add_action('rest_api_init', array(__CLASS__, 'register_calibrate_route'));
        add_action('rest_api_init', array(__CLASS__, 'register_calibrate_change_phrase_route'));
        add_action('admin_post_set_keystroke_dynamics_profile', array(__CLASS__, 'set_keystroke_dynamics_profile'));
    }

    /**
     * Registers the REST API endpoint for keystroke-based 2FA verification
     *
     * @return void
     */
    public static function register_verify_route()
    {
        register_rest_route(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE, self::REST_API_VERIFY_KEYSTROKE_ROUTE, array(
            'methods' => 'POST',
            'callback' => array(__CLASS__, 'verify_keystroke'),
            'permission_callback' => '__return_true',
            'args' => array(
                'user_login' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return username_exists($param) !== false;
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
                ),
                'nonce' => array(
                    'required' => true,
                    'validate_callback' => function ($param, $request, $key) {
                        return is_string($param);
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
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
                'remember_me' => array(
                    'required' => false,
                    'validate_callback' => function ($param, $request, $key) {
                        return $param === CTUFIT2FAKD_Core::REMEMBER_ME_VALUE;
                    },
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
                )
            ),
        ));
    }

    /**
     * Validates the structure and content of a keystroke sample.
     * Checks if required fields exist, are numeric or null, and ensures
     * the sample does not exceed the maximum allowed typo ratio.
     *
     * @param array $param The sample array to validate.
     * @return bool True if valid, false otherwise.
     */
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

    /**
     * Sanitizes a single keystroke sample by casting numeric values to integers.
     *
     * @param array $param Raw keystroke sample data.
     * @return array Sanitized sample.
     */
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

    /**
     * Registers the REST API endpoint for calibrating a new keystroke profile.
     *
     * @return void
     */
    public static function register_calibrate_route()
    {
        register_rest_route(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE, self::REST_API_CALIBRATE_KEYSTROKE_ROUTE, array(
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

    /**
     * Validates the calibration profile by ensuring the expected number of samples
     * is present and that each sample passes validation rules.
     *
     * @param array $param The submitted profile.
     * @return bool True if the profile is valid, false otherwise.
     */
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

    /**
     * Sanitizes all samples in the calibration profile.
     *
     * @param array $param The profile array to sanitize.
     * @return array Sanitized profile.
     */
    public static function sanitize_profile($param)
    {
        $sanitized = [];
        foreach ($param as $item) {
            $sanitized[] = self::sanitize_sample($item);
        }
        return $sanitized;
    }

    /**
     * Registers the REST API endpoint for changing the phrase during calibration.
     *
     * @return void
     */
    public static function register_calibrate_change_phrase_route()
    {
        register_rest_route(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE, self::REST_API_CALIBRATE_CHANGE_PHRASE_ROUTE, array(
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
                    'sanitize_callback' => function ($param, $request, $key) {
                        return sanitize_text_field($param);
                    },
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

    /**
     * Checks whether the user has an existing keystroke profile stored.
     *
     * @param int $user_id ID of the user.
     * @return bool True if profile exists, false otherwise.
     */
    public static function is_keystroke_profile_calibrated($user_id)
    {
        $profile = self::get_user_keystroke_profile($user_id);
        return !empty($profile);
    }

    /**
     * Retrieves the user's stored keystroke profile from user meta.
     *
     * @param int $user_id ID of the user.
     * @return array|false The profile or false if not found.
     */
    public static function get_user_keystroke_profile($user_id)
    {
        $profile = get_user_meta($user_id, self::PROFILE_DATABASE_KEY, true);
        if (empty($profile)) {
            return false;
        }
        return $profile;
    }

    /**
     * Handles the REST API request for verifying a user's keystroke sample.
     * Validates the nonce, compares the sample to the stored profile,
     * logs in the user if matching, or returns a new nonce on failure.
     *
     * @param WP_REST_Request $request The incoming request containing sample data.
     *
     * @return WP_REST_Response Result of the verification attempt.
     */
    public static function verify_keystroke(WP_REST_Request $request)
    {
        $user_login = $request->get_param('user_login');
        $nonce = $request->get_param('nonce');
        $sample = $request->get_param('keys');
        $user = get_user_by('login', $user_login);
        $user_id = $user->ID;
        $remember_me = $request->get_param('remember_me');

        if (!CTUFIT2FAKD_AuthManager::verify_nonce($user_id, $nonce)) {
            return rest_ensure_response(array(
                'success' => false,
            ));
        }

        if(self::get_failed_auth_attempts($user_id) >= self::MAX_CONSECUTIVE_FAILED_ATTEMPTS){
            $new_nonce = CTUFIT2FAKD_AuthManager::create_nonce($user_id);
            return rest_ensure_response(array(
                'success' => false,
                'nonce' => $new_nonce,
                'message' => esc_html__('Too many incorrect attempts. Use email verification.', 'ctufit2fakd')
            ));
        }

        $sample_vector = self::sample_to_vector($sample);
        $profile = self::get_user_keystroke_profile($user_id);
        $profile_vectors = self::profile_to_vectors($profile);

        $score = self::keystrokeComparator($sample_vector, $profile_vectors);
        $score_threshold = self::get_threshold($profile_vectors);

        if ($score <= $score_threshold) {
            self::update_profile($user->ID, $sample);
            CTUFIT2FAKD_AuthManager::log_user_in($user_id, $remember_me);
            return rest_ensure_response(array(
                'success' => true,
                'message' => __("Success.", 'ctufit2fakd')
            ));

        } else {
            self::register_failed_auth_attempt($user_id);
            $new_nonce = CTUFIT2FAKD_AuthManager::create_nonce($user_id);
            return rest_ensure_response(array(
                'success' => false,
                'nonce' => $new_nonce,
                'message' => esc_html__('Your typing does not match. Please try again.', 'ctufit2fakd')
            ));
        }
    }

    /**
     * Converts a structured keystroke sample to a flat vector of values.
     *
     * @param array $sample Structured sample containing holdTime and timeToNextPress.
     *
     * @return array Flattened vector of numeric values.
     */
    public static function sample_to_vector($sample)
    {
        $vector = [];
        foreach ($sample as $key) {
            $vector[] = $key['holdTime'];
            $vector[] = $key['timeToNextPress'];
        }
        return $vector;
    }

    /**
     * Converts a full keystroke profile to an array of vectors for comparison.
     *
     * @param array $profile The user's stored profile (array of samples).
     *
     * @return array Array of vectors extracted from the profile.
     */
    public static function profile_to_vectors($profile)
    {
        $vectors = [];
        foreach ($profile as $sample) {
            $vectors[] = self::sample_to_vector($sample);
        }
        return $vectors;
    }

    /**
     * Compares a given sample vector to a user's profile by Scaled Manhattan Distance comparator.
     *
     * @param array $sample_vector Vector from the current login attempt.
     * @param array $profile_vectors Array of profile vectors.
     *
     * @return float Normalized matching score (lower = better).
     */
    public static function keystrokeComparator($sample_vector, $profile_vectors)
    {
        $template_vector = self::profile_vectors_to_template($profile_vectors);
        $distance = 0.0;
        $total = 0;
        foreach ($sample_vector as $i => $sample_value) {
            $mean = $template_vector[$i]['mean'];
            $deviation = $template_vector[$i]['deviation'];
            if ($deviation === 0.0) {
                $deviation = 1;
            }

            if (!empty($mean) && !empty($deviation) && !empty($sample_value)) {

                $distance += abs((float)$sample_value - (float)$mean) / (float)$deviation;
                $total++;
            }
        }
        return $distance / $total;
    }

    /**
     * Computes a template vector (mean and standard deviation for each dimension)
     * from all profile vectors. Dimensions with insufficient valid data are excluded.
     *
     * @param array $profile_vectors List of vectors from profile samples.
     *
     * @return array Template vector containing mean and deviation per dimension.
     */
    public static function profile_vectors_to_template($profile_vectors)
    {
        if (empty($profile_vectors)) {
            return [];
        }

        $vector_length = count($profile_vectors[0]);
        foreach ($profile_vectors as $profile_vector) {
            if (count($profile_vector) != $vector_length) {
                return false;
            }
        }
        $template = [];
        for ($i = 0; $i < $vector_length; $i++) {
            $times = [];

            foreach ($profile_vectors as $profile_vector) {
                if ($profile_vector[$i] !== null) {
                    $times[] = $profile_vector[$i];
                }
            }

            $times_count = count($times);
            $required_count = (int) floor(count($profile_vectors) * self::REQUIRED_RATIO_OF_DEFINED_VALUES_PER_DIMENSION);

            $template[] = [
                'mean' => $times_count < $required_count ? null : self::mean($times),
                'deviation' => $times_count < $required_count ? null : self::standard_deviation($times),
            ];

        }
        return $template;
    }

    /**
     * Calculates the arithmetic mean of a list of values.
     *
     * @param array $values List of numeric values.
     *
     * @return float|null Mean value, or null if input is empty.
     */
    public static function mean(array $values)
    {
        $n = count($values);
        if ($n > 0) {
            return (float)array_sum($values) / $n;
        }
        return null;
    }

    /**
     * Calculates the mean absolute deviation of a list of values.
     *
     * @param array $values List of numeric values.
     *
     * @return float|null mean absolute deviation, or null if input is too short.
     */
    public static function mean_absolute_deviation(array $values)
    {
        $n = count($values);
        if ($n < 1) {
            return null;
        }
        $mean = self::mean($values);
        $sum = 0.0;
        foreach ($values as $value) {
            $sum += abs($value - $mean);
        }
        return $sum / $n;
    }

    /**
     * Calculates the standard deviation of a list of values.
     *
     * @param array $values List of numeric values.
     *
     * @return float|null Standard deviation, or null if input is too short.
     */
    public static function standard_deviation(array $values)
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
        return sqrt($sumSquaredDiffs / ($n));
    }

    /**
     * Computes the matching threshold for a user's keystroke dynamics profile.
     *
     * Uses a leave-one-out strategy to evaluate similarity scores between all profile vectors.
     * Based on the configured percentile, it selects a score that serves as the threshold
     * for determining whether a new sample matches the existing profile.
     *
     * @param array $profile_vectors The user's keystroke profile vectors.
     *
     * @return float The computed threshold score for matching.
     */
    public static function get_threshold($profile_vectors)
    {
        $scores = self::get_profile_vectors_scores($profile_vectors);

        $index = (int) floor(self::PROFILE_CALIBRATION_SAMPLE_COUNT * self::MATCHER_SCORE_THRESHOLD_PERCENTILE);

        return $scores[$index];
    }

    /**
     * Calculates similarity scores for all profile vectors using a leave-one-out approach.
     *
     * Each profile vector is compared against the remaining ones to simulate
     * a leave-one-out evaluation. Based on the results, a threshold is determined
     * so that a configured percentile of the samples would be accepted.
     *
     * @param array $profile_vectors The user's profile vectors.
     *
     * @return array Sorted array of scores from smallest to largest.
     */
    public static function get_profile_vectors_scores($profile_vectors)
    {
        $results = [];

        foreach ($profile_vectors as $index => $sample_vector) {

            $others = array_filter($profile_vectors, function ($_row, $i) use ($index) {
                return $i !== $index;
            }, ARRAY_FILTER_USE_BOTH);

            $others = array_values($others);

            $results[$index] = self::keystrokeComparator($sample_vector, $others);
        }

        sort($results);

        return $results;
    }


    /**
     * Updates the user's profile by replacing the oldest sample with the new one.
     *
     * @param int $user_id ID of the user.
     * @param array $sample New sample to insert into the profile.
     *
     * @return void
     */
    public static function update_profile($user_id, $sample)
    {
        $profile = self::get_user_keystroke_profile($user_id);
        array_shift($profile);
        $profile[] = $sample;
        self::store_user_keystroke_profile($user_id, $profile);
    }

    /**
     * Saves the given profile data into user meta.
     *
     * @param int $user_id ID of the user.
     * @param array $profile The profile data to store.
     *
     * @return void
     */
    public static function store_user_keystroke_profile($user_id, $profile)
    {
        update_user_meta($user_id, self::PROFILE_DATABASE_KEY, $profile);
    }

    /**
     * Handles the REST API request for storing a newly calibrated keystroke profile.
     *
     * Requires a valid nonce and a logged-in user. Saves the submitted profile and
     * associates the selected phrase with the current user.
     *
     * @param WP_REST_Request $request REST request containing profile and phrase ID.
     * @return WP_REST_Response|WP_Error Success message or error if validation fails.
     */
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
            'message' => __("Profile successfully updated.", 'ctufit2fakd'),
        ));

    }

    /**
     * Saves the selected phrase ID for the user after validating it exists in the DB.
     *
     * @param int $user_id ID of the user.
     * @param int $phrase_id ID of the phrase to store.
     * @return bool True on success, false if phrase does not exist.
     */
    public static function store_phrase_for_user($user_id, $phrase_id)
    {
        if (!self::get_phrase_by_id($phrase_id)) {
            return false;
        }
        update_user_meta($user_id, self::PHRASE_FOR_USER_DATABASE_KEY, $phrase_id);
        return true;
    }

    /**
     * Retrieves a phrase record from the database by its ID.
     *
     * @param int $phrase_id The ID of the phrase to retrieve.
     * @return object|null Phrase object if found, null otherwise.
     */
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

    public static function get_language_by_id($language_id){
        global $wpdb;

        $languages_table = $wpdb->prefix . self::LANGUAGES_OF_PHRASES_DB_KEY;

        $language = $wpdb->get_row($wpdb->prepare(
            "SELECT id, name, code FROM $languages_table WHERE id = %d",
            $language_id
        ));

        return $language ?: null;
    }

    /**
     * Handles the REST API request to get a new phrase for calibration.
     *
     * Selects a random phrase from the specified language,
     * optionally avoiding the current (old) phrase.
     *
     * @param WP_REST_Request $request Request with language code and optional old phrase ID.
     * @return WP_REST_Response New phrase data or error message.
     */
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
            'message' => esc_html__('No phrase found for the selected language.', 'ctufit2fakd')
        ));

    }

    /**
     * Selects a random phrase in the specified language.
     * Optionally excludes the given phrase ID from selection.
     *
     * @param string $language_code BCP 47 locale identifier (e.g. "en-US")
     * @param int|null $except_phrase_id Optional phrase ID to exclude.
     * @return object|null Selected phrase object or null if none found.
     */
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

    /**
     * Renders the 2FA verification page for keystroke dynamics.
     *
     * Loads the correct JS/CSS assets and passes all necessary variables
     * to the frontend via `wp_localize_script`.
     *
     * @param int $user_id ID of the user being verified.
     * @param string $use_email_url URL for switching to email-based verification.
     * @param string $nonce Nonce used for secure REST request.
     * @param string $redirect_url URL to redirect after successful verification.
     * @param bool $interim_login Whether this is an interim login flow.
     * @param string|bool $remember_me Value of remember_me checkbox, or false.
     *
     * @return void
     */
    public static function output_verify_page($user_id, $use_email_url, $nonce, $redirect_url, $interim_login, $remember_me)
    {

        $verify_url = self::get_rest_url_verify_keystroke();
        $user = get_user_by('id', $user_id);
        $user_login = $user->user_login;
        $phrase_object = self::get_phrase_for_user($user_id);
        $phrase_language = self::get_language_by_id($phrase_object->language_id);


        wp_enqueue_style('ctufit2fakd_keystroke_dynamics_form', CTUFIT2FAKD_PLUGIN_URL . 'assets/css/styles.css', array(), CTUFIT2FAKD_PLUGIN_VERSION);
        wp_enqueue_script('ctufit2fakd_messages', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/messages.js', array(), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_requests', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/requests.js', array('ctufit2fakd_messages'), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_keystroke', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/keystroke.js', array(), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_send_verify', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/send_verify.js', array('ctufit2fakd_messages', 'ctufit2fakd_keystroke', 'ctufit2fakd_requests'), CTUFIT2FAKD_PLUGIN_VERSION, true);

        $variables = array(
            'userLogin' => $user_login,
            'nonce' => $nonce,
            'verifyUrl' => esc_url($verify_url),
            'redirectUrl' => esc_url($redirect_url),
            'phrase' => $phrase_object->text,
            'typoRatioTolerance' => self::MAX_TYPO_RATIO,
            'phraseLocale' => $phrase_language->code,
            'tooManyTypoMessage' =>  esc_html__('Your input contains too many typos. Please try again.', 'ctufit2fakd')

    );
        if ($remember_me) {
            $variables['rememberMe'] = $remember_me;
        }

        wp_localize_script(
            'ctufit2fakd_send_verify',
            'ctufit2fakdVariables',
            $variables

        );
        $phrase = $phrase_object->text;

        require CTUFIT2FAKD_PLUGIN_DIR . 'templates/verify_keystroke.php';
    }

    /**
     * Returns the full REST API URL for keystroke verification.
     *
     * @return string REST endpoint URL.
     */
    public static function get_rest_url_verify_keystroke()
    {
        return rest_url(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE . self::REST_API_VERIFY_KEYSTROKE_ROUTE);
    }

    /**
     * Retrieves the phrase object currently assigned to the given user.
     *
     * @param int $user_id ID of the user.
     * @return object|null Phrase object, or null if none found.
     */
    public static function get_phrase_for_user($user_id)
    {

        $phrase_id = get_user_meta($user_id, self::PHRASE_FOR_USER_DATABASE_KEY, true);
        $phrase = self::get_phrase_by_id($phrase_id);
        return $phrase;
    }

    /**
     * Outputs the keystroke calibration page for the current user.
     *
     * If a phrase ID is present in the query string and valid, shows typing input.
     * Otherwise shows phrase selection screen.
     *
     * @return void
     */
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

    /**
     * Outputs the first step of calibration: phrase selection page.
     *
     * Enqueues scripts, loads all available languages, and renders the phrase selector template.
     *
     * @return void
     */
    public static function output_calibrate_profile_page_with_select_phrase()
    {
        $nonce = wp_create_nonce('wp_rest');
        $change_phrase_url = self::get_rest_url_change_phrase();
        wp_enqueue_style('ctufit2fakd_calibrate', CTUFIT2FAKD_PLUGIN_URL . 'assets/css/styles.css', array(), CTUFIT2FAKD_PLUGIN_VERSION);
        wp_enqueue_script('ctufit2fakd_messages', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/messages.js', array(), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_requests', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/requests.js', array('ctufit2fakd_messages'), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_select_phrase', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/select_phrase.js', array('ctufit2fakd_messages', 'ctufit2fakd_requests'), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_localize_script(
            'ctufit2fakd_select_phrase',
            'ctufit2fakdVariables',
            array(
                'nonce' => $nonce,
                'changePhraseUrl' => $change_phrase_url,
                'selectPhraseMessage' => esc_html__('You must select a phrase.', 'ctufit2fakd')
            )
        );
        $languages = self::get_all_phrases_languages();
        require CTUFIT2FAKD_PLUGIN_DIR . 'templates/calibrate_select_phrase.php';

    }

    /**
     * Returns the full REST URL for requesting a phrase change during calibration.
     *
     * @return string REST API endpoint URL.
     */
    public static function get_rest_url_change_phrase()
    {
        return rest_url(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE . self::REST_API_CALIBRATE_CHANGE_PHRASE_ROUTE);
    }

    /**
     * Retrieves all supported languages for keystroke calibration phrases.
     *
     * @return array List of language objects with ID, code, and name.
     */
    public static function get_all_phrases_languages()
    {
        global $wpdb;

        $table = $wpdb->prefix . self::LANGUAGES_OF_PHRASES_DB_KEY;

        $results = $wpdb->get_results("
            SELECT id, code, name
            FROM $table
            ORDER BY name ASC
        ");

        return $results;
    }

    /**
     * Determines the default phrase language based on the current site locale.
     *
     * Returns the first language code matching `get_locale()`, or null if none match.
     *
     * @return string|null Matching language code, or null if not found.
     */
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

    /**
     * Outputs the second step of calibration: typing input form.
     *
     * Loads JS/CSS assets and passes phrase and calibration parameters to the frontend.
     *
     * @param object $phrase_object Phrase object to display.
     * @return void
     */
    public static function output_calibrate_profile_page_with_typing_input($phrase_object)
    {

        $step = isset($_GET['phrase']) ? sanitize_text_field($_GET['phrase']) : null;
        $phrase = $phrase_object->text;
        $phrase_id = $phrase_object->id;
        $phrase_language = self::get_language_by_id($phrase_object->language_id);


        $user = wp_get_current_user();
        $nonce = wp_create_nonce('wp_rest');
        $calibrate_url = self::get_rest_url_calibrate();
        $exit_calibration_url = self::get_calibrate_page_url();

        wp_enqueue_style('ctufit2fakd_calibrate', CTUFIT2FAKD_PLUGIN_URL . 'assets/css/styles.css', array(), CTUFIT2FAKD_PLUGIN_VERSION);
        wp_enqueue_script('ctufit2fakd_messages', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/messages.js', array(), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_requests', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/requests.js', array('ctufit2fakd_messages'), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_keystroke', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/keystroke.js', array(), CTUFIT2FAKD_PLUGIN_VERSION, true);
        wp_enqueue_script('ctufit2fakd_send_calibrate', CTUFIT2FAKD_PLUGIN_URL . 'assets/js/send_calibrate.js', array('ctufit2fakd_messages', 'ctufit2fakd_keystroke', 'ctufit2fakd_requests'), CTUFIT2FAKD_PLUGIN_VERSION, true);


        wp_localize_script(
            'ctufit2fakd_send_calibrate',
            'ctufit2fakdVariables',
            array(
                'nonce' => $nonce,
                'calibrateUrl' => $calibrate_url,
                'phrase' => $phrase,
                'phraseId' => $phrase_id,
                'typoRatioTolerance' => self::MAX_TYPO_RATIO,
                'sampleCount' => self::PROFILE_CALIBRATION_SAMPLE_COUNT,
                'selectPhraseUrl' => self::get_calibrate_page_url(),
                'phraseLocale' => $phrase_language->code,
                'tooManyTypoMessage' =>  esc_html__('Your input contains too many typos. Please try again.', 'ctufit2fakd')

    )
        );


        require CTUFIT2FAKD_PLUGIN_DIR . 'templates/calibrate_typing_input.php';
    }

    /**
     * Returns the REST URL used to submit the final calibrated profile.
     *
     * @return string REST API endpoint URL.
     */
    public static function get_rest_url_calibrate()
    {
        return rest_url(CTUFIT2FAKD_Core::REST_API_ROUTE_NAMESPACE . self::REST_API_CALIBRATE_KEYSTROKE_ROUTE);
    }

    /**
     * Returns the admin page URL for the calibration screen.
     *
     * @return string Full admin URL with page slug.
     */
    public static function get_calibrate_page_url()
    {
        return add_query_arg(['page' => '2fa-keystroke-dynamics-calibrate'], admin_url('admin.php'));
    }

    /**
     * Initializes the plugin's database structure and inserts default phrases and languages.
     *
     * Creates two tables: one for supported languages, and one for the phrases.
     * Ensures no duplicates are created if data already exists.
     *
     * @return void
     */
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
                'language_code' => 'cs-CZ',
                'phrases' => [
                    'Zelený kůň běžel přes louku',
                    'Růžový míč spadl pod stůl',
                    'Modré auto stálo na parkovišti',
                    'Červené jablko leželo na stole',
                    'Tichý vítr foukal skrze listí',
                    'Káva byla příliš horká na pití',
                    'Student napsal test bez chyb',
                    'Babička pekla koláč v kuchyni',
                ],
            ],
            [
                'language_name' => 'English',
                'language_code' => 'en-US',
                'phrases' => [
                    'The green horse ran across the field',
                    'A pink ball fell under the table',
                    'She opened the window and looked outside',
                    'The quick brown fox jumps over the lazy dog',
                    'Typing slowly makes fewer mistakes',
                    'Coffee was too hot to drink quickly',
                    'A student completed the test without error',
                    'Grandma baked a pie in the kitchen',
                ],
            ],
            [
                'language_name' => 'Deutsch',
                'language_code' => 'de-DE',
                'phrases' => [
                    'Das grüne Pferd lief über das Feld',
                    'Ein rosa Ball fiel unter den Tisch',
                    'Sie öffnete das Fenster und sah hinaus',
                    'Der schnelle braune Fuchs springt über den faulen Hund',
                    'Langsames Tippen führt zu weniger Fehlern',
                    'Kaffee war zu heiß zum Trinken',
                    'Ein Schüler schrieb den Test fehlerfrei',
                    'Oma backte einen Kuchen in der Küche',
                ],
            ],
            [
                'language_name' => 'Français',
                'language_code' => 'fr-FR',
                'phrases' => [
                    'Le chat noir dort sur le canapé',
                    'Une pomme rouge tombe de l’arbre',
                    'Elle ouvre la fenêtre pour aérer la pièce',
                    'Le café est trop chaud pour être bu',
                    'Le vent souffle entre les feuilles vertes',
                    'Un étudiant a réussi l’examen sans erreur',
                    'Le gâteau est prêt dans la cuisine',
                    'La voiture bleue est garée devant la maison',
                ],
            ],
            [
                'language_name' => 'Español',
                'language_code' => 'es-ES',
                'phrases' => [
                    'El caballo verde corrió por el campo',
                    'La pelota rosa cayó debajo de la mesa',
                    'Abrió la ventana para ver la calle',
                    'El café estaba demasiado caliente para beber',
                    'El estudiante completó el examen sin errores',
                    'La abuela horneó un pastel en la cocina',
                    'El viento soplaba entre los árboles',
                    'El perro duerme en la alfombra azul',
                ],
            ],
            [
                'language_name' => 'Polski',
                'language_code' => 'pl-PL',
                'phrases' => [
                    'Zielony koń biegł przez łąkę',
                    'Różowa piłka spadła pod stół',
                    'Otworzyła okno, by zobaczyć ogród',
                    'Kawa była zbyt gorąca do picia',
                    'Student napisał test bez żadnych błędów',
                    'Babcia upiekła ciasto w kuchni',
                    'Wiatr szeleścił wśród liści drzew',
                    'Niebieski samochód stał na parkingu',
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
     * Removes user meta and database tables related to keystroke dynamics method.
     *
     * This method is intended to be called on plugin uninstall.
     *
     * @return void
     */
    public static function uninstall()
    {
        $user_meta_keys = array(
            self::PROFILE_DATABASE_KEY,
            self::PHRASE_FOR_USER_DATABASE_KEY,
            self::FAILED_ATTEMPTS_META_KEY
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

    /**
     * Returns the number of consecutive failed keystroke authentication attempts for the user.
     *
     * @param int $user_id User ID.
     * @return int Number of failed attempts.
     */
    public static function get_failed_auth_attempts($user_id) {
        $raw = get_user_meta($user_id, self::FAILED_ATTEMPTS_META_KEY, true);
        return is_numeric($raw) ? (int) $raw : 0;
    }

    /**
     * Increments the number of consecutive failed keystroke authentication attempts for the user.
     *
     * @param int $user_id User ID.
     * @return int The updated number of failed attempts.
     */
    public static function register_failed_auth_attempt($user_id) {
        $attempts = self::get_failed_auth_attempts($user_id) + 1;
        update_user_meta($user_id, self::FAILED_ATTEMPTS_META_KEY, $attempts);
        return $attempts;
    }

    /**
     * Resets the count of failed keystroke authentication attempts for the user.
     *
     * Should be called after successful authentication.
     *
     * @param int $user_id User ID.
     * @return void
     */
    public static function reset_failed_auth_attempts($user_id) {
        update_user_meta($user_id, self::FAILED_ATTEMPTS_META_KEY, 0);
    }

}