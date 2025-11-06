<?php
/**
 * Plugin Name: Szoupi Subscriptions Manager
 * Description: Διαχειρίζεται ετήσιες άδειες για ψηφιακά προϊόντα (σύνδεση με Easy Digital Downloads).
 * Version: 1.1.0
 * Author: Szoupi
 * Text Domain: szoupi-subscriptions-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Szoupi_Subscriptions_Manager {
    private static $instance = null;
    private $table_name;

    public static function instance() {
        if ( self::$instance === null ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        global $wpdb;
        $this->table_name = $wpdb->prefix . 'szoupi_sm_licences'; 

        register_activation_hook( __FILE__, array( $this, 'on_activate' ) );
        register_uninstall_hook( __FILE__, array( 'Szoupi_Subscriptions_Manager', 'on_uninstall' ) );

        // Hook στο EDD όταν ολοκληρώνεται αγορά
        add_action( 'edd_complete_purchase', array( $this, 'handle_edd_complete_purchase' ) );

        // REST API endpoint για έλεγχο άδειας
        add_action( 'rest_api_init', array( $this, 'register_rest_routes' ) );

        // Shortcode για προβολή αδειών του τρέχοντος χρήστη
        // add_shortcode( 'szoupi_my_licenses', array( $this, 'shortcode_my_licenses' ) );



        // PLUGIN MENU
        add_action('admin_menu', function() {
            add_menu_page(
                'Szoupi Licenses',                 // Page title
                'Szoupi Licenses',                // Menu title
                'manage_options',                // Capability
                'szoupi-subscriptions-manager',           // Slug
                'szoupi_load_admin_dashboard_page',                            // Callback
                'dashicons-admin-network',    // Icon
                1                            // Position
            );
        });
        function szoupi_load_admin_dashboard_page(){
            require_once 'partials/dashboard-admin.php';
        }         

    

        // PAGE USER DASHBOARD
        add_action('admin_menu', function() {
            add_submenu_page('szoupi-subscriptions-manager',
                'My Licenses',              // Page title
                'My Licenses',              // Menu title
                'read',                       // Capability
                'user-dashboard',         // Slug
                'szoupi_load_user_dashboard_page', // Callback
            );
        });
        function szoupi_load_user_dashboard_page(){
            require_once 'partials/dashboard-user.php';
        }

    
    }


    public function on_activate() {
        $this->create_table();
    }

    public static function on_uninstall() {
        // global $wpdb;
        // $table = $wpdb->prefix . 'szoupi_sm_licences';
        // $wpdb->query( "DROP TABLE IF EXISTS {$table}" );
    }

    private function create_table() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE IF NOT EXISTS `{$this->table_name}` (
            `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            `user_id` bigint(20) unsigned NULL,
            `license_key` varchar(191) NOT NULL,
            `purchase_id` bigint(20) unsigned NOT NULL,
            `product_id` bigint(20) unsigned NULL,
            `date_created` datetime NOT NULL,
            `date_activated` datetime NULL,
            `date_expires` datetime NULL,
            `status` tinyint(1) NOT NULL DEFAULT '1',
            PRIMARY KEY (`id`),
            UNIQUE KEY `license_key` (`license_key`),
            KEY `user_id` (`user_id`),
            KEY `purchase_id` (`purchase_id`)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta( $sql );
    }

    /**
     * Χειριστής EDD όταν ολοκληρωθεί αγορά
     * Δημιουργεί άδεια για κάθε download στην αγορά.
     */
    public function handle_edd_complete_purchase( $payment_id ) {
        if ( ! function_exists( 'edd_get_payment_meta' ) ) {
            return;
        }

        $payment_meta = edd_get_payment_meta( $payment_id );
        $downloads = isset( $payment_meta['downloads'] ) ? $payment_meta['downloads'] : array();

        foreach ( $downloads as $dl ) {
            $download_id = isset( $dl['id'] ) ? absint( $dl['id'] ) : 0;
            $user_id = isset( $payment_meta['user_info']['id'] ) ? absint( $payment_meta['user_info']['id'] ) : 0;

            // Δημιούργησε κωδικό
            $license_key = $this->generate_license_key();

            // Ημερομηνίες
            $now = current_time( 'mysql' );
            $expires = date( 'Y-m-d H:i:s', strtotime( '+1 year', current_time( 'timestamp' ) ) );


            // TODO: Έλεγχος για υπάρχουσα άδεια για το ίδιο προϊόν/χρήστη αν χρειάζεται
            // οπότε πρέπει να γίνεται ενημέρωση αντί για εισαγωγή.
            // Αποθήκευση
            global $wpdb;
            $wpdb->insert(
                $this->table_name,
                array(
                    'user_id' => $user_id ? $user_id : null,
                    'license_key' => $license_key,
                    'purchase_id' => $payment_id,
                    'product_id' => $download_id,
                    'date_created' => $now,
                    'date_activated' => $now,
                    'date_expires' => $expires,
                    'status' => '1',
                ),
                array( '%d', '%s', '%d', '%d', '%s', '%s', '%s', '%s' )
            );

            // Στείλε email στον πελάτη με τον κωδικό (EDD email ή wp_mail)
            $this->send_license_email( $payment_meta, $license_key, $download_id, $expires );
        }
    }

    private function generate_license_key( $length = 24 ) {
        // Αξιόπιστος τυχαίος κωδικός
        if ( function_exists( 'wp_generate_password' ) ) {
            return strtoupper( wp_generate_password( $length, false, false ) );
        }
        return strtoupper( bin2hex( random_bytes( ceil( $length / 2 ) ) ) );
    }

    private function send_license_email( $payment_meta, $license_key, $download_id, $expires ) {
        // Εδώ χρησιμοποιείται απλό email. Μπορείς να αντικαταστήσεις με EDD emails APIs αν προτιμάς.
        $user_email = isset( $payment_meta['user_info']['email'] ) ? $payment_meta['user_info']['email'] : '';
        $user_name = isset( $payment_meta['user_info']['first_name'] ) ? $payment_meta['user_info']['first_name'] : '';

        if ( empty( $user_email ) ) {
            return;
        }

        $subject = sprintf( 'Η άδεια σου για το προϊόν %d', $download_id );
        $message = "Γεια $user_name,\n\nΕυχαριστούμε για την αγορά. Η άδειά σου:\n\nΚωδικός: $license_key\nΙσχύει έως: $expires\n\nΜπορείς να δεις/διαχειριστείς τις άδειές σου στο προφίλ σου.\n";

        wp_mail( $user_email, $subject, $message );
    }

    public function register_rest_routes() {
        register_rest_route( 'szoupi-sm/v1', '/license', array(
            array(
                'methods' => 'GET',
                'callback' => array( $this, 'rest_check_license' ),
                'args' => array(
                    'license_key' => array( 'required' => true ),
                ),
                'permission_callback' => '__return_true',
            ),
        ) );
    }

    public function rest_check_license($request) {
        $key = $request->get_param( 'license_key' );
        if ( empty( $key ) ) {
            return new WP_REST_Response( array( 'valid' => false ), 400 );
        }

        global $wpdb;
        $row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$this->table_name} WHERE license_key = %s LIMIT 1", $key ), ARRAY_A );

        if ( ! $row ) {
            return new WP_REST_Response( array( 'valid' => false ), 200 );
        }

        $now = current_time( 'mysql' );

        // check validity based on status and expiration date
        $valid = ( $row['status'] === '1' ) && ( strtotime( $row['date_expires'] ) > strtotime( $now ) );

        return new WP_REST_Response( array(
            'valid' => $valid,
            'license' => array(
                'id' => (int) $row['id'],
                'user_id' => (int) $row['user_id'],
                'product_id' => (int) $row['product_id'],
                'purchase_id' => (int) $row['purchase_id'],
                'date_expires' => $row['date_expires'],
                'status' => $row['status'],
            )
        ), 200 );
    }



}

Szoupi_Subscriptions_Manager::instance();

// End of plugin
