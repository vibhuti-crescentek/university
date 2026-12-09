<?php
/**
 * Demo content importer: creates the 10 sample programs (5 undergraduate, 5 postgraduate)
 * with their program types, meta, content sections and images.
 *
 * Used by the Appearance → Import Demo Data screen (inc/admin-demo-import.php) and by the
 * `wp university seed-programs` command. Images are copied from the theme's assets/images/
 * folder, so nothing is downloaded and the import works on any host.
 *
 * @package University
 */

defined( 'ABSPATH' ) || exit;

/**
 * Creates, updates and removes the demo programs.
 */
class University_Demo_Importer {

	/**
	 * Meta key marking posts and attachments created by the importer.
	 *
	 * Programs store 1; images store their file name in assets/images/.
	 */
	const SEED_META = '_university_seeded';

	/**
	 * Attachment IDs of imported theme images, keyed by file name.
	 *
	 * @var int[]
	 */
	private $images = array();

	/**
	 * Progress messages from the last run, oldest first.
	 *
	 * @var string[]
	 */
	private $messages = array();

	/**
	 * Create the demo programs.
	 *
	 * Programs that already exist (matched by slug) are skipped, unless $overwrite is true.
	 *
	 * @param bool $overwrite Replace existing programs with the demo content.
	 * @return array|WP_Error Counts (created, updated, skipped, images) on success.
	 */
	public function import( $overwrite = false ) {
		$this->messages = array();

		if ( ! post_type_exists( 'program' ) || ! taxonomy_exists( 'program-type' ) ) {
			return new WP_Error( 'university_demo_unavailable', __( 'The program post type is not registered. Is the University theme active?', 'university' ) );
		}

		$types = $this->ensure_program_types();
		if ( is_wp_error( $types ) ) {
			return $types;
		}

		$result = array(
			'created' => 0,
			'updated' => 0,
			'skipped' => 0,
			'images'  => 0,
		);

		$images_before = count( $this->demo_image_ids() );

		foreach ( $this->programs() as $program ) {
			$existing = get_page_by_path( $program['slug'], OBJECT, 'program' );

			if ( $existing && ! $overwrite ) {
				++$result['skipped'];
				/* translators: %s: program title. */
				$this->messages[] = sprintf( __( 'Skipped (already exists): %s', 'university' ), $program['title'] );
				continue;
			}

			$post_id = $this->save_program( $program, $existing ? $existing->ID : 0, $types );
			if ( is_wp_error( $post_id ) ) {
				return $post_id;
			}

			if ( $existing ) {
				++$result['updated'];
				/* translators: %s: program title. */
				$this->messages[] = sprintf( __( 'Updated: %s', 'university' ), $program['title'] );
			} else {
				++$result['created'];
				/* translators: %s: program title. */
				$this->messages[] = sprintf( __( 'Created: %s', 'university' ), $program['title'] );
			}
		}

		$result['images'] = count( $this->demo_image_ids() ) - $images_before;

		return $result;
	}

	/**
	 * Delete the demo programs, and optionally the demo images.
	 *
	 * Only content marked by the importer is deleted; programs added by hand are never touched.
	 *
	 * @param bool $delete_images Also delete the images the importer added to the Media Library.
	 * @return array Counts (programs, images).
	 */
	public function remove( $delete_images = false ) {
		$this->messages = array();
		$this->images   = array();

		$programs = $this->demo_program_ids();
		foreach ( $programs as $id ) {
			wp_delete_post( $id, true );
		}

		$images = $delete_images ? $this->demo_image_ids() : array();
		foreach ( $images as $id ) {
			$this->delete_image_sizes( $id );
			wp_delete_attachment( $id, true );
		}

		return array(
			'programs' => count( $programs ),
			'images'   => count( $images ),
		);
	}

	/**
	 * What demo content is on the site now.
	 *
	 * @return array Counts (programs, total, images, total_images).
	 */
	public function status() {
		return array(
			'programs'     => count( $this->demo_program_ids() ),
			'total'        => count( $this->programs() ),
			'images'       => count( $this->demo_image_ids() ),
			'total_images' => count( $this->image_files() ),
		);
	}

	/**
	 * Progress messages from the last import or removal.
	 *
	 * @return string[]
	 */
	public function messages() {
		return $this->messages;
	}

	/**
	 * Every image file the demo content uses, without duplicates.
	 *
	 * @return string[]
	 */
	public function image_files() {
		$files = array();
		foreach ( $this->programs() as $program ) {
			$files[] = $program['image'];
			foreach ( $program['sections'] as $section ) {
				if ( isset( $section[2] ) ) {
					$files[] = $section[2];
				}
			}
		}
		return array_values( array_unique( $files ) );
	}

	/**
	 * Make sure the default program types exist, and return their term IDs by slug.
	 *
	 * Checked on every run (not only once, like university_ensure_program_types()), so a
	 * deleted type is created again.
	 *
	 * @return int[]|WP_Error
	 */
	private function ensure_program_types() {
		$ids = array();

		foreach ( university_default_program_types() as $slug => $name ) {
			$term = get_term_by( 'slug', $slug, 'program-type' );

			if ( $term ) {
				$ids[ $slug ] = (int) $term->term_id;
				continue;
			}

			$inserted = wp_insert_term( $name, 'program-type', array( 'slug' => $slug ) );
			if ( is_wp_error( $inserted ) ) {
				return $inserted;
			}

			$ids[ $slug ] = (int) $inserted['term_id'];
			/* translators: %s: program type name. */
			$this->messages[] = sprintf( __( 'Created program type: %s', 'university' ), $name );
		}

		return $ids;
	}

