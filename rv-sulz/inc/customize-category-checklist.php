<?php
/**
 * Customizer-Feld: mehrere Kategorien per Häkchen wählen.
 * Gespeichert wird eine kommagetrennte Liste von Kategorie-IDs (leer = alle).
 *
 * @package rv-sulz
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kategorie-Häkchenliste.
 */
class RV_Sulz_Category_Checklist_Control extends WP_Customize_Control {

	/**
	 * Typ.
	 *
	 * @var string
	 */
	public $type = 'rv-category-checklist';

	/**
	 * Ausgabe im Customizer.
	 */
	public function render_content() {
		$selected = rv_sulz_sanitize_id_list_array( $this->value() );
		$cats     = get_categories( array( 'hide_empty' => false ) );
		$uid      = 'rv-cc-' . $this->id;
		?>
		<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
		<?php if ( $this->description ) : ?>
			<span class="description customize-control-description"><?php echo esc_html( $this->description ); ?></span>
		<?php endif; ?>
		<div class="rv-cc" id="<?php echo esc_attr( $uid ); ?>" style="max-height:14rem;overflow:auto;border:1px solid #dcdcde;border-radius:4px;padding:.5rem .75rem;background:#fff">
			<?php foreach ( $cats as $c ) : ?>
				<label style="display:block;margin:.25rem 0">
					<input type="checkbox" value="<?php echo esc_attr( $c->term_id ); ?>" <?php checked( in_array( (int) $c->term_id, $selected, true ) ); ?>>
					<?php echo esc_html( $c->name ); ?>
					<span style="color:#787c82">(<?php echo (int) $c->count; ?>)</span>
				</label>
			<?php endforeach; ?>
		</div>
		<input type="hidden" <?php $this->link(); ?> value="<?php echo esc_attr( implode( ',', $selected ) ); ?>">
		<script>
		( function () {
			var box = document.getElementById( <?php echo wp_json_encode( $uid ); ?> );
			if ( ! box ) { return; }
			var hidden = box.parentNode.querySelector( 'input[type="hidden"]' );
			box.addEventListener( 'change', function () {
				var ids = [];
				box.querySelectorAll( 'input:checked' ).forEach( function ( el ) { ids.push( el.value ); } );
				hidden.value = ids.join( ',' );
				hidden.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} );
		} )();
		</script>
		<?php
	}
}
