<?php
/**
 * Plugin Name: Pack Builder
 * Plugin URI:  https://brz.ma
 * Description: Permettez aux clients de créer des packs de lentilles personnalisés (2, 3, 4 ou 5 paires) avec des prix configurables dans l'admin. Ajoutez la shortcode [lens_pack_builder] sur n'importe quelle page.
 * Version:     3.1.0
 * Author:      Mohamed Bourza
 * Text Domain: pack-builder
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) exit;

define( 'LPB_VERSION', '3.1.0' );
define( 'LPB_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'LPB_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

/* ==========================================================================
   ACTIVATION
   ========================================================================== */
register_activation_hook( __FILE__, function() {
    if ( ! get_option( 'lpb_packs' ) ) {
        update_option( 'lpb_packs', [
            ['pairs' => 2, 'price' => 49.99,  'label' => 'Pack 2 Paires', 'enabled' => true],
            ['pairs' => 3, 'price' => 69.99,  'label' => 'Pack 3 Paires', 'enabled' => true],
            ['pairs' => 4, 'price' => 89.99,  'label' => 'Pack 4 Paires', 'enabled' => true],
            ['pairs' => 5, 'price' => 109.99, 'label' => 'Pack 5 Paires', 'enabled' => true],
        ]);
    }
    if ( ! get_option( 'lpb_excluded_products' ) ) {
        update_option( 'lpb_excluded_products', [] );
    }
    if ( ! get_option( 'lpb_pack_images' ) ) {
        update_option( 'lpb_pack_images', [2 => '', 3 => '', 4 => '', 5 => ''] );
    }
});

/* ==========================================================================
   ADMIN MENU & SETTINGS PAGE
   ========================================================================== */
add_action( 'admin_menu', function() {
    add_options_page(
        'Pack Builder',
        'Pack Builder',
        'manage_options',
        'pack-builder',
        'lpb_settings_page'
    );
});

// Enqueue media uploader on our settings page
add_action( 'admin_enqueue_scripts', function( $hook ) {
    if ( $hook !== 'settings_page_pack-builder' ) return;
    wp_enqueue_media();
    wp_enqueue_script( 'lpb-admin-media', LPB_PLUGIN_URL . 'assets/lpb-admin.js', ['jquery'], LPB_VERSION, true );
});

