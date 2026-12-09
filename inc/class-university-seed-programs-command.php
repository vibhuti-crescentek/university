<?php
/**
 * WP-CLI command that creates the 10 sample programs (5 undergraduate, 5 postgraduate).
 *
 * Usage:
 *   wp university seed-programs            Create missing sample programs.
 *   wp university seed-programs --force    Also overwrite existing sample programs.
 *   wp university seed-programs --reset    Delete the sample programs, then exit.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	return;
}

/**
 * Seeds sample programs for the Programs module.
 */
class University_Seed_Programs_Command {

	/**
	 * Meta key marking posts and attachments created by this command.
	 */
	const SEED_META = '_university_seeded';

	/**
	 * Attachment IDs of imported theme images, keyed by file name.
	 *
	 * @var int[]
	 */
	private $images = array();

	/**
	 * Create the sample programs.
	 *
	 * ## OPTIONS
	 *
	 * [--force]
	 * : Overwrite sample programs that already exist.
	 *
	 * [--reset]
	 * : Delete the sample programs created by this command and exit.
	 *
	 * ## EXAMPLES
	 *
	 *     wp university seed-programs
	 *     wp university seed-programs --force
	 *
	 * @param array $args       Positional arguments.
	 * @param array $assoc_args Associative arguments.
	 */
	public function __invoke( $args, $assoc_args ) {
		if ( ! post_type_exists( 'program' ) || ! taxonomy_exists( 'program-type' ) ) {
			WP_CLI::error( 'The program post type is not registered. Is the University theme active?' );
		}

		if ( WP_CLI\Utils\get_flag_value( $assoc_args, 'reset', false ) ) {
			$this->reset();
			return;
		}

		university_ensure_program_types();

		$force   = (bool) WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false );
		$created = 0;
		$updated = 0;
		$skipped = 0;

		foreach ( $this->programs() as $program ) {
			$existing = get_page_by_path( $program['slug'], OBJECT, 'program' );

			if ( $existing && ! $force ) {
				++$skipped;
				WP_CLI::log( sprintf( 'Skipped (exists): %s', $program['title'] ) );
				continue;
			}

			$post_id = $this->save_program( $program, $existing ? $existing->ID : 0 );

			if ( $existing ) {
				++$updated;
				WP_CLI::log( sprintf( 'Updated: %s (#%d)', $program['title'], $post_id ) );
			} else {
				++$created;
				WP_CLI::log( sprintf( 'Created: %s (#%d)', $program['title'], $post_id ) );
			}
		}

