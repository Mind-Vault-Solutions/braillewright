<?php

/* Add customizer panels, sections, settings, and controls */
add_action( 'customize_register', 'braillewright_add_customizer_content' );

function braillewright_add_customizer_content( $wp_customize ) {

	/***** Reorder default sections *****/

	$wp_customize->get_section( 'title_tagline' )->priority = 2;

	// check if exists in case user has no pages
	if ( is_object( $wp_customize->get_section( 'static_front_page' ) ) ) {
		$wp_customize->get_section( 'static_front_page' )->priority = 5;
	}

	/***** Add PostMessage Support *****/

	$wp_customize->get_setting( 'blogname' )->transport        = 'postMessage';
	$wp_customize->get_setting( 'blogdescription' )->transport = 'postMessage';

	/********** Add Panels **********/

	// Add panel for colors
	if ( method_exists( 'WP_Customize_Manager', 'add_panel' ) ) {

		$wp_customize->add_panel(
			'braillewright_layout_panel',
			array(
				'priority'    => 40,
				'title'       => __( 'Layout', 'braillewright' ),
				'description' => __( 'Change your layouts across the site', 'braillewright' ),
			)
		);
	}

	/***** Logo Upload *****/

	// section
	$wp_customize->add_section(
		'braillewright_logo_upload',
		array(
			'title'    => __( 'Logo', 'braillewright' ),
			'priority' => 20,
		)
	);
	// Upload - setting
	$wp_customize->add_setting(
		'logo_upload',
		array(
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	// Upload - control
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'logo_image',
			array(
				'label'    => __( 'Upload a logo', 'braillewright' ),
				'section'  => 'braillewright_logo_upload',
				'settings' => 'logo_upload',
			)
		)
	);
	// Size - setting
	$wp_customize->add_setting(
		'logo_size',
		array(
			'default'           => '168',
			'sanitize_callback' => 'absint',
			'transport'         => 'postMessage',
		)
	);
	// Size - control
	$wp_customize->add_control(
		'logo_size',
		array(
			'label'       => __( 'Adjust the size of the logo', 'braillewright' ),
			'section'     => 'braillewright_logo_upload',
			'settings'    => 'logo_size',
			'type'        => 'range',
			'input_attrs' => array(
				'min'  => 5,
				'max'  => 750,
				'step' => 1,
			),
		)
	);

	/***** Social Media Icons *****/

	// get the social sites array
	$social_sites = braillewright_social_array();

	// set a priority used to order the social sites
	$priority = 5;

	// section
	$wp_customize->add_section(
		'braillewright_social_media_icons',
		array(
			'title'       => __( 'Social Media Icons', 'braillewright' ),
			'priority'    => 25,
			'description' => __( 'Add the URL for each of your social profiles.', 'braillewright' ),
		)
	);

	// create a setting and control for each social site
	foreach ( $social_sites as $social_site => $value ) {
		// if email icon
		if ( $social_site == 'email' ) {
			// setting
			$wp_customize->add_setting(
				$social_site,
				array(
					'sanitize_callback' => 'braillewright_sanitize_email',
				)
			);
			// control
			$wp_customize->add_control(
				$social_site,
				array(
					'label'    => __( 'Email Address', 'braillewright' ),
					'section'  => 'braillewright_social_media_icons',
					'priority' => $priority,
				)
			);
		} elseif ( $social_site == 'phone' ) {
			// setting
			$wp_customize->add_setting(
				$social_site,
				array(
					'sanitize_callback' => 'braillewright_sanitize_phone',
				)
			);
			// control
			$wp_customize->add_control(
				$social_site,
				array(
					'label'    => __( 'Phone', 'braillewright' ),
					'section'  => 'braillewright_social_media_icons',
					'priority' => $priority,
					'type'     => 'text',
				)
			);
		} else {

			$label = ucfirst( $social_site );

			if ( $social_site == 'rss' ) {
				$label = __( 'RSS', 'braillewright' );
			} elseif ( $social_site == 'researchgate' ) {
				$label = __( 'ResearchGate', 'braillewright' );
			} elseif ( $social_site == 'diaspora' ) {
				$label = __( 'diaspora*', 'braillewright' );
			} elseif ( $social_site == 'imdb' ) {
				$label = __( 'IMDB', 'braillewright' );
			} elseif ( $social_site == 'soundcloud' ) {
				$label = __( 'SoundCloud', 'braillewright' );
			} elseif ( $social_site == 'slideshare' ) {
				$label = __( 'SlideShare', 'braillewright' );
			} elseif ( $social_site == 'codepen' ) {
				$label = __( 'CodePen', 'braillewright' );
			} elseif ( $social_site == 'stumbleupon' ) {
				$label = __( 'StumbleUpon', 'braillewright' );
			} elseif ( $social_site == 'deviantart' ) {
				$label = __( 'DeviantArt', 'braillewright' );
			} elseif ( $social_site == 'hacker-news' ) {
				$label = __( 'Hacker News', 'braillewright' );
			} elseif ( $social_site == 'google-wallet' ) {
				$label = __( 'Google Wallet', 'braillewright' );
			} elseif ( $social_site == 'whatsapp' ) {
				$label = __( 'WhatsApp', 'braillewright' );
			} elseif ( $social_site == 'qq' ) {
				$label = __( 'QQ', 'braillewright' );
			} elseif ( $social_site == 'vk' ) {
				$label = __( 'VK', 'braillewright' );
			} elseif ( $social_site == 'wechat' ) {
				$label = __( 'WeChat', 'braillewright' );
			} elseif ( $social_site == 'tencent-weibo' ) {
				$label = __( 'Tencent Weibo', 'braillewright' );
			} elseif ( $social_site == 'paypal' ) {
				$label = __( 'PayPal', 'braillewright' );
			} elseif ( $social_site == 'ok-ru' ) {
				$label = __( 'OK.ru', 'braillewright' );
			} elseif ( $social_site == 'stack-overflow' ) {
				$label = __( 'Stack Overflow', 'braillewright' );
			} elseif ( $social_site == 'artstation' ) {
				$label = __( 'ArtStation', 'braillewright' );
			} elseif ( $social_site == 'email-form' ) {
				$label = __( 'Contact Form', 'braillewright' );
			} elseif ( $social_site == 'tiktok' ) {
				$label = __( 'TikTok', 'braillewright' );
			} elseif ( $social_site == 'twitter' ) {
				$label = __( 'X (Twitter)', 'braillewright' );
			} elseif ( $social_site == 'linkedin' ) {
				$label = __( 'LinkedIn Business Page', 'braillewright' );
			} elseif ( $social_site == 'linkedin_personal' ) {
				// Without this the control would read "Linkedin_personal",
				// because the default label is just ucfirst() of the key.
				$label = __( 'LinkedIn Personal Profile', 'braillewright' );
			}

			if ( $social_site == 'skype' ) {
				// setting
				$wp_customize->add_setting(
					$social_site,
					array(
						'sanitize_callback' => 'braillewright_sanitize_skype',
					)
				);
				// control
				$wp_customize->add_control(
					$social_site,
					array(
						'type'        => 'url',
						'label'       => $label,
						'description' => __( 'A Skype address works too, such as skype:your.name?call', 'braillewright' ),
						'section'     => 'braillewright_social_media_icons',
						'priority'    => $priority,
					)
				);
			} else {
				// setting
				$wp_customize->add_setting(
					$social_site,
					array(
						'sanitize_callback' => 'esc_url_raw',
					)
				);
				// control
				$wp_customize->add_control(
					$social_site,
					array(
						'type'     => 'url',
						'label'    => $label,
						'section'  => 'braillewright_social_media_icons',
						'priority' => $priority,
					)
				);
			}
		}
		// increment the priority for next site
		$priority = $priority + 5;
	}
	// Custom icon 1
	$wp_customize->add_setting(
		'social_icon_custom_1_name',
		array(
			'sanitize_callback' => 'braillewright_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'social_icon_custom_1_name',
		array(
			'label'    => __( 'Custom icon 1 Name', 'braillewright' ),
			'section'  => 'braillewright_social_media_icons',
			'settings' => 'social_icon_custom_1_name',
			'type'     => 'text',
			'priority' => $priority + 5,
		)
	);
	$wp_customize->add_setting(
		'social_icon_custom_1',
		array(
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'social_icon_custom_1',
		array(
			'label'    => __( 'Custom icon 1 URL', 'braillewright' ),
			'section'  => 'braillewright_social_media_icons',
			'settings' => 'social_icon_custom_1',
			'type'     => 'url',
			'priority' => $priority + 6,
		)
	);
	$wp_customize->add_setting(
		'social_icon_custom_1_image',
		array(
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'social_icon_custom_1_image',
			array(
				'label'    => __( 'Custom icon 1 image', 'braillewright' ),
				'section'  => 'braillewright_social_media_icons',
				'settings' => 'social_icon_custom_1_image',
				'priority' => $priority + 7,
			)
		)
	);
	$wp_customize->add_setting(
		'social_icon_custom_1_size',
		array(
			'default'           => '20',
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'social_icon_custom_1_size',
		array(
			'label'    => __( 'Custom icon 1 size (px)', 'braillewright' ),
			'section'  => 'braillewright_social_media_icons',
			'settings' => 'social_icon_custom_1_size',
			'type'     => 'number',
			'priority' => $priority + 8,
		)
	);
	// Custom icon 2
	$wp_customize->add_setting(
		'social_icon_custom_2_name',
		array(
			'sanitize_callback' => 'braillewright_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'social_icon_custom_2_name',
		array(
			'label'    => __( 'Custom icon 2 Name', 'braillewright' ),
			'section'  => 'braillewright_social_media_icons',
			'settings' => 'social_icon_custom_2_name',
			'type'     => 'text',
			'priority' => $priority + 9,
		)
	);
	$wp_customize->add_setting(
		'social_icon_custom_2',
		array(
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'social_icon_custom_2',
		array(
			'label'    => __( 'Custom icon 2 URL', 'braillewright' ),
			'section'  => 'braillewright_social_media_icons',
			'settings' => 'social_icon_custom_2',
			'type'     => 'url',
			'priority' => $priority + 10,
		)
	);
	$wp_customize->add_setting(
		'social_icon_custom_2_image',
		array(
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'social_icon_custom_2_image',
			array(
				'label'    => __( 'Custom icon 2 image', 'braillewright' ),
				'section'  => 'braillewright_social_media_icons',
				'settings' => 'social_icon_custom_2_image',
				'priority' => $priority + 11,
			)
		)
	);
	$wp_customize->add_setting(
		'social_icon_custom_2_size',
		array(
			'default'           => '20',
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'social_icon_custom_2_size',
		array(
			'label'    => __( 'Custom icon 2 size (px)', 'braillewright' ),
			'section'  => 'braillewright_social_media_icons',
			'settings' => 'social_icon_custom_2_size',
			'type'     => 'number',
			'priority' => $priority + 12,
		)
	);
	// Custom icon 3
	$wp_customize->add_setting(
		'social_icon_custom_3_name',
		array(
			'sanitize_callback' => 'braillewright_sanitize_text',
		)
	);
	$wp_customize->add_control(
		'social_icon_custom_3_name',
		array(
			'label'    => __( 'Custom icon 3 Name', 'braillewright' ),
			'section'  => 'braillewright_social_media_icons',
			'settings' => 'social_icon_custom_3_name',
			'type'     => 'text',
			'priority' => $priority + 13,
		)
	);
	$wp_customize->add_setting(
		'social_icon_custom_3',
		array(
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		'social_icon_custom_3',
		array(
			'label'    => __( 'Custom icon 3 URL', 'braillewright' ),
			'section'  => 'braillewright_social_media_icons',
			'settings' => 'social_icon_custom_3',
			'type'     => 'url',
			'priority' => $priority + 14,
		)
	);
	$wp_customize->add_setting(
		'social_icon_custom_3_image',
		array(
			'sanitize_callback' => 'esc_url_raw',
		)
	);
	$wp_customize->add_control(
		new WP_Customize_Image_Control(
			$wp_customize,
			'social_icon_custom_3_image',
			array(
				'label'    => __( 'Custom icon 3 image', 'braillewright' ),
				'section'  => 'braillewright_social_media_icons',
				'settings' => 'social_icon_custom_3_image',
				'priority' => $priority + 15,
			)
		)
	);
	$wp_customize->add_setting(
		'social_icon_custom_3_size',
		array(
			'default'           => '20',
			'sanitize_callback' => 'absint',
		)
	);
	$wp_customize->add_control(
		'social_icon_custom_3_size',
		array(
			'label'    => __( 'Custom icon 3 size (px)', 'braillewright' ),
			'section'  => 'braillewright_social_media_icons',
			'settings' => 'social_icon_custom_3_size',
			'type'     => 'number',
			'priority' => $priority + 16,
		)
	);

	/***** Search Bar *****/

	// section
	$wp_customize->add_section(
		'braillewright_search_bar',
		array(
			'title'    => __( 'Search Bar', 'braillewright' ),
			'priority' => 37,
		)
	);
	// setting
	$wp_customize->add_setting(
		'search_bar',
		array(
			'default'           => 'hide',
			'sanitize_callback' => 'braillewright_sanitize_all_show_hide_settings',
		)
	);
	// control
	$wp_customize->add_control(
		'search_bar',
		array(
			'type'    => 'radio',
			'label'   => __( 'Show search bar at top of site?', 'braillewright' ),
			'section' => 'braillewright_search_bar',
			'setting' => 'search_bar',
			'choices' => array(
				'show' => __( 'Show', 'braillewright' ),
				'hide' => __( 'Hide', 'braillewright' ),
			),
		)
	);

	/***** Layout *****/

	// section
	$wp_customize->add_section(
		'braillewright_layout',
		array(
			'title'       => __( 'Posts', 'braillewright' ),
			'priority'    => 1,
			'panel'       => 'braillewright_layout_panel',
		)
	);
	// setting
	$wp_customize->add_setting(
		'layout',
		array(
			'default'           => 'right',
			'sanitize_callback' => 'braillewright_sanitize_layout_settings',
			'transport'         => 'postMessage',
		)
	);
	// control
	$wp_customize->add_control(
		'layout',
		array(
			'label'    => __( 'Choose your layout', 'braillewright' ),
			'section'  => 'braillewright_layout',
			'settings' => 'layout',
			'type'     => 'radio',
			'choices'  => array(
				'right' => __( 'Right sidebar', 'braillewright' ),
				'left'  => __( 'Left sidebar', 'braillewright' ),
			),
		)
	);
	// section
	$wp_customize->add_section(
		'braillewright_layout_pages',
		array(
			'title'       => __( 'Pages', 'braillewright' ),
			'priority'    => 2,
			'panel'       => 'braillewright_layout_panel',
		)
	);
	// setting
	$wp_customize->add_setting(
		'layout_pages',
		array(
			'default'           => 'right',
			'sanitize_callback' => 'braillewright_sanitize_layout_settings',
			'transport'         => 'postMessage',
		)
	);
	// control
	$wp_customize->add_control(
		'layout_pages',
		array(
			'label'    => __( 'Choose your layout', 'braillewright' ),
			'section'  => 'braillewright_layout_pages',
			'settings' => 'layout_pages',
			'type'     => 'radio',
			'choices'  => array(
				'right' => __( 'Right sidebar', 'braillewright' ),
				'left'  => __( 'Left sidebar', 'braillewright' ),
			),
		)
	);
	// section
	$wp_customize->add_section(
		'braillewright_layout_blog',
		array(
			'title'       => __( 'Blog', 'braillewright' ),
			'priority'    => 3,
			'panel'       => 'braillewright_layout_panel',
		)
	);
	// setting
	$wp_customize->add_setting(
		'layout_blog',
		array(
			'default'           => 'right',
			'sanitize_callback' => 'braillewright_sanitize_layout_settings',
			'transport'         => 'postMessage',
		)
	);
	// control
	$wp_customize->add_control(
		'layout_blog',
		array(
			'label'    => __( 'Choose your layout', 'braillewright' ),
			'section'  => 'braillewright_layout_blog',
			'settings' => 'layout_blog',
			'type'     => 'radio',
			'choices'  => array(
				'right' => __( 'Right sidebar', 'braillewright' ),
				'left'  => __( 'Left sidebar', 'braillewright' ),
			),
		)
	);
	// section
	$wp_customize->add_section(
		'braillewright_layout_archives',
		array(
			'title'       => __( 'Archives', 'braillewright' ),
			'priority'    => 4,
			'panel'       => 'braillewright_layout_panel',
		)
	);
	// setting
	$wp_customize->add_setting(
		'layout_archives',
		array(
			'default'           => 'right',
			'sanitize_callback' => 'braillewright_sanitize_layout_settings',
			'transport'         => 'postMessage',
		)
	);
	// control
	$wp_customize->add_control(
		'layout_archives',
		array(
			'label'    => __( 'Choose your layout', 'braillewright' ),
			'section'  => 'braillewright_layout_archives',
			'settings' => 'layout_archives',
			'type'     => 'radio',
			'choices'  => array(
				'right' => __( 'Right sidebar', 'braillewright' ),
				'left'  => __( 'Left sidebar', 'braillewright' ),
			),
		)
	);

	/***** Blog *****/

	// section
	$wp_customize->add_section(
		'braillewright_blog',
		array(
			'title'    => _x( 'Blog', 'noun: blog section', 'braillewright' ),
			'priority' => 45,
		)
	);
	// setting
	$wp_customize->add_setting(
		'full_post',
		array(
			'default'           => 'no',
			'sanitize_callback' => 'braillewright_sanitize_yes_no_settings',
		)
	);
	// control
	$wp_customize->add_control(
		'full_post',
		array(
			'label'    => __( 'Show full posts on blog?', 'braillewright' ),
			'section'  => 'braillewright_blog',
			'settings' => 'full_post',
			'type'     => 'radio',
			'choices'  => array(
				'yes' => __( 'Yes', 'braillewright' ),
				'no'  => __( 'No', 'braillewright' ),
			),
		)
	);
	// setting
	$wp_customize->add_setting(
		'excerpt_length',
		array(
			'default'           => '25',
			'sanitize_callback' => 'absint',
		)
	);
	// control
	$wp_customize->add_control(
		'excerpt_length',
		array(
			'label'    => __( 'Excerpt word count', 'braillewright' ),
			'section'  => 'braillewright_blog',
			'settings' => 'excerpt_length',
			'type'     => 'number',
		)
	);
	// Read More text - setting
	$wp_customize->add_setting(
		'read_more_text',
		array(
			'default'           => __( 'Continue Reading', 'braillewright' ),
			'sanitize_callback' => 'braillewright_sanitize_text',
		)
	);
	// Read More text - control
	$wp_customize->add_control(
		'read_more_text',
		array(
			'label'    => __( 'Read More button text', 'braillewright' ),
			'section'  => 'braillewright_blog',
			'settings' => 'read_more_text',
			'type'     => 'text',
		)
	);

	/***** Display Controls *****/

	// section
	$wp_customize->add_section(
		'braillewright_display',
		array(
			'title'       => __( 'Show/Hide Elements', 'braillewright' ),
			'priority'    => 55,
		)
	);
	// setting - post author
	$wp_customize->add_setting(
		'display_post_author',
		array(
			'default'           => 'show',
			'sanitize_callback' => 'braillewright_sanitize_show_hide',
		)
	);
	// control - post author
	$wp_customize->add_control(
		'display_post_author',
		array(
			'type'    => 'radio',
			'label'   => __( 'Post author name in byline', 'braillewright' ),
			'section' => 'braillewright_display',
			'setting' => 'display_post_author',
			'choices' => array(
				'show' => __( 'Show', 'braillewright' ),
				'hide' => __( 'Hide', 'braillewright' ),
			),
		)
	);
	// setting - post date
	$wp_customize->add_setting(
		'display_post_date',
		array(
			'default'           => 'show',
			'sanitize_callback' => 'braillewright_sanitize_show_hide',
		)
	);
	// control - post author
	$wp_customize->add_control(
		'display_post_date',
		array(
			'type'    => 'radio',
			'label'   => __( 'Post date in byline', 'braillewright' ),
			'section' => 'braillewright_display',
			'setting' => 'display_post_date',
			'choices' => array(
				'show' => __( 'Show', 'braillewright' ),
				'hide' => __( 'Hide', 'braillewright' ),
			),
		)
	);

	/***** Additional Options  *****/

	// section
	$wp_customize->add_section(
		'braillewright_additional_options',
		array(
			'title'    => __( 'Additional Options', 'braillewright' ),
			'priority' => 70,
		)
	);
	// setting - scroll-to-top arrow
	$wp_customize->add_setting(
		'scroll_to_top',
		array(
			'default'           => 'no',
			'sanitize_callback' => 'braillewright_sanitize_yes_no_settings',
		)
	);
	// control - scroll-to-top arrow
	$wp_customize->add_control(
		'scroll_to_top',
		array(
			'label'    => __( 'Display Scroll-to-top arrow?', 'braillewright' ),
			'section'  => 'braillewright_additional_options',
			'settings' => 'scroll_to_top',
			'type'     => 'radio',
			'choices'  => array(
				'yes' => __( 'Yes', 'braillewright' ),
				'no'  => __( 'No', 'braillewright' ),
			),
		)
	);
	// setting - last updated
	$wp_customize->add_setting(
		'last_updated',
		array(
			'default'           => 'no',
			'sanitize_callback' => 'braillewright_sanitize_yes_no_settings',
		)
	);
	// control - last updated
	$wp_customize->add_control(
		'last_updated',
		array(
			'label'    => __( 'Display the date each post was last updated?', 'braillewright' ),
			'section'  => 'braillewright_additional_options',
			'settings' => 'last_updated',
			'type'     => 'radio',
			'choices'  => array(
				'yes' => __( 'Yes', 'braillewright' ),
				'no'  => __( 'No', 'braillewright' ),
			),
		)
	);

	/***** Custom CSS *****/

	if ( function_exists( 'wp_update_custom_css_post' ) ) {
		// Migrate any existing theme CSS to the core option added in WordPress 4.7.
		$css = get_theme_mod( 'custom_css' );
		if ( $css ) {
			$core_css = wp_get_custom_css(); // Preserve any CSS already added to the core option.
			$return   = wp_update_custom_css_post( $core_css . $css );
			if ( ! is_wp_error( $return ) ) {
				// Remove the old theme_mod, so that the CSS is stored in only one place moving forward.
				remove_theme_mod( 'custom_css' );
			}
		}
	} else {
		// section
		$wp_customize->add_section(
			'braillewright_custom_css',
			array(
				'title'    => __( 'Custom CSS', 'braillewright' ),
				'priority' => 75,
			)
		);
		// setting
		$wp_customize->add_setting(
			'custom_css',
			array(
				'sanitize_callback' => 'braillewright_sanitize_css',
				'transport'         => 'postMessage',
			)
		);
		// control
		$wp_customize->add_control(
			'custom_css',
			array(
				'type'     => 'textarea',
				'label'    => __( 'Add Custom CSS Here', 'braillewright' ),
				'section'  => 'braillewright_custom_css',
				'settings' => 'custom_css',
			)
		);
	}
}

/***** Custom Sanitization Functions *****/

/*
 * Sanitize settings with show/hide as options
 * Used in: search bar
 */
function braillewright_sanitize_all_show_hide_settings( $input ) {

	$valid = array(
		'show' => __( 'Show', 'braillewright' ),
		'hide' => __( 'Hide', 'braillewright' ),
	);

	return array_key_exists( $input, $valid ) ? $input : '';
}

/*
 * sanitize email address
 * Used in: Social Media Icons
 */
function braillewright_sanitize_email( $input ) {
	return sanitize_email( $input );
}

// sanitize yes/no settings
function braillewright_sanitize_yes_no_settings( $input ) {

	$valid = array(
		'yes' => __( 'Yes', 'braillewright' ),
		'no'  => __( 'No', 'braillewright' ),
	);

	return array_key_exists( $input, $valid ) ? $input : '';
}

function braillewright_sanitize_text( $input ) {
	return wp_kses_post( force_balance_tags( $input ) );
}

function braillewright_sanitize_skype( $input ) {
	return esc_url_raw( $input, array( 'http', 'https', 'skype' ) );
}

function braillewright_sanitize_css( $css ) {
	$css = wp_kses( $css, array( '\'', '\"' ) );
	$css = str_replace( '&gt;', '>', $css );

	return $css;
}

function braillewright_sanitize_show_hide( $input ) {

	$valid = array(
		'show' => __( 'Show', 'braillewright' ),
		'hide' => __( 'Hide', 'braillewright' ),
	);

	return array_key_exists( $input, $valid ) ? $input : '';
}

function braillewright_sanitize_layout_settings( $input ) {

	/*
	 * Also allow layouts only included in the premium plugin.
	 * Needs to be done this way b/c sanitize_callback cannot by updated
	 * via get_setting()
	 */
	$valid = array(
		'right'      => __( 'Right sidebar', 'braillewright' ),
		'left'       => __( 'Left sidebar', 'braillewright' ),
		'narrow'     => __( 'No sidebar - Narrow', 'braillewright' ),
		'wide'       => __( 'No sidebar - Wide', 'braillewright' ),
		'two-right'  => __( 'Two column - Right sidebar', 'braillewright' ),
		'two-left'   => __( 'Two column - Left sidebar', 'braillewright' ),
		'two-narrow' => __( 'Two column - No Sidebar - Narrow', 'braillewright' ),
		'two-wide'   => __( 'Two column - No Sidebar - Wide', 'braillewright' ),
	);

	return array_key_exists( $input, $valid ) ? $input : '';
}

function braillewright_sanitize_phone( $input ) {
	if ( $input != '' ) {
		return esc_url_raw( 'tel:' . $input, array( 'tel' ) );
	} else {
		return '';
	}
}


// The upstream Customizer "upgrade" upsell ad was removed during the de-brand:
// it injected a dead "#" link and is unnecessary for the in-house build. If
// Braillewright is ever distributed separately, add a proper upsell here.
