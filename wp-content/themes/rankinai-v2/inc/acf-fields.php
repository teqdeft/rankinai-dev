<?php
/**
 * ACF Pro field groups, registered in code so they deploy with the theme:
 * the "RankinAI Settings" options page, "Page settings" and the Flexible
 * Content field "sections". Field names match content/pages.json, which the
 * setup helper copies into these fields.
 *
 * @package RankinAI
 */

defined( 'ABSPATH' ) || exit;

/**
 * Build a field definition.
 *
 * @param string $name  Field name.
 * @param string $type  ACF type.
 * @param string $label Label.
 * @param array  $extra Extra settings.
 */
function rankinai_f( $name, $type, $label, $extra = array() ) {
	return array_merge(
		array(
			'name'  => $name,
			'label' => $label,
			'type'  => $type,
		),
		$extra
	);
}

/**
 * Repeater shorthand.
 *
 * @param string $name   Field name.
 * @param string $label  Label.
 * @param array  $fields Sub-fields.
 */
function rankinai_rep( $name, $label, $fields ) {
	return rankinai_f(
		$name,
		'repeater',
		$label,
		array(
			'layout'       => 'block',
			'button_label' => 'Add row',
			'sub_fields'   => $fields,
		)
	);
}

/**
 * Give every field (and nested sub-field and layout) a stable unique key.
 *
 * @param array  $fields Fields.
 * @param string $prefix Key prefix.
 */
function rankinai_keys( $fields, $prefix ) {
	foreach ( $fields as $i => $field ) {
		$key                 = $prefix . '_' . $field['name'];
		$fields[ $i ]['key'] = 'field_' . $key;
		if ( ! empty( $field['sub_fields'] ) ) {
			$fields[ $i ]['sub_fields'] = rankinai_keys( $field['sub_fields'], $key );
		}
		if ( ! empty( $field['layouts'] ) ) {
			$layouts = array();
			foreach ( $field['layouts'] as $name => $layout ) {
				$lkey             = 'layout_' . $key . '_' . $name;
				$layout['key']    = $lkey;
				$layout['name']   = $name;
				$layout['display'] = 'block';
				$layout['sub_fields'] = rankinai_keys( $layout['sub_fields'], $key . '_' . $name );
				$layouts[ $lkey ] = $layout;
			}
			$fields[ $i ]['layouts'] = $layouts;
		}
	}
	return $fields;
}

/**
 * Flexible Content layouts. Every block has an optional anchor_id.
 * No stats, counter or number-strip fields anywhere.
 */
