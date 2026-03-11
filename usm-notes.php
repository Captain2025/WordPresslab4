<?php
/**
 * Plugin Name: USM Notes
 * Plugin URI:  https://usm.md/
 * Description: Образовательный плагин для управления заметками с приоритетами и датами напоминаний.
 * Version:     1.0.0
 * Author:      USM Student
 * Author URI:  https://usm.md/
 * License:     GPL-2.0+
 * Text Domain: usm-notes
 */

// Прямой доступ запрещён
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/* =============================================================
   ШАГ 3: Регистрация пользовательского типа записей (CPT)
   ============================================================= */

/**
 * Регистрирует CPT "usm_note" (Заметки).
 */
function usm_notes_register_cpt() {
    $labels = [
        'name'               => __( 'Заметки',                   'usm-notes' ),
        'singular_name'      => __( 'Заметка',                   'usm-notes' ),
        'add_new'            => __( 'Добавить заметку',           'usm-notes' ),
        'add_new_item'       => __( 'Добавить новую заметку',     'usm-notes' ),
        'edit_item'          => __( 'Редактировать заметку',      'usm-notes' ),
        'new_item'           => __( 'Новая заметка',              'usm-notes' ),
        'view_item'          => __( 'Просмотр заметки',           'usm-notes' ),
        'search_items'       => __( 'Поиск заметок',              'usm-notes' ),
        'not_found'          => __( 'Заметки не найдены',         'usm-notes' ),
        'not_found_in_trash' => __( 'В корзине заметок нет',     'usm-notes' ),
        'all_items'          => __( 'Все заметки',                'usm-notes' ),
        'menu_name'          => __( 'Заметки',                   'usm-notes' ),
    ];

    $args = [
        'labels'             => $labels,
        'public'             => true,
        'publicly_queryable' => true,
        'show_ui'            => true,
        'show_in_menu'       => true,
        'query_var'          => true,
        'rewrite'            => [ 'slug' => 'usm-notes' ],
        'capability_type'    => 'post',
        'has_archive'        => true,
        'hierarchical'       => false,
        'menu_position'      => 5,
        'menu_icon'          => 'dashicons-sticky',
        'supports'           => [ 'title', 'editor', 'author', 'thumbnail' ],
    ];

    register_post_type( 'usm_note', $args );
}
add_action( 'init', 'usm_notes_register_cpt' );


/* =============================================================
   ШАГ 4: Регистрация пользовательской таксономии «Приоритет»
   ============================================================= */

/**
 * Регистрирует иерархическую таксономию "usm_priority" для CPT usm_note.
 */
function usm_notes_register_taxonomy() {
    $labels = [
        'name'              => __( 'Приоритеты',            'usm-notes' ),
        'singular_name'     => __( 'Приоритет',             'usm-notes' ),
        'search_items'      => __( 'Поиск приоритетов',     'usm-notes' ),
        'all_items'         => __( 'Все приоритеты',        'usm-notes' ),
        'parent_item'       => __( 'Родительский приоритет','usm-notes' ),
        'parent_item_colon' => __( 'Родительский:',         'usm-notes' ),
        'edit_item'         => __( 'Редактировать',         'usm-notes' ),
        'update_item'       => __( 'Обновить',              'usm-notes' ),
        'add_new_item'      => __( 'Добавить приоритет',    'usm-notes' ),
        'new_item_name'     => __( 'Новый приоритет',       'usm-notes' ),
        'menu_name'         => __( 'Приоритеты',            'usm-notes' ),
    ];

    $args = [
        'hierarchical'      => true,   // как категории
        'labels'            => $labels,
        'show_ui'           => true,
        'show_admin_column' => true,
        'query_var'         => true,
        'public'            => true,
        'rewrite'           => [ 'slug' => 'usm-priority' ],
    ];

    register_taxonomy( 'usm_priority', 'usm_note', $args );
}
add_action( 'init', 'usm_notes_register_taxonomy' );


/* =============================================================
   ШАГ 5: Метабокс — дата напоминания
   ============================================================= */

/**
 * Регистрирует метабокс «Дата напоминания».
 */
function usm_notes_add_meta_box() {
    add_meta_box(
        'usm_reminder_date',
        __( 'Дата напоминания', 'usm-notes' ),
        'usm_notes_meta_box_callback',
        'usm_note',
        'side',
        'high'
    );
}
add_action( 'add_meta_boxes', 'usm_notes_add_meta_box' );

/**
 * Содержимое метабокса.
 *
 * @param WP_Post $post
 */