		WP_CLI::success( sprintf( '%d created, %d updated, %d skipped.', $created, $updated, $skipped ) );
	}

	/**
	 * Insert or update one program with its terms, meta and featured image.
	 *
	 * @param array $program Program data from programs().
	 * @param int   $post_id Existing post ID, or 0 to insert.
	 * @return int Post ID.
	 */
	private function save_program( $program, $post_id ) {
		$postarr = array(
			'ID'           => $post_id,
			'post_type'    => 'program',
			'post_status'  => 'publish',
			'post_title'   => $program['title'],
			'post_name'    => $program['slug'],
			'post_excerpt' => $program['excerpt'],
			'post_content' => $this->paragraphs( $program['content'] ),
			'menu_order'   => $program['order'],
		);

		$post_id = $post_id ? wp_update_post( wp_slash( $postarr ), true ) : wp_insert_post( wp_slash( $postarr ), true );

		if ( is_wp_error( $post_id ) ) {
			WP_CLI::error( sprintf( '%s: %s', $program['title'], $post_id->get_error_message() ) );
		}

		$term = get_term_by( 'slug', $program['type'], 'program-type' );
		if ( ! $term ) {
			WP_CLI::error( sprintf( 'Program type "%s" is missing.', $program['type'] ) );
		}
		wp_set_object_terms( $post_id, array( (int) $term->term_id ), 'program-type' );

		// update_post_meta() runs the sanitize callbacks registered in inc/meta-program.php.
		update_post_meta( $post_id, 'academic_year', $program['academic_year'] );
		update_post_meta( $post_id, 'duration', $program['duration'] );

		$sections = array();
		foreach ( $program['sections'] as $section ) {
			$sections[] = array(
				'title'       => $section[0],
				'description' => $section[1],
				'image'       => isset( $section[2] ) ? $this->image( $section[2] ) : 0,
			);
		}
		update_post_meta( $post_id, 'content_sections', $sections );

		set_post_thumbnail( $post_id, $this->image( $program['image'] ) );
		update_post_meta( $post_id, self::SEED_META, 1 );

		return (int) $post_id;
	}

	/**
	 * Attachment ID for a theme image, importing it into the Media Library on first use.
	 *
	 * @param string $file File name in assets/images/.
	 * @return int
	 */
	private function image( $file ) {
		if ( isset( $this->images[ $file ] ) ) {
			return $this->images[ $file ];
		}

		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'inherit',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => self::SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only.
				'meta_value'     => $file, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- CLI only.
			)
		);

		if ( $found ) {
			$this->images[ $file ] = (int) $found[0];
			return $this->images[ $file ];
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		$source = get_theme_file_path( 'assets/images/' . $file );
		if ( ! is_readable( $source ) ) {
			WP_CLI::error( sprintf( 'Image not found: %s', $source ) );
		}

		// media_handle_sideload() moves the file, so give it a temporary copy.
		$tmp = wp_tempnam( $file );
		copy( $source, $tmp );

		$attachment_id = media_handle_sideload(
			array(
				'name'     => $file,
				'tmp_name' => $tmp,
			),
			0,
			ucwords( str_replace( array( '-', '.png' ), array( ' ', '' ), $file ) )
		);

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $tmp );
			WP_CLI::error( sprintf( 'Could not import %s: %s', $file, $attachment_id->get_error_message() ) );
		}

		update_post_meta( $attachment_id, self::SEED_META, $file );
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', ucfirst( str_replace( array( '-', '.png' ), array( ' ', '' ), $file ) ) );

		WP_CLI::log( sprintf( 'Imported image: %s (#%d)', $file, $attachment_id ) );

		$this->images[ $file ] = (int) $attachment_id;
		return $this->images[ $file ];
	}

	/**
	 * Delete every program created by this command. Imported images are kept for reuse.
	 */
	private function reset() {
		$ids = get_posts(
			array(
				'post_type'      => 'program',
				'post_status'    => 'any',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_key'       => self::SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- CLI only.
			)
		);

		foreach ( $ids as $id ) {
			wp_delete_post( $id, true );
		}

		WP_CLI::success( sprintf( 'Deleted %d sample programs.', count( $ids ) ) );
	}

	/**
	 * Wrap plain paragraphs in paragraph blocks for the block editor.
	 *
	 * @param string[] $paragraphs Paragraph text.
	 * @return string
	 */
	private function paragraphs( $paragraphs ) {
		$out = '';
		foreach ( $paragraphs as $text ) {
			$out .= "<!-- wp:paragraph -->\n<p>" . esc_html( $text ) . "</p>\n<!-- /wp:paragraph -->\n\n";
		}
		return trim( $out );
	}

	/**
	 * The sample programs.
	 *
	 * Sections are [ title, description, optional image file ].
	 *
	 * @return array[]
	 */
	private function programs() {
		$ug_sections = static function ( $focus, $image ) {
			return array(
				array( 'Programme overview', sprintf( 'A full-time UK degree taught in Mumbai, focused on %s. You learn through lectures, small-group tutorials and hands-on projects.', $focus ), $image ),
				array( 'What you will study', 'Core modules build the foundations in the first years, and optional modules let you specialise in your final year.' ),
				array( 'Careers', 'Graduates go on to roles in industry, research and the public sector, or continue to postgraduate study.', 'careers-students.png' ),
			);
		};

		$pg_sections = static function ( $focus, $image ) {
			return array(
				array( 'Programme overview', sprintf( 'An advanced, career-focused programme in %s, taught by academics and industry practitioners.', $focus ), $image ),
				array( 'Entry requirements', 'A relevant undergraduate degree (2:1 or equivalent) and proof of English language proficiency.' ),
				array( 'Your future', 'Graduates join the University of Aberdeen alumni network across more than 140 countries.', 'alumni-graduates.png' ),
			);
		};

		return array(
			// Undergraduate.
			array(
				'title'         => 'BSc Computer Science and Artificial Intelligence',
				'slug'          => 'bsc-computer-science-and-artificial-intelligence',
				'type'          => 'undergraduate',
				'academic_year' => '2026-27',
				'duration'      => '4 Years',
				'image'         => 'programme-ug.png',
				'excerpt'       => 'Build intelligent systems, from algorithms and software engineering to machine learning.',
				'content'       => array(
					'Computer Science and Artificial Intelligence combines the foundations of computing with the methods behind modern AI.',
					'You will write software from the first term and finish with an individual project on a real problem.',
				),
				'sections'      => $ug_sections( 'computing and artificial intelligence', 'programme-ug.png' ),
				'order'         => 1,
			),
			array(
				'title'         => 'BA Business Management',
				'slug'          => 'ba-business-management',
				'type'          => 'undergraduate',
				'academic_year' => '2026-27',
				'duration'      => '3 Years',
				'image'         => 'why-choose.png',
				'excerpt'       => 'Learn how organisations are led, financed and grown in a global economy.',
				'content'       => array(
					'Business Management covers strategy, marketing, finance and people management.',
					'Case studies and live projects with partner companies connect theory to practice.',
				),
				'sections'      => $ug_sections( 'management, strategy and entrepreneurship', 'why-choose.png' ),
				'order'         => 2,
			),
			array(
				'title'         => 'BSc Biomedical Sciences',
				'slug'          => 'bsc-biomedical-sciences',
				'type'          => 'undergraduate',
				'academic_year' => '2026-27',
				'duration'      => '4 Years',
				'image'         => 'news-featured.png',
				'excerpt'       => 'Study the science of human health and disease in modern laboratories.',
				'content'       => array(
					'Biomedical Sciences explores how the human body works and what happens when it goes wrong.',
					'Laboratory work runs through every year of the degree.',
				),
				'sections'      => $ug_sections( 'human biology, disease and laboratory science', 'news-1.png' ),
				'order'         => 3,
			),
			array(
				'title'         => 'BSc Finance and Accounting',
				'slug'          => 'bsc-finance-and-accounting',
				'type'          => 'undergraduate',
				'academic_year' => '2025-26',
				'duration'      => '3 Years',
				'image'         => 'stat-tower.png',
				'excerpt'       => 'Develop the analytical skills used in banking, audit and corporate finance.',
				'content'       => array(
					'Finance and Accounting prepares you for professional careers in financial services.',
					'Modules are mapped to professional accounting bodies for exemptions.',
				),
				'sections'      => $ug_sections( 'finance, accounting and financial analysis', 'stat-tower.png' ),
				'order'         => 4,
			),
			array(
				'title'         => 'BA Psychology',
				'slug'          => 'ba-psychology',
				'type'          => 'undergraduate',
				'academic_year' => '2025-26',
				'duration'      => '3 Years',
				'image'         => 'student-portrait.png',
				'excerpt'       => 'Understand how people think, feel and behave, and how to study it.',
				'content'       => array(
					'Psychology covers cognitive, social, developmental and biological approaches to the mind.',
					'You will design and run your own studies using research methods and statistics.',
				),
				'sections'      => $ug_sections( 'the science of mind and behaviour', 'student-portrait.png' ),
				'order'         => 5,
			),

			// Postgraduate.
			array(
				'title'         => 'MSc Data Science',
				'slug'          => 'msc-data-science',
				'type'          => 'postgraduate',
				'academic_year' => '2026-27',
				'duration'      => '1 Year',
				'image'         => 'programme-pg.png',
				'excerpt'       => 'Turn large data sets into decisions with statistics, programming and machine learning.',
				'content'       => array(
					'The MSc Data Science gives graduates from any quantitative background the skills to work with data at scale.',
					'The programme ends with a dissertation, often in partnership with industry.',
				),
				'sections'      => $pg_sections( 'data science and machine learning', 'news-3.png' ),
				'order'         => 1,
			),
			array(
				'title'         => 'MBA Global Business',
				'slug'          => 'mba-global-business',
				'type'          => 'postgraduate',
				'academic_year' => '2026-27',
				'duration'      => '2 Years',
				'image'         => 'careers-students.png',
				'excerpt'       => 'A leadership programme for professionals ready to manage across borders.',
				'content'       => array(
					'The MBA Global Business develops senior leaders for international organisations.',
					'Teaching combines core management disciplines with leadership development and a consultancy project.',
				),
				'sections'      => $pg_sections( 'international business leadership', 'careers-students.png' ),
				'order'         => 2,
			),
			array(
				'title'         => 'MSc International Banking and Finance',
				'slug'          => 'msc-international-banking-and-finance',
				'type'          => 'postgraduate',
				'academic_year' => '2026-27',
				'duration'      => '1 Year',
				'image'         => 'news-2.png',
				'excerpt'       => 'Specialise in global banking, investment and financial regulation.',
				'content'       => array(
					'International Banking and Finance examines how financial institutions operate in global markets.',
					'You will use industry-standard data and tools to analyse markets and risk.',
				),
				'sections'      => $pg_sections( 'banking, investment and financial regulation', 'news-2.png' ),
				'order'         => 3,
			),
			array(
				'title'         => 'MSc Artificial Intelligence',
				'slug'          => 'msc-artificial-intelligence',
				'type'          => 'postgraduate',
				'academic_year' => '2025-26',
				'duration'      => '1 Year',
				'image'         => 'news-4.png',
				'excerpt'       => 'Design, build and evaluate AI systems responsibly.',
				'content'       => array(
					'The MSc Artificial Intelligence covers machine learning, natural language processing and AI ethics.',
					'Projects let you apply these methods to problems in science, health and industry.',
				),
				'sections'      => $pg_sections( 'artificial intelligence and its responsible use', 'programme-ug.png' ),
				'order'         => 4,
			),
			array(
				'title'         => 'MSc Public Health',
				'slug'          => 'msc-public-health',
				'type'          => 'postgraduate',
				'academic_year' => '2025-26',
				'duration'      => '2 Years',
				'image'         => 'alumni-graduates.png',
				'excerpt'       => 'Improve the health of populations through research, policy and practice.',
				'content'       => array(
					'Public Health trains you to understand and tackle health challenges at population level.',
					'Modules cover epidemiology, health policy and global health.',
				),
				'sections'      => $pg_sections( 'epidemiology, health policy and global health', 'news-1.png' ),
				'order'         => 5,
			),
		);
	}
}

WP_CLI::add_command( 'university seed-programs', 'University_Seed_Programs_Command' );
