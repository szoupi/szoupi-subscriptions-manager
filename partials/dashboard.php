<?php


        if ( ! is_user_logged_in() ) {
            echo '<p>Πρέπει να συνδεθείς για να δεις τις άδειές σου.</p>';
        }

        $user_id = get_current_user_id();
        // echo $user_id;
        global $wpdb;
        $table_name = $wpdb->prefix . 'szoupi_sm_licences'; 

        $rows = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$table_name} 
            WHERE user_id = %d 
            ORDER BY date_expires DESC", $user_id ), ARRAY_A );

        if ( empty( $rows ) ) {
            echo '<p>Δεν βρέθηκαν άδειες για τον λογαριασμό σου.</p>';
        }

        // var_dump($rows);


?>

<div class="wrap">

    <div class="container-fluid">
        <header class="py-3 mb-3 border-bottom">
            <div class="container-fluid d-grid gap-3 align-items-center" style="grid-template-columns:  2fr 1fr;">
                <div>
                    <h2>My licenses</h2>
                    <br>

                </div>

            </div>



        </header>

        <table>
            <thead><tr><th>Κωδικός</th><th>Προϊόν</th><th>Λήγει</th><th>Κατάσταση</th></tr></thead><tbody>
                <?php
                    foreach ( $rows as $r ) {
                        $out = '<tr>';
                        $out .= '<td style="padding:6px;border:1px solid #ddd;">' . esc_html( $r['license_key'] ) . '</td>';
                        $out .= '<td style="padding:6px;border:1px solid #ddd;">' . esc_html( $r['product_id'] ) . '</td>';
                        $out .= '<td style="padding:6px;border:1px solid #ddd;">' . esc_html( $r['date_expires'] ) . '</td>';
                        $out .= '<td style="padding:6px;border:1px solid #ddd;">' . esc_html( $r['status'] ) . '</td>';
                        $out .= '</tr>';
                    }
                    echo $out;
                ?>
            </tbody>
        </table>


    </div> <!-- end container -->
</div> <!-- end wrap -->