<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Added by a student: https://github.com/Tahapd
 */
final class CY_Shortcodes {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_shortcode( 'cy_courses', array( $this, 'render_courses' ) );
    }

    /**
     * Renders a grid of published courses.
     *
     * Usage: [cy_courses count="6" level="" topic=""]
     *
     * @param array|string $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function render_courses( $atts ) {

        $atts = shortcode_atts(
            array(
                'count' => 6,
                'level' => '',   // Course level name or slug.
                'topic' => '',   // Course topic name or slug.
            ),
            $atts,
            'cy_courses'
        );

        $args = array(
            'post_type'      => 'course',
            'post_status'    => 'publish',
            'posts_per_page' => max( 1, absint( $atts['count'] ) ),
            'no_found_rows'  => true,
        );

        $tax_query = array();
        $filters   = array(
            'course_level' => $atts['level'],
            'course_topic' => $atts['topic'],
        );

        foreach ( $filters as $taxonomy => $slug ) {
            if ( '' === $slug ) {
                continue;
            }

            // Look up the term by slug first, then fall back to its name.
            $value = trim( sanitize_text_field( $slug ) );
            $term  = get_term_by( 'slug', $value, $taxonomy );
            if ( ! $term ) {
                $term = get_term_by( 'name', $value, $taxonomy );
            }

            // An unknown term uses ID 0, so no courses are returned.
            $tax_query[] = array(
                'taxonomy' => $taxonomy,
                'field'    => 'term_id',
                'terms'    => $term ? $term->term_id : 0,
            );
        }

        if ( $tax_query ) {
            $args['tax_query'] = $tax_query;
        }

        $query = new WP_Query( $args );

        if ( ! $query->have_posts() ) {
            return '<p class="cy-empty">' . esc_html__( 'دوره‌ای یافت نشد.', 'course-yar' ) . '</p>';
        }

        // Load the Vazirmatn font for the course cards.
        wp_enqueue_style( 'cy-font', 'https://fonts.googleapis.com/css2?family=Vazirmatn:wght@400;500;700;800&display=swap', array(), null );

        // Load the stylesheet only on pages that use the shortcode.
        wp_enqueue_style( 'cy-style', CY_URL . 'assets/css/cy-style.css', array(), filemtime( CY_PATH . 'assets/css/cy-style.css' ) );

        // Shortcodes must return their output instead of printing it.
        ob_start();
        echo '<div class="cy-courses" dir="rtl">';

        while ( $query->have_posts() ) {
            $query->the_post();
            $this->render_card( get_the_ID() );
        }

        echo '</div>';
        wp_reset_postdata();

        return ob_get_clean();
    }

    /**
     * Converts Latin digits to Persian digits.
     *
     * @param string $text Text containing digits.
     * @return string
     */
    private function persian_digits( $text ) {
        return str_replace( range( 0, 9 ), array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ), $text );
    }

    /**
     * Prints a single course card.
     *
     * @param int $post_id Course post ID.
     */
    private function render_card( $post_id ) {
        $instructor = get_post_meta( $post_id, '_cy_instructor', true );
        $duration   = absint( get_post_meta( $post_id, '_cy_duration', true ) );
        $capacity   = absint( get_post_meta( $post_id, '_cy_capacity', true ) );
        $price      = absint( get_post_meta( $post_id, '_cy_price', true ) );
        ?>
        <article class="cy-course">
            <?php if ( has_post_thumbnail( $post_id ) ) : ?>
                <div class="cy-thumb"><?php echo get_the_post_thumbnail( $post_id, 'medium_large' ); ?></div>
            <?php endif; ?>
            <h3>
                <a href="<?php echo esc_url( get_permalink( $post_id ) ); ?>">
                    <?php echo esc_html( get_the_title( $post_id ) ); ?>
                </a>
            </h3>
            <ul>
                <?php if ( $instructor ) : ?>
                    <li><?php echo esc_html__( 'مدرس:', 'course-yar' ) . ' ' . esc_html( $instructor ); ?></li>
                <?php endif; ?>
                <?php if ( $duration ) : ?>
                    <li><?php echo esc_html__( 'مدت (ساعت):', 'course-yar' ) . ' ' . esc_html( $this->persian_digits( number_format_i18n( $duration ) ) ); ?></li>
                <?php endif; ?>
                <?php if ( $capacity ) : ?>
                    <li><?php echo esc_html__( 'ظرفیت:', 'course-yar' ) . ' ' . esc_html( $this->persian_digits( number_format_i18n( $capacity ) ) ); ?></li>
                <?php endif; ?>
                <li class="cy-price">
                    <?php
                    echo $price
                        ? esc_html( $this->persian_digits( number_format_i18n( $price ) ) . ' ' . __( 'تومان', 'course-yar' ) )
                        : esc_html__( 'رایگان', 'course-yar' );
                    ?>
                </li>
            </ul>
        </article>
        <?php
    }
}
/*
 * The following parts were added by a student: https://github.com/Tahapd
 * مثال‌ها:
 * [cy_courses]
 * [cy_courses count="4"]
 * [cy_courses count="3" level="مقدماتی"]
 * [cy_courses count="6" topic="برنامه‌نویسی"]
 * [cy_courses count="3" level="مقدماتی" topic="برنامه‌نویسی"]
 */
