<?php


        if ( ! is_user_logged_in() ) {
            echo '<p>Πρέπει να συνδεθείς για να δεις τις άδειές σου.</p>';
        }

        $user_id = get_current_user_id();
        // echo $user_id;
        global $wpdb;
        $table_name = $wpdb->prefix . 'szoupi_sm_licences'; 

        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table_name} 
            ORDER BY date_expires DESC"), ARRAY_A );

        if ( empty( $rows ) ) {
            echo '<p>' 
                . esc_html__( 'No licenses found for your account.', 'szoupi-subscriptions-manager' ) 
            . '</p>';
        }

?>

<div class="wrap">

    <div class="container-fluid">
        <header class="py-3 mb-3 border-bottom">
            <div class="container-fluid d-grid gap-3 align-items-center" style="grid-template-columns:  2fr 1fr;">
                <div>
                    <h2>Admin Dashboard - All licences</h2>
                    <br>
                </div>
            </div>
        </header>

        <table class="wp-list-table widefat fixed striped">
            <thead class="table-light">
                <tr>
                    <th><?php echo esc_html__( 'Name', 'szoupi-subscriptions-manager' ); ?></th>
                    <th><?php echo esc_html__( 'Email', 'szoupi-subscriptions-manager' ); ?></th>
                    <th><?php echo esc_html__( 'Product', 'szoupi-subscriptions-manager' ); ?></th>
                    <th><?php echo esc_html__( 'Code', 'szoupi-subscriptions-manager' ); ?></th>
                    <th><?php echo esc_html__( 'Expires', 'szoupi-subscriptions-manager' ); ?></th>
                    <th><?php echo esc_html__( 'Status', 'szoupi-subscriptions-manager' ); ?></th>     
                </tr>
            </thead>
            
            <tbody>
                <?php
                    foreach ( $rows as $r ) {
                        $out = '<tr>';
                            // $out .= '<td>' . esc_html( $r['product_id'] ) . '</td>';
                            $out .= '<td>' . esc_html( get_userdata( $r['user_id'] )->display_name ) . '</td>';
                            $out .= '<td>' . esc_html( get_userdata( $r['user_id'] )->user_email ) . '</td>';
                            $out .= '<td>' . esc_html(get_the_title( $r['product_id'] )) . '</td>';
                            $out .= '<td>' . esc_html( $r['license_key'] ) . '</td>';
                            $out .= '<td>' . esc_html( $r['date_expires'] ) . '</td>';
                            $out .= '<td>' . esc_html( $r['status'] ) . '</td>';
                        $out .= '</tr>';
                        echo $out;
                    }
                ?>
            </tbody>
        </table>



    </div> <!-- end container -->
</div> <!-- end wrap -->