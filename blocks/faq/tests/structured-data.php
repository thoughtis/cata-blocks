<?php
/**
 * Run: php blocks/faq/tests/structured-data.php (no WordPress install needed).
 */

namespace Cata\Blocks;

function add_action() {}
function wp_strip_all_tags( $value ) { return strip_tags( $value ); }
function wp_kses( $html, $allowed_tags ) { return strip_tags( $html, array_keys( $allowed_tags ) ); }
function wp_json_encode( $value ) { return json_encode( $value ); }

require __DIR__ . '/../includes/structured-data/class-faq-data-collector.php';
require __DIR__ . '/../includes/structured-data/class-render-faq-data.php';

function assert_same( $expected, $actual, $message ) {
	if ( $expected !== $actual ) {
		fwrite( STDERR, "FAIL: $message\nExpected: " . var_export( $expected, true ) . "\nActual: " . var_export( $actual, true ) . "\n" );
		exit( 1 );
	}
}

function render_schema( array $blocks ) {
	$collector = new FAQ_Data_Collector();
	foreach ( $blocks as $block_content ) {
		$collector->collect_faq_data( $block_content, array( 'blockName' => 'cata/faq' ) );
	}
	$collector->collect_faq_data( '<p>Not a question</p>', array( 'blockName' => 'core/paragraph' ) );

	ob_start();
	( new Render_FAQ_Data( $collector ) )->render_faq_data();
	$output = ob_get_clean();

	if ( '' === $output ) {
		return null;
	}
	assert_same( 1, preg_match( '#^<script type="application/ld\+json">(.*)</script>\n$#s', $output, $matches ), 'output is a single JSON-LD script tag' );
	return json_decode( $matches[1], true );
}

$schema = render_schema(
	array(
		'<div class="wp-block-cata-faq"><h3 class="wp-block-cata-faq__question">Is shipping free?</h3><p>Yes, on orders over $50.</p></div>',
		'<div class="wp-block-cata-faq"><h3 class="wp-block-cata-faq__question">Can I return an item?</h3><p>Within <strong>30 days</strong>.</p></div>',
	)
);

assert_same( 'FAQPage', $schema['@type'], 'schema type' );
assert_same( array_keys( $schema['mainEntity'] ), range( 0, count( $schema['mainEntity'] ) - 1 ), 'mainEntity is a list' );
assert_same( 2, count( $schema['mainEntity'] ), 'mainEntity holds one entry per question' );
foreach ( $schema['mainEntity'] as $index => $question ) {
	assert_same( 'Question', $question['@type'] ?? null, "mainEntity[$index] is a Question" );
	assert_same( 'Answer', $question['acceptedAnswer']['@type'] ?? null, "mainEntity[$index] has an Answer" );
}
assert_same( 'Is shipping free?', $schema['mainEntity'][0]['name'], 'first question text' );
assert_same( 'Can I return an item?', $schema['mainEntity'][1]['name'], 'second question text' );

$single = render_schema( array( '<div class="wp-block-cata-faq"><h2 class="wp-block-cata-faq__question">Only one?</h2><p>Yes.</p></div>' ) );
assert_same( 1, count( $single['mainEntity'] ), 'a single FAQ still renders one Question' );
assert_same( 'Question', $single['mainEntity'][0]['@type'] ?? null, 'single mainEntity entry is a Question' );

assert_same( null, render_schema( array() ), 'no FAQ blocks renders no JSON-LD' );

echo "FAQ structured data: ok\n";