function rankinai_layouts() {
	$t    = fn( $n, $l, $e = array() ) => rankinai_f( $n, 'text', $l, $e );
	$ta   = fn( $n, $l ) => rankinai_f( $n, 'textarea', $l, array( 'rows' => 3, 'new_lines' => '' ) );
	$tf   = fn( $n, $l, $d = 0 ) => rankinai_f( $n, 'true_false', $l, array( 'ui' => 1, 'default_value' => $d ) );
	$sel  = fn( $n, $l, $c, $d ) => rankinai_f( $n, 'select', $l, array( 'choices' => $c, 'default_value' => $d ) );
	$link = 'Link target: a site path such as /about/, {calendly} for the Calendly URL, or a full URL.';
	$anchor = $t( 'anchor_id', 'Anchor ID (optional)', array( 'instructions' => 'Without #. Put on the section heading for jump links.' ) );
	$card   = array( $t( 'title', 'Title (h3)' ), $ta( 'body', 'Body' ) );

	return array(
		'hero'               => array(
			'label'      => 'Hero',
			'sub_fields' => array(
				$anchor,
				$sel( 'variant', 'Variant', array( 'split' => 'Split with decorative card', 'page' => 'Page', 'audit' => 'Audit (form on the right)', 'centred' => 'Centred confirmation' ), 'page' ),
				$t( 'eyebrow', 'Eyebrow' ),
				$t( 'heading', 'H1' ),
				$ta( 'lead', 'One-line lead' ),
				$ta( 'body', 'Answer-first / entity sentence' ),
				$tf( 'primary_cta', 'Show "Book a call"' ),
				$tf( 'secondary_cta', 'Show "Request a visibility audit"' ),
				rankinai_rep( 'ticks', 'Assurance ticks', array( $t( 'text', 'Text' ) ) ),
				$sel( 'visual', 'Decorative card (aria-hidden, hidden on mobile)', array( 'none' => 'None', 'journey' => 'Journey', 'checklist' => 'Checklist' ), 'none' ),
				$t( 'visual_title', 'Decorative card title' ),
				rankinai_rep( 'visual_items', 'Decorative card labels', array( $t( 'text', 'Text' ) ) ),
				$t( 'bullets_intro', 'Bullets intro' ),
				rankinai_rep( 'bullets', 'Bullets', array( $t( 'text', 'Text' ) ) ),
				$t( 'text_link_label', 'Text link label' ),
				$t( 'text_link_url', 'Text link target', array( 'instructions' => $link ) ),
				rankinai_rep( 'pills', 'Jump pills', array( $t( 'label', 'Label' ), $t( 'anchor', 'Anchor (without #)' ) ) ),
				$t( 'receipt', 'Receipt sentence', array( 'instructions' => 'Tokens: {submitted website URL}' ) ),
				$t( 'receipt_copy', 'Copy-sent sentence', array( 'instructions' => 'Shown only when a copy was emailed. Token: {submitted email}' ) ),
				$t( 'list_intro', 'List intro' ),
				rankinai_rep( 'steps', 'Next steps', array( $t( 'text', 'Text' ) ) ),
				$t( 'outro', 'Closing line' ),
				rankinai_rep( 'links', 'Text links', array( $t( 'label', 'Label' ), $t( 'url', 'Target', array( 'instructions' => $link ) ) ) ),
			),
		),
		'problem_router'     => array(
			'label'      => 'Problem router',
			'sub_fields' => array(
				$anchor,
				$t( 'heading', 'H2' ),
				$ta( 'intro', 'Intro' ),
				rankinai_rep( 'cards', 'Cards', array_merge( $card, array( $t( 'link_label', 'Link label' ), $t( 'link_url', 'Link target', array( 'instructions' => $link ) ) ) ) ),
				$t( 'unsure_text', '"Unsure" row text' ),
				$t( 'unsure_link_label', '"Unsure" row link label' ),
				$t( 'unsure_link_url', '"Unsure" row link target' ),
			),
		),
		'services_grid'      => array(
			'label'      => 'Services grid',
			'sub_fields' => array(
				$anchor,
				$t( 'heading', 'H2' ),
				$ta( 'intro', 'Intro' ),
				rankinai_rep( 'cards', 'Cards', array_merge( $card, array( rankinai_rep( 'items', 'List items', array( $t( 'text', 'Text' ) ) ), $t( 'link_label', 'Link label' ), $t( 'link_url', 'Link target', array( 'instructions' => $link ) ) ) ) ),
			),
		),
		'deliverables'       => array(
			'label'      => 'Deliverables',
			'sub_fields' => array(
				$anchor,
				$t( 'heading', 'H2' ),
				$ta( 'intro', 'Intro / answer-first' ),
				$sel( 'style', 'Card style', array( 'numbered' => 'Numbered (01–06)', 'rule' => 'Top rule, no numbers' ), 'numbered' ),
				$sel( 'columns', 'Columns (desktop)', array( '3' => '3', '4' => '4' ), '3' ),
				rankinai_rep( 'cards', 'Cards', $card ),
				$tf( 'inline_cta', 'Inline CTA strip' ),
				$t( 'inline_cta_text', 'Inline CTA text' ),
				$t( 'inline_cta_link_label', 'Inline CTA audit link label' ),
			),
		),
		'process_timeline'   => array(
			'label'      => 'Process timeline',
			'sub_fields' => array(
				$anchor,
				$t( 'heading', 'H2' ),
				$ta( 'intro', 'Answer-first under H2' ),
				$sel( 'style', 'Style', array( 'accordion' => 'Accordion (step 01 open)', 'grid' => '2-column cards', 'cards' => 'Row of cards (all open)', 'rows' => 'Rows' ), 'grid' ),
				rankinai_rep( 'steps', 'Steps', $card ),
				$t( 'link_label', 'Link label' ),
				$t( 'link_url', 'Link target', array( 'instructions' => $link ) ),
			),
		),
		'options_comparison' => array(
			'label'      => 'Options comparison',
			'sub_fields' => array(
				$anchor,
				$t( 'heading', 'H2' ),
				$ta( 'intro', 'Answer-first under H2' ),
				rankinai_rep( 'columns', 'Column headings (4: criteria, DIY, general, RankinAI)', array( $t( 'label', 'Label' ) ) ),
				rankinai_rep( 'rows', 'Rows', array( $t( 'criterion', 'Criterion' ), $ta( 'diy', 'Do it yourself' ), $ta( 'general', 'General agency or tool' ), $ta( 'rankinai', 'RankinAI' ) ) ),
			),
		),
		'trust_path'         => array(
			'label'      => 'Trust path',
			'sub_fields' => array(
				$anchor,
				$t( 'heading', 'H2' ),
				$ta( 'intro', 'Paragraph' ),
				rankinai_rep( 'steps', 'Stops', $card ),
			),
		),
		'faq'                => array(
			'label'      => 'FAQ',
			'sub_fields' => array(
				$anchor,
				$t( 'heading', 'H2' ),
				$tf( 'faq_schema', 'Output FAQPage schema', 0 ),
				$tf( 'first_open', 'First question open', 1 ),
				rankinai_rep( 'items', 'Questions', array( $t( 'question', 'Question' ), $ta( 'answer', 'Answer' ), $tf( 'skip_in_schema', 'Skip in schema' ) ) ),
				rankinai_f( 'cta_every_n', 'number', 'Inline "Book a call" strip after every N questions (0 = off)', array( 'default_value' => 0, 'min' => 0 ) ),
				$t( 'cta_text', 'Inline strip text' ),
				$t( 'link_label', 'Link label' ),
				$t( 'link_url', 'Link target', array( 'instructions' => $link ) ),
				$t( 'related_label', 'Related row label' ),
				rankinai_rep( 'related', 'Related links', array( $t( 'label', 'Label' ), $t( 'url', 'Target' ) ) ),
			),
		),
		'booking_block'      => array(
			'label'      => 'Booking block (pre-footer)',
			'sub_fields' => array(
				$anchor,
				$t( 'title', 'Title override (blank = RankinAI Settings)' ),
				$ta( 'body', 'Body override (blank = RankinAI Settings)' ),
			),
		),
		'audit_form'         => array(
			'label'      => 'Audit form',
			'sub_fields' => array(
				$anchor,
				$t( 'url_label', 'Website URL label' ),
				$t( 'url_placeholder', 'Website URL placeholder' ),
				$t( 'email_label', 'Email label' ),
				$t( 'email_placeholder', 'Email placeholder' ),
				$t( 'details_summary', 'Optional fields toggle' ),
				$t( 'name_label', 'Name label' ),
				$t( 'question_label', 'Question label' ),
				$t( 'submit_label', 'Submit label' ),
				$t( 'note_text', 'Line under Submit' ),
				$t( 'note_link_label', 'Privacy link label' ),
				$t( 'error_url', 'Error: URL missing' ),
				$t( 'error_email', 'Error: email invalid' ),
			),
		),
		'rich_text'          => array(
			'label'      => 'Rich text',
			'sub_fields' => array(
				$anchor,
				$tf( 'toc', 'Contents list from H2s', 0 ),
				$t( 'toc_label', 'Contents label' ),
				rankinai_f( 'content', 'wysiwyg', 'Content', array( 'tabs' => 'all', 'toolbar' => 'full', 'media_upload' => 0 ) ),
			),
		),
		'contact_details'    => array(
			'label'      => 'Contact details + message form',
			'sub_fields' => array(
				$anchor,
				$t( 'details_title', 'Details card title' ),
				$t( 'address', 'Address' ),
				$t( 'email', 'Email' ),
				$t( 'phone', 'Phone' ),
				$t( 'phone_href', 'Phone link (tel:)' ),
				$t( 'linkedin_label', 'LinkedIn label' ),
				$t( 'linkedin_url', 'LinkedIn URL' ),
				$t( 'teqdeft_line', 'Teqdeft line' ),
				$t( 'form_title', 'Form title' ),
				$t( 'name_label', 'Name label' ),
				$t( 'email_label', 'Work email label' ),
				$t( 'website_label', 'Website URL label' ),
				$t( 'message_label', 'Message label' ),
				$t( 'message_placeholder', 'Message placeholder' ),
				$t( 'submit_label', 'Submit label' ),
				$t( 'note_text', 'Line under Submit' ),
				$t( 'note_link_label', 'Privacy link label' ),
				$t( 'confirmation', 'On-submit confirmation' ),
			),
		),
		'founder'            => array(
			'label'      => 'About: founder + facts card',
			'sub_fields' => array(
				$anchor,
				$t( 'heading', 'H2' ),
				$ta( 'bio', 'Bio' ),
				$t( 'headshot_alt', 'Headshot alt text' ),
				rankinai_rep( 'facts', 'Facts rows', array( $t( 'label', 'Label' ), $t( 'value', 'Value' ), $t( 'url', 'Link (optional)' ) ) ),
			),
		),
	);
}