function lpb_settings_page() {
    if ( ! current_user_can( 'manage_options' ) ) return;

    if ( isset( $_POST['lpb_save'] ) && check_admin_referer( 'lpb_settings' ) ) {
        $packs = [];
        $pack_images = [];
        foreach ( [2, 3, 4, 5] as $p ) {
            $packs[] = [
                'pairs'   => $p,
                'price'   => floatval( $_POST["lpb_price_{$p}"] ?? 0 ),
                'label'   => sanitize_text_field( $_POST["lpb_label_{$p}"] ?? "Pack {$p} Paires" ),
                'enabled' => isset( $_POST["lpb_enabled_{$p}"] ),
            ];
            $pack_images[$p] = esc_url_raw( $_POST["lpb_image_{$p}"] ?? '' );
        }

        $excluded_products = isset( $_POST['lpb_excluded_products'] ) ?
            array_map( 'intval', (array) $_POST['lpb_excluded_products'] ) : [];

        update_option( 'lpb_packs', $packs );
        update_option( 'lpb_pack_images', $pack_images );
        update_option( 'lpb_currency_symbol', sanitize_text_field( $_POST['lpb_currency_symbol'] ?? '€' ) );
        update_option( 'lpb_add_to_cart_text', sanitize_text_field( $_POST['lpb_add_to_cart_text'] ?? 'Ajouter le pack au panier' ) );
        update_option( 'lpb_woo_product_id', intval( $_POST['lpb_woo_product_id'] ?? 0 ) );
        update_option( 'lpb_excluded_products', $excluded_products );

        echo '<div class="notice notice-success"><p><strong>Paramètres enregistrés.</strong></p></div>';
    }

    $packs             = get_option( 'lpb_packs', [] );
    $pack_images       = get_option( 'lpb_pack_images', [2=>'',3=>'',4=>'',5=>''] );
    $currency          = get_option( 'lpb_currency_symbol', '€' );
    $btn_text          = get_option( 'lpb_add_to_cart_text', 'Ajouter le pack au panier' );
    $woo_product_id    = get_option( 'lpb_woo_product_id', 0 );
    $excluded_products = get_option( 'lpb_excluded_products', [] );

    $pack_map = [];
    foreach ( $packs as $pk ) $pack_map[ $pk['pairs'] ] = $pk;

    $all_products = [];
    if ( function_exists( 'wc_get_products' ) ) {
        $all_products = wc_get_products(['limit'=>-1,'status'=>'publish','orderby'=>'name','order'=>'ASC']);
    }
    ?>
    <div class="wrap">
        <h1>🕶️ Pack Builder — Paramètres</h1>
        <p>Configurez vos options de pack. Utilisez la shortcode <code>[lens_pack_builder]</code> sur n'importe quelle page ou article.</p>

        <form method="post">
            <?php wp_nonce_field( 'lpb_settings' ); ?>

            <h2>Tarification & Images des packs</h2>
            <p class="description">Pour chaque pack, uploadez une image qui sera affichée <strong>seule</strong> dans l'onglet (elle remplace le texte). Taille recommandée : <strong>300×160 px</strong>.</p>
            <table class="widefat" style="max-width:800px; margin-top:12px;">
                <thead>
                    <tr>
                        <th>Paires</th>
                        <th>Activé</th>
                        <th>Libellé (interne)</th>
                        <th>Prix (<?php echo esc_html($currency); ?>)</th>
                        <th>Image de l'onglet</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ( [2,3,4,5] as $p ) :
                    $pk  = $pack_map[$p] ?? ['pairs'=>$p,'price'=>0,'label'=>"Pack {$p} Paires",'enabled'=>true];
                    $img = $pack_images[$p] ?? '';
                ?>
                    <tr>
                        <td><strong><?php echo $p; ?> paires</strong></td>
                        <td><input type="checkbox" name="lpb_enabled_<?php echo $p; ?>" <?php checked($pk['enabled']); ?>></td>
                        <td><input type="text" name="lpb_label_<?php echo $p; ?>" value="<?php echo esc_attr($pk['label']); ?>" style="width:160px"></td>
                        <td><input type="number" step="0.01" min="0" name="lpb_price_<?php echo $p; ?>" value="<?php echo esc_attr($pk['price']); ?>" style="width:90px"></td>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                <?php if ( $img ) : ?>
                                    <img src="<?php echo esc_url($img); ?>" style="height:50px; border-radius:4px; border:1px solid #ddd;" class="lpb-img-preview-<?php echo $p; ?>">
                                <?php else : ?>
                                    <img src="" style="height:50px; border-radius:4px; border:1px solid #ddd; display:none;" class="lpb-img-preview-<?php echo $p; ?>">
                                <?php endif; ?>
                                <div>
                                    <input type="hidden" name="lpb_image_<?php echo $p; ?>" value="<?php echo esc_url($img); ?>" class="lpb-img-url-<?php echo $p; ?>">
                                    <button type="button" class="button lpb-upload-btn" data-pack="<?php echo $p; ?>">
                                        <?php echo $img ? 'Changer l\'image' : 'Uploader une image'; ?>
                                    </button>
                                    <?php if ( $img ) : ?>
                                        <button type="button" class="button lpb-remove-btn" data-pack="<?php echo $p; ?>" style="margin-left:4px; color:#a00;">Supprimer</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>

            <h2>Paramètres généraux</h2>
            <table class="form-table" style="max-width:700px">
                <tr>
                    <th>Symbole de la devise</th>
                    <td><input type="text" name="lpb_currency_symbol" value="<?php echo esc_attr($currency); ?>" style="width:60px"></td>
                </tr>
                <tr>
                    <th>Texte du bouton d'ajout au panier</th>
                    <td><input type="text" name="lpb_add_to_cart_text" value="<?php echo esc_attr($btn_text); ?>" style="width:280px"></td>
                </tr>
                <tr>
                    <th>ID du produit de base WooCommerce <small>(optionnel)</small></th>
                    <td>
                        <input type="number" name="lpb_woo_product_id" value="<?php echo esc_attr($woo_product_id); ?>" style="width:120px">
                        <p class="description"><strong>Optionnel.</strong> Si défini, le plugin ajoute ce seul produit au panier au prix du pack. <strong>Laissez à 0</strong> pour ajouter chaque lentille individuellement à un prix proratisé.</p>
                    </td>
                </tr>
                <tr>
                    <th>Produits à exclure</th>
                    <td>
                        <select name="lpb_excluded_products[]" multiple style="width:100%; max-width:400px; height:200px;">
                            <?php foreach ( $all_products as $product ) :
                                $selected = in_array( $product->get_id(), $excluded_products ) ? 'selected' : '';
                            ?>
                                <option value="<?php echo $product->get_id(); ?>" <?php echo $selected; ?>>
                                    <?php echo esc_html( $product->get_name() ); ?> (<?php echo wc_price( $product->get_price() ); ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="description"><strong>Maintenez Ctrl (Cmd sur Mac)</strong> pour sélectionner plusieurs produits.</p>
                    </td>
                </tr>
            </table>

            <p><input type="submit" name="lpb_save" class="button button-primary" value="Enregistrer les paramètres"></p>
        </form>

        <hr>
        <h2>Comment utiliser</h2>
        <ol>
            <li>Uploadez une image pour chaque pack ci-dessus (taille recommandée : 300×160 px).</li>
            <li>Placez <code>[lens_pack_builder]</code> sur n'importe quelle page.</li>
            <li>L'image s'affichera seule dans chaque onglet de pack — sans texte superposé.</li>
        </ol>
    </div>
    <?php
}

/* ==========================================================================
   SHORTCODE
   ========================================================================== */
add_shortcode( 'lens_pack_builder', 'lpb_render_shortcode' );

function lpb_render_shortcode( $atts ) {
    $packs             = get_option( 'lpb_packs', [] );
    $pack_images       = get_option( 'lpb_pack_images', [2=>'',3=>'',4=>'',5=>''] );
    $currency          = get_option( 'lpb_currency_symbol', '€' );
    $btn_text          = get_option( 'lpb_add_to_cart_text', 'Ajouter le pack au panier' );
    $woo_product_id    = intval( get_option( 'lpb_woo_product_id', 0 ) );
    $excluded_products = get_option( 'lpb_excluded_products', [] );

    $active_packs = array_values( array_filter( $packs, function($p) {
        return isset($p['enabled']) && $p['enabled'] === true;
    }));

    if ( empty( $active_packs ) ) {
        return '<p>Aucun pack configuré pour le moment. Veuillez visiter <strong>Réglages → Pack Builder</strong>.</p>';
    }

    // Attach image URL to each pack
    foreach ( $active_packs as &$pk ) {
        $pk['image'] = $pack_images[ $pk['pairs'] ] ?? '';
    }
    unset($pk);

    $products = [];
    if ( function_exists( 'wc_get_products' ) ) {
        $args = ['limit'=>-1,'status'=>'publish','stock_status'=>'instock'];
        if ( ! empty( $excluded_products ) ) $args['exclude'] = $excluded_products;
        $wc_products = wc_get_products( $args );
        foreach ( $wc_products as $prod ) {
            $img_id  = $prod->get_image_id();
            $img_url = $img_id ? wp_get_attachment_image_url( $img_id, 'thumbnail' ) : wc_placeholder_img_src('thumbnail');
            $products[] = [
                'id'        => $prod->get_id(),
                'name'      => $prod->get_name(),
                'price'     => wp_strip_all_tags( wc_price( $prod->get_price() ) ),
                'price_raw' => $prod->get_price(),
                'image'     => $img_url,
                'sku'       => $prod->get_sku(),
            ];
        }
    }

    $packs_json    = wp_json_encode( $active_packs,  JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
    $products_json = wp_json_encode( $products,      JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
    $nonce         = wp_create_nonce( 'lpb_add_to_cart' );

    ob_start();
    ?>
    <div id="lpb-root" class="lpb-wrap"
         data-packs='<?php echo esc_attr($packs_json); ?>'
         data-products='<?php echo esc_attr($products_json); ?>'
         data-currency="<?php echo esc_attr($currency); ?>"
         data-btn="<?php echo esc_attr($btn_text); ?>"
         data-nonce="<?php echo $nonce; ?>"
         data-product-id="<?php echo $woo_product_id; ?>">
        <div class="lpb-loading">
            <p style="color:#888; text-align:center; padding:40px;">Chargement du constructeur de pack…</p>
        </div>
    </div>
    <?php
    wp_enqueue_style(  'lpb-style',  LPB_PLUGIN_URL . 'assets/lpb.css', [], LPB_VERSION );
    wp_enqueue_script( 'lpb-script', LPB_PLUGIN_URL . 'assets/lpb.js',  ['jquery'], LPB_VERSION, true );
    wp_localize_script( 'lpb-script', 'lpbAjax', [
        'url'          => admin_url( 'admin-ajax.php' ),
        'nonce'        => $nonce,
        'fragmentsUrl' => add_query_arg( ['wc-ajax'=>'get_refreshed_fragments'], home_url('/') ),
    ]);
    return ob_get_clean();
}

/* ==========================================================================
   AJAX: ADD TO CART
   ========================================================================== */
add_action( 'wp_ajax_lpb_add_to_cart',        'lpb_ajax_add_to_cart' );
add_action( 'wp_ajax_nopriv_lpb_add_to_cart', 'lpb_ajax_add_to_cart' );

function lpb_ajax_add_to_cart() {
    check_ajax_referer( 'lpb_add_to_cart', 'nonce' );

    if ( ! function_exists( 'WC' ) ) {
        wp_send_json_error( ['message' => 'WooCommerce n\'est pas actif.'] );
        return;
    }

    $base_product_id = intval( get_option( 'lpb_woo_product_id', 0 ) );
    $pack_pairs      = intval( $_POST['pack_pairs'] ?? 0 );
    $selections      = array_map( 'intval', (array)( $_POST['selections'] ?? [] ) );
    $pack_label      = sanitize_text_field( $_POST['pack_label'] ?? '' );
    $pack_price      = floatval( $_POST['pack_price'] ?? 0 );

    if ( $pack_pairs < 1 || count( $selections ) !== $pack_pairs ) {
        wp_send_json_error( ['message' => 'Données de pack invalides.'] );
        return;
    }

    foreach ( $selections as $pid ) {
        $prod = wc_get_product( $pid );
        if ( ! $prod || ! $prod->is_purchasable() ) {
            wp_send_json_error( ['message' => "Lentille ID {$pid} non disponible."] );
            return;
        }
    }

    if ( $base_product_id ) {
        $key = WC()->cart->add_to_cart( $base_product_id, 1, 0, [], [
            'lpb_pack_pairs' => $pack_pairs,
            'lpb_pack_label' => $pack_label,
            'lpb_pack_price' => $pack_price,
            'lpb_selections' => $selections,
            'lpb_mode'       => 'base',
        ]);
        if ( $key ) wp_send_json_success( ['message'=>'Pack ajouté !','cart_url'=>wc_get_cart_url()] );
        else        wp_send_json_error( ['message'=>'Impossible d\'ajouter au panier.'] );
        return;
    }

    $unit_price = $pack_pairs > 0 ? round( $pack_price / $pack_pairs, 2 ) : $pack_price;
    $pack_group = uniqid( 'lpb_', true );
    $added_keys = [];

    foreach ( $selections as $i => $pid ) {
        $key = WC()->cart->add_to_cart( $pid, 1, 0, [], [
            'lpb_pack_pairs' => $pack_pairs,
            'lpb_pack_label' => $pack_label,
            'lpb_pack_price' => $unit_price,
            'lpb_pack_group' => $pack_group,
            'lpb_pair_index' => $i + 1,
            'lpb_mode'       => 'prorated',
        ]);
        if ( ! $key ) {
            foreach ( $added_keys as $k ) WC()->cart->remove_cart_item( $k );
            wp_send_json_error( ['message'=>"Impossible d'ajouter la lentille ID {$pid}."] );
            return;
        }
        $added_keys[] = $key;
    }

    wp_send_json_success( ['message'=>'Pack ajouté !','cart_url'=>wc_get_cart_url()] );
}

/* ==========================================================================
   WOOCOMMERCE: CART & ORDER META
   ========================================================================== */
add_filter( 'woocommerce_get_item_data', function( $data, $cart_item ) {
    if ( ! isset( $cart_item['lpb_pack_label'] ) ) return $data;
    $mode = $cart_item['lpb_mode'] ?? 'base';
    $data[] = ['name'=>'Pack','value'=>esc_html($cart_item['lpb_pack_label'])];
    if ( $mode === 'base' && isset( $cart_item['lpb_selections'] ) ) {
        foreach ( $cart_item['lpb_selections'] as $i => $pid ) {
            $prod = wc_get_product( $pid );
            if ( $prod ) $data[] = ['name'=>'Lentille '.($i+1),'value'=>esc_html($prod->get_name())];
        }
    } elseif ( $mode === 'prorated' && isset( $cart_item['lpb_pair_index'] ) ) {
        $data[] = ['name'=>'Paire','value'=>'Paire '.intval($cart_item['lpb_pair_index']).' sur '.intval($cart_item['lpb_pack_pairs'])];
    }
    return $data;
}, 10, 2 );

add_action( 'woocommerce_before_calculate_totals', function( $cart ) {
    if ( is_admin() && ! defined('DOING_AJAX') ) return;
    foreach ( $cart->get_cart() as $item ) {
        if ( isset( $item['lpb_pack_price'] ) ) $item['data']->set_price( floatval($item['lpb_pack_price']) );
    }
}, 10 );

add_action( 'woocommerce_checkout_create_order_line_item', function( $item, $cart_item_key, $values, $order ) {
    if ( ! isset( $values['lpb_pack_label'] ) ) return;
    $mode = $values['lpb_mode'] ?? 'base';
    $item->add_meta_data( 'Pack', $values['lpb_pack_label'], true );
    if ( $mode === 'base' && isset( $values['lpb_selections'] ) ) {
        foreach ( $values['lpb_selections'] as $i => $pid ) {
            $prod = wc_get_product($pid);
            if ( $prod ) $item->add_meta_data( 'Lentille '.($i+1), $prod->get_name(), true );
        }
    } elseif ( $mode === 'prorated' && isset( $values['lpb_pair_index'] ) ) {
        $item->add_meta_data( 'Paire', 'Paire '.intval($values['lpb_pair_index']).' sur '.intval($values['lpb_pack_pairs']), true );
    }
}, 10, 4 );

add_filter( 'woocommerce_hidden_order_itemmeta', function( $keys ) {
    return array_merge( $keys, [
        'lpb_pack_pairs','lpb_pack_price','lpb_pack_group','lpb_pair_index','lpb_selections','lpb_mode',
    ]);
});

/* ==========================================================================
   CREATE ASSET FILES
   ========================================================================== */
add_action( 'init', 'lpb_create_asset_files' );

function lpb_create_asset_files() {
    $assets_dir = LPB_PLUGIN_DIR . 'assets';
    if ( ! file_exists( $assets_dir ) ) wp_mkdir_p( $assets_dir );

    // ── Admin JS for media uploader ──────────────────────────────────────
    $admin_js = $assets_dir . '/lpb-admin.js';
    if ( ! file_exists( $admin_js ) ) {
        file_put_contents( $admin_js, <<<'JS'
jQuery(function($){
    // Upload button
    $(document).on('click', '.lpb-upload-btn', function(e){
        e.preventDefault();
        var pack = $(this).data('pack');
        var btn  = $(this);
        var frame = wp.media({
            title: 'Choisir l\'image du pack',
            button: { text: 'Utiliser cette image' },
            multiple: false
        });
        frame.on('select', function(){
            var attachment = frame.state().get('selection').first().toJSON();
            $('.lpb-img-url-' + pack).val(attachment.url);
            var preview = $('.lpb-img-preview-' + pack);
            preview.attr('src', attachment.url).show();
            btn.text('Changer l\'image');
            // Show remove button if not present
            if (!btn.next('.lpb-remove-btn').length) {
                btn.after('<button type="button" class="button lpb-remove-btn" data-pack="' + pack + '" style="margin-left:4px;color:#a00;">Supprimer</button>');
            }
        });
        frame.open();
    });

    // Remove button
    $(document).on('click', '.lpb-remove-btn', function(e){
        e.preventDefault();
        var pack = $(this).data('pack');
        $('.lpb-img-url-' + pack).val('');
        $('.lpb-img-preview-' + pack).attr('src','').hide();
        $('.lpb-upload-btn[data-pack="' + pack + '"]').text('Uploader une image');
        $(this).remove();
    });
});
JS
        );
    }

    // ── CSS ──────────────────────────────────────────────────────────────
    $css_file = $assets_dir . '/lpb.css';
    if ( ! file_exists( $css_file ) ) {
        file_put_contents( $css_file, <<<'CSS'
/* Pack Builder — lpb.css */
:root {
    --lpb-primary: #1f1f1f;
    --lpb-accent:  #979797;
    --lpb-border:  #dddddd;
    --lpb-bg:      #f5f5f5;
    --lpb-white:   #ffffff;
    --lpb-text:    #222222;
    --lpb-muted:   #777777;
    --lpb-success: #333333;
    --lpb-radius:  12px;
    --lpb-shadow:  0 1px 3px rgba(0,0,0,.12), 0 4px 12px rgba(0,0,0,.08);
}
.lpb-wrap * { box-sizing: border-box; }
.lpb-wrap {
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
    color: var(--lpb-text);
    max-width: 960px;
    margin: 0 auto 2em;
}
.lpb-loading { min-height:200px; display:flex; align-items:center; justify-content:center; }

/* ── Pack tabs ── */
.lpb-pack-tabs { display:flex; gap:12px; margin-bottom:28px; flex-wrap:wrap; }

.lpb-tab {
    flex: 1 1 auto;
    min-width: 140px;
    border: 2px solid var(--lpb-border);
    border-radius: 8px;
    background: var(--lpb-white);
    padding: 0;
    cursor: pointer;
    text-align: center;
    transition: border-color .2s, box-shadow .2s, transform .15s;
    overflow: hidden;
    position: relative;
}
.lpb-tab:hover { border-color: var(--lpb-accent); box-shadow: var(--lpb-shadow); }
.lpb-tab.active { border-color: #000; box-shadow: none; }

/* Image-only tab */
.lpb-tab-img {
    display: block;
    width: 100%;
    height: auto;
    object-fit: cover;
    pointer-events: none;
    border-radius: 6px;
}

/* Fallback text tab (no image) */
.lpb-tab-text {
    padding: 16px 12px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
}
.lpb-tab-pairs { font-size:2rem; font-weight:800; line-height:1; color:var(--lpb-primary); }
.lpb-tab-label { font-size:.78rem; color:var(--lpb-muted); text-transform:uppercase; letter-spacing:.05em; }
.lpb-tab-price { font-size:1rem; font-weight:700; color:var(--lpb-primary); }

/* ── Slots ── */
.lpb-slots {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px,1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.lpb-slot {
    border: 2px dashed var(--lpb-border);
    border-radius: var(--lpb-radius);
    background: var(--lpb-white);
    padding: 20px 16px;
    text-align: center;
    transition: border-color .2s;
    min-height: 120px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 8px;
}
.lpb-slot.filled { border-color:var(--lpb-success); border-style:solid; }
.lpb-slot-number { font-size:.7rem; text-transform:uppercase; letter-spacing:.08em; color:var(--lpb-muted); }
.lpb-slot-thumb { width:52px; height:52px; border-radius:8px; object-fit:cover; border:1px solid var(--lpb-border); }
.lpb-slot-name { font-size:.82rem; font-weight:600; color:var(--lpb-text); max-width:100%; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.lpb-slot-actions { display:flex; gap:6px; margin-top:4px; }
.lpb-btn-choose, .lpb-btn-clear { border:none; border-radius:6px; padding:6px 12px; font-size:.78rem; font-weight:600; cursor:pointer; transition:opacity .2s; }
.lpb-btn-choose { background:#333; color:#fff; }
.lpb-btn-choose:hover { opacity:.85; }
.lpb-btn-clear  { background:#ddd; color:#000; }
.lpb-btn-clear:hover { opacity:.85; }
.lpb-slot-placeholder { font-size:.83rem; color:var(--lpb-muted); }

/* ── Progress ── */
.lpb-progress-wrap { margin-bottom:20px; }
.lpb-progress-label { display:flex; justify-content:space-between; font-size:.82rem; color:var(--lpb-muted); margin-bottom:6px; }
.lpb-progress-bar { height:6px; background:var(--lpb-border); border-radius:99px; overflow:hidden; }
.lpb-progress-fill { height:100%; background:#333; border-radius:99px; transition:width .35s ease; }

/* ── CTA ── */
.lpb-cta {
    width:100%; padding:16px; border:none; border-radius:var(--lpb-radius);
    font-size:1rem; font-weight:700; letter-spacing:.04em; text-transform:uppercase;
    cursor:pointer; transition:background .2s, transform .15s, opacity .2s;
}
.lpb-cta:enabled { background:var(--lpb-primary); color:#fff; }
.lpb-cta:enabled:hover { background:#333; transform:translateY(-1px); }
.lpb-cta:disabled { background:var(--lpb-border); color:var(--lpb-muted); cursor:not-allowed; }

/* ── Info ── */
.lpb-info { display:flex; align-items:center; gap:10px; background:#f0f0f0; border:1px solid #ccc; border-radius:8px; padding:12px 16px; margin:16px 0; font-size:.85rem; color:#333; }
.lpb-info-icon { font-size:1.1rem; }

/* ── Modal ── */
.lpb-modal-overlay { position:fixed; inset:0; background:rgba(0,0,0,.7); z-index:99999; display:flex; align-items:center; justify-content:center; padding:20px; animation:lpbFadeIn .2s ease; }
@keyframes lpbFadeIn { from{opacity:0} to{opacity:1} }
.lpb-modal { background:var(--lpb-white); border-radius:16px; width:100%; max-width:640px; max-height:80vh; display:flex; flex-direction:column; box-shadow:0 20px 60px rgba(0,0,0,.3); animation:lpbSlideUp .25s ease; }
@keyframes lpbSlideUp { from{transform:translateY(30px);opacity:0} to{transform:translateY(0);opacity:1} }
.lpb-modal-head { padding:20px 24px 16px; border-bottom:1px solid var(--lpb-border); display:flex; align-items:center; justify-content:space-between; }
.lpb-modal-head h3 { margin:0; font-size:1.1rem; }
.lpb-modal-close { background:none; border:none; font-size:1.4rem; cursor:pointer; color:var(--lpb-muted); line-height:1; padding:4px; }
.lpb-modal-search { padding:14px 24px; border-bottom:1px solid var(--lpb-border); }
.lpb-modal-search input { width:100%; padding:10px 14px; border:1px solid var(--lpb-border); border-radius:8px; font-size:.9rem; outline:none; transition:border-color .2s; }
.lpb-modal-search input:focus { border-color:var(--lpb-primary); }
.lpb-modal-list { overflow-y:auto; flex:1; padding:12px; display:flex; flex-direction:column; gap:6px; }
.lpb-product-row { display:flex; align-items:center; gap:12px; padding:10px 12px; border-radius:8px; cursor:pointer; transition:background .15s; }
.lpb-product-row:hover { background:var(--lpb-bg); }
.lpb-product-row img { width:44px; height:44px; border-radius:8px; object-fit:cover; border:1px solid var(--lpb-border); flex-shrink:0; }
.lpb-product-info { flex:1; overflow:hidden; }
.lpb-product-name { font-weight:600; font-size:.88rem; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.lpb-product-sku { font-size:.75rem; color:var(--lpb-muted); }
.lpb-product-price { font-weight:700; font-size:.88rem; color:var(--lpb-primary); white-space:nowrap; }
.lpb-empty-products { text-align:center; padding:32px; color:var(--lpb-muted); font-size:.9rem; }

/* ── Toast ── */
.lpb-toast { position:fixed; bottom:28px; left:50%; transform:translateX(-50%) translateY(80px); background:#222; color:#fff; border-radius:8px; padding:12px 24px; font-size:.9rem; font-weight:600; z-index:100000; transition:transform .3s ease; pointer-events:none; white-space:nowrap; box-shadow:0 4px 12px rgba(0,0,0,.15); }
.lpb-toast.show { transform:translateX(-50%) translateY(0); }
.lpb-toast.success { background:#333; }
.lpb-toast.error   { background:#666; }

@media (max-width:480px) {
    .lpb-tab { min-width:100px; }
    .lpb-slots { grid-template-columns:1fr 1fr; }
}
CSS
        );
    }

    // ── JS ───────────────────────────────────────────────────────────────
    $js_file = $assets_dir . '/lpb.js';
    if ( ! file_exists( $js_file ) ) {
        file_put_contents( $js_file, <<<'JS'
/* Pack Builder — lpb.js */
(function () {
    "use strict";

    document.addEventListener("DOMContentLoaded", function () {
        const root = document.getElementById("lpb-root");
        if (!root) return;

        let packs = [], products = [];
        try {
            packs    = JSON.parse(root.dataset.packs    || "[]");
            products = JSON.parse(root.dataset.products || "[]");
        } catch (e) {
            console.error("Pack Builder: Error parsing data", e);
            root.innerHTML = "<p style='color:red;text-align:center;padding:40px;'>Erreur de chargement. Rafraîchissez la page.</p>";
            return;
        }

        const currency  = root.dataset.currency || "€";
        const btnText   = root.dataset.btn      || "Ajouter le pack au panier";

        let activePack = packs[0] || null;
        let selections  = [];
        let modalSlot   = null;
        let searchQuery = "";

        function initSelections() {
            selections = Array(activePack ? activePack.pairs : 0).fill(null);
        }

        function render() {
            root.innerHTML = buildHTML();
            attachEvents();
        }

        function buildHTML() {
            if (!activePack) return "<p>Aucun pack disponible.</p>";
            return buildTabs() + buildProgress() + buildSlots() + buildInfo() + buildCTA();
        }

        /* ── Tabs: image-only if image URL present, fallback to text ── */
        function buildTabs() {
            return '<div class="lpb-pack-tabs">' +
                packs.map(function(pk) {
                    var inner = '';
                    if (pk.image) {
                        inner = '<img class="lpb-tab-img" src="' + escapeHtml(pk.image) + '" alt="' + escapeHtml(pk.label) + '" loading="lazy">';
                    } else {
                        inner = '<div class="lpb-tab-text">' +
                            '<div class="lpb-tab-pairs">' + pk.pairs + '</div>' +
                            '<div class="lpb-tab-label">Paires</div>' +
                            '<div class="lpb-tab-price">' + pk.price + ' ' + currency + '</div>' +
                            '</div>';
                    }
                    return '<div class="lpb-tab ' + (pk === activePack ? 'active' : '') + '" data-pairs="' + pk.pairs + '">' + inner + '</div>';
                }).join('') +
            '</div>';
        }

        function buildProgress() {
            var filled = selections.filter(Boolean).length;
            var total  = activePack ? activePack.pairs : 0;
            var pct    = total ? Math.round((filled / total) * 100) : 0;
            return '<div class="lpb-progress-wrap">' +
                '<div class="lpb-progress-label"><span>Vos sélections</span><span>' + filled + ' / ' + total + '</span></div>' +
                '<div class="lpb-progress-bar"><div class="lpb-progress-fill" style="width:' + pct + '%"></div></div>' +
                '</div>';
        }

        function buildSlots() {
            if (!activePack) return "";
            return '<div class="lpb-slots">' +
                selections.map(function(sel, i) {
                    if (sel) {
                        return '<div class="lpb-slot filled">' +
                            '<div class="lpb-slot-number">Paire ' + (i+1) + '</div>' +
                            '<img class="lpb-slot-thumb" src="' + escapeHtml(sel.image) + '" alt="' + escapeHtml(sel.name) + '" loading="lazy">' +
                            '<div class="lpb-slot-name" title="' + escapeHtml(sel.name) + '">' + escapeHtml(sel.name) + '</div>' +
                            '<div class="lpb-slot-actions">' +
                                '<button class="lpb-btn-choose" data-slot="' + i + '">Changer</button>' +
                                '<button class="lpb-btn-clear"  data-slot="' + i + '">✕</button>' +
                            '</div></div>';
                    } else {
                        return '<div class="lpb-slot">' +
                            '<div class="lpb-slot-number">Paire ' + (i+1) + '</div>' +
                            '<div class="lpb-slot-placeholder">Aucune lentille sélectionnée</div>' +
                            '<div class="lpb-slot-actions"><button class="lpb-btn-choose" data-slot="' + i + '">Choisir</button></div>' +
                            '</div>';
                    }
                }).join('') +
            '</div>';
        }

        function buildInfo() {
            if (!activePack) return "";
            return '<div class="lpb-info"><span class="lpb-info-icon">ℹ️</span>' +
                '<span>Sélectionnez ' + activePack.pairs + ' paires pour compléter votre <strong>' + escapeHtml(activePack.label) + '</strong> — ' + currency + parseFloat(activePack.price).toFixed(2) + '</span>' +
                '</div>';
        }

        function buildCTA() {
            var filled   = selections.filter(Boolean).length;
            var total    = activePack ? activePack.pairs : 0;
            var complete = (filled === total && total > 0);
            var label    = complete
                ? btnText + ' — ' + currency + parseFloat(activePack.price).toFixed(2)
                : 'Sélectionnez ' + (total - filled) + ' lentille' + (total-filled !== 1 ? 's' : '') + ' supplémentaire' + (total-filled !== 1 ? 's' : '') + ' (' + filled + '/' + total + ')';
            return '<button class="lpb-cta" id="lpb-cta"' + (complete ? '' : ' disabled') + '>' + label + '</button>';
        }

        function attachEvents() {
            root.querySelectorAll(".lpb-tab").forEach(function(tab) {
                tab.addEventListener("click", function() {
                    var pairs = parseInt(tab.dataset.pairs, 10);
                    activePack = packs.find(function(p){ return p.pairs === pairs; });
                    initSelections();
                    render();
                });
            });
            root.querySelectorAll(".lpb-btn-choose").forEach(function(btn) {
                btn.addEventListener("click", function() {
                    modalSlot = parseInt(btn.dataset.slot, 10);
                    openModal();
                });
            });
            root.querySelectorAll(".lpb-btn-clear").forEach(function(btn) {
                btn.addEventListener("click", function() {
                    selections[parseInt(btn.dataset.slot, 10)] = null;
                    render();
                });
            });
            var cta = root.querySelector("#lpb-cta");
            if (cta) cta.addEventListener("click", handleAddToCart);
        }

        function openModal() {
            searchQuery = "";
            var overlay = document.createElement("div");
            overlay.className = "lpb-modal-overlay";
            overlay.innerHTML = buildModal();
            document.body.appendChild(overlay);
            overlay.querySelector(".lpb-modal-close").addEventListener("click", closeModal);
            overlay.addEventListener("click", function(e){ if (e.target === overlay) closeModal(); });
            var si = overlay.querySelector(".lpb-modal-search input");
            si.addEventListener("input", function(e){
                searchQuery = e.target.value;
                overlay.querySelector(".lpb-modal-list").innerHTML = buildProductList();
                attachProductRowEvents(overlay);
            });
            attachProductRowEvents(overlay);
            si.focus();
        }

        function closeModal() {
            var o = document.querySelector(".lpb-modal-overlay");
            if (o) o.remove();
        }

        function buildModal() {
            return '<div class="lpb-modal">' +
                '<div class="lpb-modal-head"><h3>Choisir une lentille pour la paire ' + (modalSlot+1) + '</h3><button class="lpb-modal-close">✕</button></div>' +
                '<div class="lpb-modal-search"><input type="text" placeholder="Rechercher…" value="' + escapeHtml(searchQuery) + '"></div>' +
                '<div class="lpb-modal-list">' + buildProductList() + '</div>' +
                '</div>';
        }

        function buildProductList() {
            if (!products || !products.length) return '<div class="lpb-empty-products">Aucun produit disponible.</div>';
            var q = searchQuery.toLowerCase();
            var filtered = products.filter(function(p){
                return !q || (p.name && p.name.toLowerCase().includes(q)) || (p.sku && p.sku.toLowerCase().includes(q));
            });
            if (!filtered.length) return '<div class="lpb-empty-products">Aucune lentille trouvée.</div>';
            return filtered.map(function(p){
                return '<div class="lpb-product-row" data-product-id="' + p.id + '">' +
                    '<img src="' + escapeHtml(p.image) + '" alt="' + escapeHtml(p.name) + '" loading="lazy">' +
                    '<div class="lpb-product-info">' +
                        '<div class="lpb-product-name">' + escapeHtml(p.name) + '</div>' +
                        (p.sku ? '<div class="lpb-product-sku">SKU: ' + escapeHtml(p.sku) + '</div>' : '') +
                    '</div>' +
                    '<div class="lpb-product-price">' + (p.price || '') + '</div>' +
                    '</div>';
            }).join('');
        }

        function attachProductRowEvents(overlay) {
            overlay.querySelectorAll(".lpb-product-row").forEach(function(row){
                row.addEventListener("click", function(){
                    var pid  = parseInt(row.dataset.productId, 10);
                    var prod = products.find(function(p){ return p.id === pid; });
                    if (prod && modalSlot !== null) {
                        selections[modalSlot] = prod;
                        closeModal();
                        render();
                    }
                });
            });
        }

        function handleAddToCart() {
            var filled = selections.filter(Boolean);
            if (filled.length !== activePack.pairs) return;
            var cta = root.querySelector("#lpb-cta");
            if (cta) { cta.disabled = true; cta.textContent = "Ajout au panier…"; }

            var body = new FormData();
            body.append("action",     "lpb_add_to_cart");
            body.append("nonce",      root.dataset.nonce);
            body.append("pack_pairs", activePack.pairs);
            body.append("pack_label", activePack.label);
            body.append("pack_price", activePack.price);
            selections.forEach(function(s){ body.append("selections[]", s.id); });

            fetch(lpbAjax.url, { method:"POST", body:body })
                .then(function(r){ return r.json(); })
                .then(function(data){
                    if (data.success) {
                        showToast("✓ Pack ajouté au panier !", "success");
                        refreshWooCart();
                        setTimeout(function(){
                            if (confirm("Pack ajouté ! Voir le panier ?")) window.location.href = data.data.cart_url;
                        }, 500);
                    } else {
                        showToast((data.data && data.data.message) ? data.data.message : "Erreur lors de l'ajout.", "error");
                    }
                })
                .catch(function(){ showToast("Erreur réseau. Veuillez réessayer.", "error"); })
                .finally(function(){
                    if (cta) { cta.disabled = false; cta.textContent = btnText + ' — ' + currency + parseFloat(activePack.price).toFixed(2); }
                });
        }

        function refreshWooCart() {
            if (typeof jQuery !== "undefined") {
                jQuery(document.body).trigger("wc_fragment_refresh");
                jQuery(document.body).trigger("added_to_cart", [{}, "", null]);
            }
            if (lpbAjax.fragmentsUrl) {
                fetch(lpbAjax.fragmentsUrl, { method:"GET", credentials:"same-origin" })
                    .then(function(r){ return r.json(); })
                    .then(function(data){
                        if (!data || !data.fragments) return;
                        Object.keys(data.fragments).forEach(function(selector){
                            document.querySelectorAll(selector).forEach(function(el){
                                var tmp = document.createElement("div");
                                tmp.innerHTML = data.fragments[selector];
                                if (tmp.firstChild) el.replaceWith(tmp.firstChild);
                            });
                        });
                    }).catch(function(){});
            }
        }

        function showToast(msg, type) {
            var toast = document.getElementById("lpb-toast");
            if (!toast) {
                toast = document.createElement("div");
                toast.id = "lpb-toast";
                toast.className = "lpb-toast";
                document.body.appendChild(toast);
            }
            toast.className = "lpb-toast " + (type || "");
            toast.textContent = msg;
            requestAnimationFrame(function(){ toast.classList.add("show"); });
            setTimeout(function(){ toast.classList.remove("show"); }, 3200);
        }

        function escapeHtml(str) {
            if (!str) return "";
            return String(str).replace(/&/g,"&amp;").replace(/"/g,"&quot;").replace(/</g,"&lt;").replace(/>/g,"&gt;");
        }

        initSelections();
        render();
    });
})();
JS
        );
    }
}