function usm_notes_meta_box_callback( $post ) {
    // Nonce-поле для защиты
    wp_nonce_field( 'usm_save_reminder_date', 'usm_reminder_date_nonce' );

    $saved = get_post_meta( $post->ID, '_usm_reminder_date', true );
    $today = date( 'Y-m-d' );
    ?>
    <p>
        <label for="usm_reminder_date">
            <strong><?php esc_html_e( 'Выберите дату напоминания:', 'usm-notes' ); ?></strong>
        </label>
    </p>
    <p>
        <input
            type="date"
            id="usm_reminder_date"
            name="usm_reminder_date"
            value="<?php echo esc_attr( $saved ); ?>"
            min="<?php echo esc_attr( $today ); ?>"
            required
            style="width:100%;"
        >
    </p>
    <p style="color:#666;font-size:11px;">
        <?php esc_html_e( 'Дата не может быть в прошлом. Поле обязательно для заполнения.', 'usm-notes' ); ?>
    </p>
    <?php
}

/**
 * Сохраняет дату напоминания при сохранении записи.
 *
 * @param int $post_id
 */
function usm_notes_save_meta( $post_id ) {
    // Проверка nonce
    if (
        ! isset( $_POST['usm_reminder_date_nonce'] ) ||
        ! wp_verify_nonce( $_POST['usm_reminder_date_nonce'], 'usm_save_reminder_date' )
    ) {
        return;
    }

    // Автосохранение — пропускаем
    if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
        return;
    }

    // Проверка прав доступа
    if ( ! current_user_can( 'edit_post', $post_id ) ) {
        return;
    }

    // Проверка типа записи
    if ( get_post_type( $post_id ) !== 'usm_note' ) {
        return;
    }

    // Валидация и сохранение даты
    if ( isset( $_POST['usm_reminder_date'] ) ) {
        $date = sanitize_text_field( $_POST['usm_reminder_date'] );

        if ( empty( $date ) ) {
            // Дата не заполнена — сохраняем сообщение об ошибке в transient
            set_transient( 'usm_note_error_' . $post_id, __( 'Ошибка: поле «Дата напоминания» обязательно для заполнения.', 'usm-notes' ), 45 );
            return;
        }

        $today     = date( 'Y-m-d' );
        $date_time = DateTime::createFromFormat( 'Y-m-d', $date );

        if ( ! $date_time || $date < $today ) {
            set_transient( 'usm_note_error_' . $post_id, __( 'Ошибка: дата напоминания не может быть в прошлом.', 'usm-notes' ), 45 );
            return;
        }

        update_post_meta( $post_id, '_usm_reminder_date', $date );
    }
}
add_action( 'save_post', 'usm_notes_save_meta' );

/**
 * Показывает административное уведомление об ошибке валидации даты.
 */
function usm_notes_admin_notices() {
    global $post;

    if ( ! $post || get_post_type( $post ) !== 'usm_note' ) {
        return;
    }

    $error = get_transient( 'usm_note_error_' . $post->ID );

    if ( $error ) {
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html( $error ) . '</p></div>';
        delete_transient( 'usm_note_error_' . $post->ID );
    }
}
add_action( 'admin_notices', 'usm_notes_admin_notices' );


/* =============================================================
   ШАГ 5 (доп.): Столбец «Дата напоминания» в списке CPT
   ============================================================= */

/**
 * Добавляет столбец «Дата напоминания» в таблицу записей.
 *
 * @param array $columns
 * @return array
 */
function usm_notes_add_columns( $columns ) {
    $new = [];
    foreach ( $columns as $key => $title ) {
        $new[ $key ] = $title;
        if ( $key === 'title' ) {
            $new['usm_reminder_date'] = __( 'Дата напоминания', 'usm-notes' );
        }
    }
    return $new;
}
add_filter( 'manage_usm_note_posts_columns', 'usm_notes_add_columns' );

/**
 * Выводит значение в столбец «Дата напоминания».
 *
 * @param string $column
 * @param int    $post_id
 */
function usm_notes_fill_column( $column, $post_id ) {
    if ( $column === 'usm_reminder_date' ) {
        $date = get_post_meta( $post_id, '_usm_reminder_date', true );
        echo $date ? esc_html( $date ) : '—';
    }
}
add_action( 'manage_usm_note_posts_custom_column', 'usm_notes_fill_column', 10, 2 );

/**
 * Делает столбец сортируемым.
 *
 * @param array $columns
 * @return array
 */
function usm_notes_sortable_columns( $columns ) {
    $columns['usm_reminder_date'] = 'usm_reminder_date';
    return $columns;
}
add_filter( 'manage_edit-usm_note_sortable_columns', 'usm_notes_sortable_columns' );