/**
 * Page settings fields.
 */
function rankinai_page_setting_fields() {
	return array(
		rankinai_f( 'meta_title', 'text', 'Meta title' ),
		rankinai_f( 'meta_description', 'textarea', 'Meta description', array( 'rows' => 2, 'new_lines' => '' ) ),
		rankinai_f( 'og_title', 'text', 'OG title (blank = meta title)' ),
		rankinai_f( 'og_description', 'textarea', 'OG description (blank = meta description)', array( 'rows' => 2, 'new_lines' => '' ) ),
		rankinai_f( 'og_image', 'image', 'OG image (blank = logo)', array( 'return_format' => 'url' ) ),
		rankinai_f( 'noindex', 'true_false', 'noindex', array( 'ui' => 1 ) ),
		rankinai_f( 'breadcrumb_label', 'text', 'Breadcrumb label' ),
		rankinai_f( 'show_breadcrumb', 'true_false', 'Show breadcrumb', array( 'ui' => 1, 'default_value' => 1 ) ),
		rankinai_f( 'show_prefooter', 'true_false', 'Show booking block before the footer', array( 'ui' => 1, 'default_value' => 1 ) ),
		rankinai_f( 'schema_type', 'select', 'Schema type', array( 'choices' => array( 'webpage' => 'WebPage', 'home' => 'Home (WebSite + WebPage)', 'service' => 'Service', 'about' => 'AboutPage + Person', 'contact' => 'ContactPage' ), 'default_value' => 'webpage' ) ),
		rankinai_f(
			'last_updated',
			'date_picker',
			'Last updated',
			array(
				'instructions'   => 'Hand-set. Drives the visible <time>, schema dateModified and sitemap lastmod. Blank shows the [Last updated date] placeholder.',
				'display_format' => 'F j, Y',
				'return_format'  => 'Y-m-d',
				'first_day'      => 1,
			)
		),
		rankinai_f( 'last_updated_position', 'select', 'Show "Last updated"', array( 'choices' => array( 'none' => 'Hidden', 'hero' => 'In the hero', 'bottom' => 'At the bottom' ), 'default_value' => 'none' ) ),
	);
}