	/**
	 * Insert or update one program with its terms, meta and featured image.
	 *
	 * @param array $program Program data from programs().
	 * @param int   $post_id Existing post ID, or 0 to insert.
	 * @param int[] $types   Program type term IDs by slug.
	 * @return int|WP_Error Post ID.
	 */
	private function save_program( $program, $post_id, $types ) {
		if ( empty( $types[ $program['type'] ] ) ) {
			/* translators: %s: program type slug. */
			return new WP_Error( 'university_demo_missing_type', sprintf( __( 'Program type "%s" is missing.', 'university' ), $program['type'] ) );
		}

		$thumbnail = $this->image( $program['image'] );
		if ( is_wp_error( $thumbnail ) ) {
			return $thumbnail;
		}

		$sections = array();
		foreach ( $program['sections'] as $section ) {
			$image = isset( $section[2] ) ? $this->image( $section[2] ) : 0;
			if ( is_wp_error( $image ) ) {
				return $image;
			}

			$sections[] = array(
				'title'       => $section[0],
				'description' => $section[1],
				'image'       => $image,
			);
		}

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
			return $post_id;
		}

		wp_set_object_terms( $post_id, array( $types[ $program['type'] ] ), 'program-type' );

		// update_post_meta() runs the sanitize callbacks registered in inc/meta-program.php.
		update_post_meta( $post_id, 'academic_year', $program['academic_year'] );
		update_post_meta( $post_id, 'duration', $program['duration'] );
		update_post_meta( $post_id, 'content_sections', $sections );

		set_post_thumbnail( $post_id, $thumbnail );
		update_post_meta( $post_id, self::SEED_META, 1 );

		return (int) $post_id;
	}

	/**
	 * Attachment ID for a theme image, adding it to the Media Library on first use.
	 *
	 * @param string $file File name in assets/images/.
	 * @return int|WP_Error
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
				'meta_key'       => self::SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs only when an admin imports demo content.
				'meta_value'     => $file, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value -- Runs only when an admin imports demo content.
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
			/* translators: %s: image file name. */
			return new WP_Error( 'university_demo_missing_image', sprintf( __( 'The theme image %s is missing.', 'university' ), $file ) );
		}

		// media_handle_sideload() moves the file, so give it a temporary copy.
		$tmp = wp_tempnam( $file );
		if ( ! $tmp || ! copy( $source, $tmp ) ) {
			/* translators: %s: image file name. */
			return new WP_Error( 'university_demo_copy_failed', sprintf( __( 'Could not copy %s to a temporary file.', 'university' ), $file ) );
		}

		$label = str_replace( array( '-', '.png' ), array( ' ', '' ), $file );

		$attachment_id = media_handle_sideload(
			array(
				'name'     => $file,
				'tmp_name' => $tmp,
			),
			0,
			ucwords( $label )
		);

		if ( is_wp_error( $attachment_id ) ) {
			wp_delete_file( $tmp );
			return $attachment_id;
		}

		update_post_meta( $attachment_id, self::SEED_META, $file );
		update_post_meta( $attachment_id, '_wp_attachment_image_alt', ucfirst( $label ) );

		/* translators: %s: image file name. */
		$this->messages[] = sprintf( __( 'Added image: %s', 'university' ), $file );

		$this->images[ $file ] = (int) $attachment_id;
		return $this->images[ $file ];
	}

	/**
	 * Delete the resized copies of an image, before the attachment itself is deleted.
	 *
	 * Core's wp_delete_attachment() skips them on Windows: path_is_absolute() does not treat
	 * "C:/..." as absolute, so path_join() builds a path that does not exist. Without this,
	 * the next import gets "-1" file names. On other systems the files are already gone
	 * when core looks for them, which is harmless.
	 *
	 * @param int $attachment_id Attachment ID.
	 */
	private function delete_image_sizes( $attachment_id ) {
		$file = get_attached_file( $attachment_id );
		$meta = wp_get_attachment_metadata( $attachment_id );

		if ( ! $file || ! is_array( $meta ) ) {
			return;
		}

		$dir   = dirname( $file );
		$names = array();

		if ( ! empty( $meta['sizes'] ) && is_array( $meta['sizes'] ) ) {
			foreach ( $meta['sizes'] as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$names[] = $size['file'];
				}
			}
		}

		if ( ! empty( $meta['original_image'] ) ) {
			$names[] = $meta['original_image'];
		}

		foreach ( array_unique( $names ) as $name ) {
			// wp_basename() keeps the delete inside the image's own folder.
			wp_delete_file_from_directory( $dir . '/' . wp_basename( $name ), $dir );
		}
	}

	/**
	 * IDs of the programs the importer created, in any status.
	 *
	 * @return int[]
	 */
	private function demo_program_ids() {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'program',
					'post_status'    => 'any',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_key'       => self::SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs only on the importer screen and in WP-CLI.
				)
			)
		);
	}

	/**
	 * IDs of the images the importer added to the Media Library.
	 *
	 * @return int[]
	 */
	private function demo_image_ids() {
		return array_map(
			'intval',
			get_posts(
				array(
					'post_type'      => 'attachment',
					'post_status'    => 'inherit',
					'posts_per_page' => -1,
					'fields'         => 'ids',
					'meta_key'       => self::SEED_META, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Runs only on the importer screen and in WP-CLI.
				)
			)
		);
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