/* =============================================================
   ШАГ 6: Шорткод [usm_notes priority="X" before_date="YYYY-MM-DD"]
   ============================================================= */

/**
 * Регистрирует стили для фронтенда.
 */
function usm_notes_enqueue_styles() {
    wp_register_style(
        'usm-notes-style',
        plugin_dir_url( __FILE__ ) . 'usm-notes.css',
        [],
        '1.0.0'
    );
}
add_action( 'wp_enqueue_scripts', 'usm_notes_enqueue_styles' );

/**
 * Обработчик шорткода.
 *
 * Использование:
 *   [usm_notes]
 *   [usm_notes priority="high"]
 *   [usm_notes before_date="2025-04-30"]
 *   [usm_notes priority="high" before_date="2025-04-30"]
 *
 * @param array  $atts    Атрибуты шорткода.
 * @return string         HTML-вывод.
 */
function usm_notes_shortcode( $atts ) {

    // Подключаем стили только при использовании шорткода
    wp_enqueue_style( 'usm-notes-style' );

    $atts = shortcode_atts(
        [
            'priority'    => '',
            'before_date' => '',
        ],
        $atts,
        'usm_notes'
    );

    $priority    = sanitize_text_field( $atts['priority'] );
    $before_date = sanitize_text_field( $atts['before_date'] );

    // Строим аргументы WP_Query
    $query_args = [
        'post_type'      => 'usm_note',
        'post_status'    => 'publish',
        'posts_per_page' => -1,
        'orderby'        => 'meta_value',
        'meta_key'       => '_usm_reminder_date',
        'order'          => 'ASC',
    ];

    // Фильтр по приоритету
    if ( ! empty( $priority ) ) {
        $query_args['tax_query'] = [
            [
                'taxonomy' => 'usm_priority',
                'field'    => 'slug',
                'terms'    => $priority,
            ],
        ];
    }

    // Фильтр по дате (до указанной даты включительно)
    if ( ! empty( $before_date ) ) {
        $query_args['meta_query'] = [
            [
                'key'     => '_usm_reminder_date',
                'value'   => $before_date,
                'compare' => '<=',
                'type'    => 'DATE',
            ],
        ];
    }

    $notes_query = new WP_Query( $query_args );

    ob_start();

    if ( $notes_query->have_posts() ) {
        echo '<div class="usm-notes-list">';
        echo '<ul>';

        while ( $notes_query->have_posts() ) {
            $notes_query->the_post();

            $reminder_date = get_post_meta( get_the_ID(), '_usm_reminder_date', true );
            $priorities    = get_the_terms( get_the_ID(), 'usm_priority' );
            $priority_name = ( $priorities && ! is_wp_error( $priorities ) )
                ? esc_html( $priorities[0]->name )
                : '—';

            // Определяем CSS-класс приоритета
            $priority_slug  = ( $priorities && ! is_wp_error( $priorities ) )
                ? sanitize_html_class( $priorities[0]->slug )
                : 'default';

            ?>
            <li class="usm-note-item usm-priority-<?php echo $priority_slug; ?>">
                <h3 class="usm-note-title">
                    <a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
                </h3>
                <div class="usm-note-meta">
                    <span class="usm-note-priority">
                        <?php esc_html_e( 'Приоритет:', 'usm-notes' ); ?>
                        <strong><?php echo $priority_name; ?></strong>
                    </span>
                    <?php if ( $reminder_date ) : ?>
                        <span class="usm-note-date">
                            <?php esc_html_e( 'Дата напоминания:', 'usm-notes' ); ?>
                            <strong><?php echo esc_html( $reminder_date ); ?></strong>
                        </span>
                    <?php endif; ?>
                </div>
                <div class="usm-note-excerpt">
                    <?php the_excerpt(); ?>
                </div>
            </li>
            <?php
        }

        echo '</ul>';
        echo '</div>';

        wp_reset_postdata();

    } else {
        echo '<div class="usm-notes-empty">';
        esc_html_e( 'Заметки с указанными параметрами отсутствуют.', 'usm-notes' );
        echo '</div>';
    }

    return ob_get_clean();
}
add_shortcode( 'usm_notes', 'usm_notes_shortcode' );


/* =============================================================
   Активация / Деактивация плагина
   ============================================================= */

/**
 * При активации сбрасываем правила ЧПУ.
 */
function usm_notes_activate() {
    usm_notes_register_cpt();
    usm_notes_register_taxonomy();
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'usm_notes_activate' );

/**
 * При деактивации сбрасываем правила ЧПУ.
 */
function usm_notes_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'usm_notes_deactivate' );