/**
 * Options page fields.
 */
function rankinai_option_fields() {
	$t  = fn( $n, $l, $e = array() ) => rankinai_f( $n, 'text', $l, $e );
	$tf = fn( $n, $l, $d = 0, $i = '' ) => rankinai_f( $n, 'true_false', $l, array( 'ui' => 1, 'default_value' => $d, 'instructions' => $i ) );
	return array(
		rankinai_f( 'tab_ctas', 'tab', 'CTAs' ),
		$t( 'cta_primary_label', 'Primary CTA label', array( 'default_value' => 'Book a call' ) ),
		$t( 'cta_secondary_label', 'Secondary CTA label', array( 'default_value' => 'Request a visibility audit' ) ),
		rankinai_f( 'calendly_url', 'url', 'Calendly URL', array( 'default_value' => 'https://calendly.com/kulwant-saini/rankinai' ) ),
		$t( 'audit_url', 'Audit URL (site path)', array( 'default_value' => '/visibility-audit/' ) ),
		$t( 'booking_title', 'Booking block title' ),
		rankinai_f( 'booking_body', 'textarea', 'Booking block body', array( 'rows' => 2, 'new_lines' => '' ) ),
		$tf( 'sticky_cta', 'Sticky mobile CTA', 0 ),
		rankinai_f( 'tab_contact', 'tab', 'Contact details' ),
		$t( 'address', 'Address' ),
		rankinai_f( 'email', 'email', 'Email' ),
		$t( 'phone', 'Phone (as shown)' ),
		$t( 'phone_href', 'Phone link (tel:)' ),
		rankinai_f( 'linkedin_url', 'url', 'LinkedIn URL' ),
		$t( 'footer_brand_line', 'Footer line' ),
		rankinai_f( 'tab_forms', 'tab', 'Forms' ),
		rankinai_f( 'dev_test_inbox', 'email', 'Dev form test inbox', array( 'instructions' => 'On dev.rankinai.com every form send goes here only. Never sales or hello@.' ) ),
		rankinai_f( 'form_recipient', 'email', 'Live form recipient', array( 'instructions' => 'Used only off dev, at launch with Kulwant\'s yes.' ) ),
		$tf( 'send_copy_to_submitter', 'Email the submitter a copy (never on dev)', 0 ),
		$t( 'cf7_audit_form_id', 'Contact Form 7 audit form ID (blank = theme form)' ),
		$t( 'cf7_contact_form_id', 'Contact Form 7 contact form ID (blank = theme form)' ),
		$t( 'contact_error_name', 'Contact form error: name missing' ),
		$t( 'contact_error_message', 'Contact form error: message missing' ),
		rankinai_f( 'tab_tracking', 'tab', 'Tracking' ),
		$tf( 'tracking_enabled', 'Tracking on', 0, 'Loads GA4 and Clarity after the first interaction. Use a dev-only GA4 stream on dev.' ),
		$t( 'ga4_id', 'GA4 measurement ID (dev stream on dev)' ),
		$t( 'clarity_id', 'Microsoft Clarity project ID' ),
		rankinai_f( 'tab_redirects', 'tab', 'Redirects' ),
		$tf( 'redirects_enabled', '301 map enabled', 0, 'Off until launch. Switch on only with Kulwant\'s yes.' ),
	);
}

add_action(
	'acf/init',
	function () {
		if ( function_exists( 'acf_add_options_page' ) ) {
			acf_add_options_page(
				array(
					'page_title' => 'RankinAI Settings',
					'menu_title' => 'RankinAI Settings',
					'menu_slug'  => 'rankinai-settings',
					'capability' => 'manage_options',
					'redirect'   => false,
					'icon_url'   => 'dashicons-admin-generic',
				)
			);
		}
		if ( ! function_exists( 'acf_add_local_field_group' ) ) {
			return;
		}
		acf_add_local_field_group(
			array(
				'key'      => 'group_rankinai_settings',
				'title'    => 'RankinAI Settings',
				'fields'   => rankinai_keys( rankinai_option_fields(), 'rk_opt' ),
				'location' => array( array( array( 'param' => 'options_page', 'operator' => '==', 'value' => 'rankinai-settings' ) ) ),
			)
		);
		acf_add_local_field_group(
			array(
				'key'        => 'group_rankinai_page_settings',
				'title'      => 'Page settings',
				'fields'     => rankinai_keys( rankinai_page_setting_fields(), 'rk_page' ),
				'location'   => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ) ) ),
				'position'   => 'side',
				'menu_order' => 1,
			)
		);
		acf_add_local_field_group(
			array(
				'key'        => 'group_rankinai_sections',
				'title'      => 'Sections',
				'fields'     => rankinai_keys(
					array(
						rankinai_f(
							'sections',
							'flexible_content',
							'Sections',
							array(
								'button_label' => 'Add section',
								'layouts'      => rankinai_layouts(),
							)
						),
					),
					'rk'
				),
				'location'   => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ) ) ),
				'menu_order' => 0,
			)
		);
	}
);

// Keep acf-json/ as the sync folder for any field group saved in the admin.
add_filter(
	'acf/settings/save_json',
	function () {
		return RANKINAI_DIR . '/acf-json';
	}
);
add_filter(
	'acf/settings/load_json',
	function ( $paths ) {
		$paths[] = RANKINAI_DIR . '/acf-json';
		return $paths;
	}
);
