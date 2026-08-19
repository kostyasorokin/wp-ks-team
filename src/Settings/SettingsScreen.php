<?php
/**
 * Team → Settings.
 *
 * @author  Konstantin Sorokin
 * @link    https://konstantinsorokin.com
 * @package ks-team
 */

declare( strict_types=1 );

namespace KonstantinSorokin\Team\Settings;

use KonstantinSorokin\Team\Attribute\Hook;

defined( 'ABSPATH' ) || exit;

final class SettingsScreen {

    public const PAGE  = 'ks-team';
    public const GROUP = 'ksTeamSettings';

    /** Not a Field: one option holding a list, registered and drawn by hand as a fieldset. */
    private const string FIELDS_OPTION  = 'ksTeamFields';
    private const string SECTION_FIELDS = 'ksTeamFieldGroups';

    public function __construct(
        private readonly Settings $settings,
    ) {
    }

    /**
     * Built per call, not cached: the labels go through __() and this object is
     * constructed before init has loaded the catalogues.
     *
     * @return Field[]
     */
    private function fields(): array {
        return [
            Field::toggle(
                'ksTeamMemberPages',
                __( 'Personal pages', 'ks-team' ),
                __( 'On, every member has a page of their own at the address below. Off, those pages stop existing: the addresses no longer resolve, the archive is gone, and the REST route stops answering — which also puts editing back on the classic screen. Everything else stays: the admin screens, the boxes, and the department and specialization archives, which keep listing members either way. This decides only whether the pages exist. Whether a name is printed as a link to one is a second, per-member decision, taken by a box on the editing screen that starts unticked — so with this on and no box ticked, every member has a public, indexable page that nothing on the site links to.', 'ks-team' ),
                Field::SECTION_ADDRESSES,
                changesUrls: true
            ),
            Field::slug(
                'ksTeamMemberSlug',
                __( 'Member slug', 'ks-team' ),
                __( 'The address of one member: /team-members/jane-doe/. Lower case letters, numbers, hyphens and underscores; a slash is allowed for a nested path.', 'ks-team' )
            ),
            Field::slug(
                'ksTeamArchiveSlug',
                __( 'Archive slug', 'ks-team' ),
                __( 'The page listing everyone: /team-members/. May be the same string as the member slug — WordPress then lists at /team-members/ and opens one member at /team-members/jane-doe/.', 'ks-team' )
            ),
            Field::slug(
                'ksTeamDepartmentSlug',
                __( 'Department slug', 'ks-team' ),
                __( 'The address of one department archive: /team-department/litigation/.', 'ks-team' )
            ),
            Field::slug(
                'ksTeamSpecializationSlug',
                __( 'Specialization slug', 'ks-team' ),
                __( 'The address of one specialization archive: /specialization/family-law/.', 'ks-team' )
            ),
            Field::text(
                'ksTeamSingularName',
                __( 'Singular name', 'ks-team' ),
                __( 'What one of them is called: Team member, Attorney, Doctor.', 'ks-team' ),
                Field::SECTION_NAMING
            ),
            Field::text(
                'ksTeamPluralName',
                __( 'Plural name', 'ks-team' ),
                __( 'What several are called. This is the admin menu label.', 'ks-team' ),
                Field::SECTION_NAMING
            ),
            Field::text(
                'ksTeamDepartmentSingularName',
                __( 'Department singular name', 'ks-team' ),
                __( 'What one grouping is called: Department, Practice, Office.', 'ks-team' ),
                Field::SECTION_NAMING
            ),
            Field::text(
                'ksTeamDepartmentPluralName',
                __( 'Department plural name', 'ks-team' ),
                __( 'What several groupings are called. This is the departments submenu label.', 'ks-team' ),
                Field::SECTION_NAMING
            ),
            Field::text(
                'ksTeamArchiveTitle',
                __( 'Archive title', 'ks-team' ),
                __( 'The heading over the list of everyone. Empty uses the plural name.', 'ks-team' ),
                Field::SECTION_ARCHIVE
            ),
            Field::text(
                'ksTeamArchiveSubtitle',
                __( 'Archive subtitle', 'ks-team' ),
                __( 'One line under that heading. Empty prints nothing.', 'ks-team' ),
                Field::SECTION_ARCHIVE
            ),
            Field::number(
                'ksTeamPerPage',
                __( 'Per page', 'ks-team' ),
                __( 'How many members a listing shows before it paginates.', 'ks-team' ),
                Field::SECTION_ARCHIVE
            ),
            Field::toggle(
                'ksTeamFrontOrder',
                __( 'Order by drag position', 'ks-team' ),
                __( 'On, listings follow the order members are dragged into in the admin. Off, newest first.', 'ks-team' ),
                Field::SECTION_ARCHIVE
            ),
            Field::text(
                'ksTeamMenuIcon',
                __( 'Menu icon', 'ks-team' ),
                __( 'A dashicons class, such as dashicons-groups. The admin menu picks it up on the next page load.', 'ks-team' ),
                Field::SECTION_ADMIN
            ),
        ];
    }

    #[Hook( 'admin_menu' )]
    public function addPage(): void {
        add_submenu_page(
            'edit.php?post_type=' . KS_TEAM_POST_TYPE,
            esc_html__( 'Team settings', 'ks-team' ),
            esc_html__( 'Settings', 'ks-team' ),
            'manage_options',
            self::PAGE,
            $this->render( ... )
        );
    }

    #[Hook( 'admin_init' )]
    public function registerSettings(): void {
        add_settings_section( Field::SECTION_ADDRESSES, esc_html__( 'Addresses', 'ks-team' ), $this->addressNotice( ... ), self::PAGE );
        add_settings_section( Field::SECTION_NAMING, esc_html__( 'Naming', 'ks-team' ), $this->namingNotice( ... ), self::PAGE );
        add_settings_section( self::SECTION_FIELDS, esc_html__( 'Fields', 'ks-team' ), $this->fieldsNotice( ... ), self::PAGE );
        add_settings_section( Field::SECTION_ARCHIVE, esc_html__( 'Archive', 'ks-team' ), '__return_false', self::PAGE );
        add_settings_section( Field::SECTION_ADMIN, esc_html__( 'Admin', 'ks-team' ), '__return_false', self::PAGE );

        // Its own instance: Rewrite is stateless — what it records is an option row.
        $rewrite = new Rewrite();

        foreach ( $this->fields() as $field ) {
            register_setting(
                self::GROUP,
                $field->option,
                [
                    'type'              => 'string',
                    'default'           => Settings::DEFAULTS[ $field->option ],
                    'sanitize_callback' => $this->sanitiserFor( $field ),
                ]
            );

            add_settings_field(
                $field->option,
                esc_html( $field->label ),
                $this->renderField( ... ),
                self::PAGE,
                $field->section,
                [
                    'field'     => $field,
                    'label_for' => $field->option,
                ]
            );

            // Both hooks: a setting saved for the first time is an add, not an update.
            if ( $field->changesUrls ) {
                add_action( 'update_option_' . $field->option, $rewrite->request( ... ) );
                add_action( 'add_option_' . $field->option, $rewrite->request( ... ) );
            }
        }

        $this->registerFieldGroups();

        // No add_settings_field(): the plugin writes this one, not the user. Registered
        // anyway so the name belongs to this group and options.php will store it.
        register_setting(
            self::GROUP,
            'ksTeamPreviousMemberSlugs',
            [
                'type'              => 'string',
                'default'           => Settings::DEFAULTS['ksTeamPreviousMemberSlugs'],
                'sanitize_callback' => $this->keepPreviousSlugs( ... ),
            ]
        );
    }

    private function registerFieldGroups(): void {
        register_setting(
            self::GROUP,
            self::FIELDS_OPTION,
            [
                'type'              => 'string',
                'default'           => Settings::DEFAULTS[ self::FIELDS_OPTION ],
                'sanitize_callback' => $this->sanitizeFieldGroups( ... ),
            ]
        );

        // No label_for: the row's label heads a fieldset, not any one checkbox.
        add_settings_field(
            self::FIELDS_OPTION,
            esc_html__( 'Fields shown', 'ks-team' ),
            $this->renderFieldGroups( ... ),
            self::PAGE,
            self::SECTION_FIELDS
        );
    }

    /**
     * The ticked groups, as the option's comma-separated list.
     *
     * Three shapes arrive. An array is the fieldset, the only one a user posts. A string is
     * this method's own answer coming back: update_option() sanitises, and hands a first-time
     * value on to add_option(), which sanitises it again — so the list has to survive being
     * read as input. Anything else means the form did not carry the option and the stored
     * choice is kept; nothing ticked is an array, not a missing value.
     */
    private function sanitizeFieldGroups( mixed $value ): string {
        if ( is_string( $value ) ) {
            $value = explode( ',', $value );
        }

        if ( ! is_array( $value ) ) {
            return $this->settings->get( self::FIELDS_OPTION );
        }

        $ticked = [];

        foreach ( $value as $posted ) {
            $group = FieldGroup::tryFrom( is_scalar( $posted ) ? trim( (string) $posted ) : '' );

            // Known cases only, each once; the enum's order is applied below, not the form's.
            if ( $group instanceof FieldGroup ) {
                $ticked[ $group->value ] = true;
            }
        }

        $enabled = array_filter(
            FieldGroup::cases(),
            static fn( FieldGroup $group ): bool => isset( $ticked[ $group->value ] )
        );

        return implode( ',', array_map( static fn( FieldGroup $group ): string => $group->value, $enabled ) );
    }

    private function renderFieldGroups(): void {
        $enabled = $this->settings->enabledFields();
        ?>
        <fieldset>
            <legend class="screen-reader-text"><span><?php esc_html_e( 'Fields shown', 'ks-team' ); ?></span></legend>

            <?php // A blank entry, so a screen with nothing ticked still posts the group. ?>
            <input type="hidden" name="<?php echo esc_attr( self::FIELDS_OPTION ); ?>[]" value="">

            <?php foreach ( FieldGroup::cases() as $group ) : ?>
                <label for="<?php echo esc_attr( self::FIELDS_OPTION . '-' . $group->value ); ?>">
                    <input type="checkbox"
                            id="<?php echo esc_attr( self::FIELDS_OPTION . '-' . $group->value ); ?>"
                            name="<?php echo esc_attr( self::FIELDS_OPTION ); ?>[]"
                            value="<?php echo esc_attr( $group->value ); ?>"
                        <?php checked( in_array( $group, $enabled, true ) ); ?>>
                    <?php echo esc_html( $group->label() ); ?>
                </label><br>
            <?php endforeach; ?>
        </fieldset>
        <?php
    }

    /**
     * options.php passes null for a registered option the form did not carry — always
     * this one, which has no field. Otherwise saving the screen erases the history.
     */
    private function keepPreviousSlugs( mixed $value ): string {
        return is_string( $value ) ? sanitize_text_field( $value ) : $this->settings->previousMemberSlugs;
    }

    /**
     * A closure because core hands sanitize_callback the value and nothing else, and a
     * rejected slug has to fall back to its own previous value.
     */
    private function sanitiserFor( Field $field ): callable {
        return match ( $field->kind ) {
            FieldKind::Text   => 'sanitize_text_field',

            // An unticked checkbox posts nothing: the null is the only signal it went off.
            FieldKind::Toggle => static fn( mixed $value ): string => $value ? '1' : '0',

            // Floor enforced here, not just in the browser's min attribute.
            FieldKind::Number => static fn( mixed $value ): string => (string) max( 1, absint( is_scalar( $value ) ? $value : 0 ) ),

            FieldKind::Slug   => $this->slugSanitiser( $field ),
        };
    }

    private function slugSanitiser( Field $field ): callable {
        return function ( mixed $value ) use ( $field ): string {
            $slug = Slug::tryFrom( is_string( $value ) ? $value : '' );

            if ( ! $slug instanceof Slug ) {
                add_settings_error(
                    $field->option,
                    $field->option,
                    esc_html__( 'A slug has to be lower case letters, numbers, hyphens, underscores or a slash, and at most 200 characters. The previous value was kept.', 'ks-team' )
                );

                return $this->settings->get( $field->option );
            }

            // A value that is not moving asks for nothing, and checking it would refuse the
            // untouched field when a sibling is on its way off that very address.
            if ( $slug->value === $this->settings->get( $field->option ) ) {
                return $slug->value;
            }

            $taken = $this->takenBy( $field->option, $slug->value );

            if ( null !== $taken ) {
                add_settings_error(
                    $field->option,
                    $field->option,
                    sprintf(
                        /* translators: %s: the label of the setting already using that address, e.g. "Department slug". */
                        esc_html__( 'That address is already in use by "%s". Member pages and a term archive cannot share one: whichever is registered first claims it, and everything behind the other 404s. The previous value was kept.', 'ks-team' ),
                        esc_html( $this->label( $taken ) )
                    )
                );

                return $this->settings->get( $field->option );
            }

            return $slug->value;
        };
    }

    /**
     * Which setting already holds an address, or null when it is free.
     *
     * The member permastruct is registered before either taxonomy's, so a term archive
     * under the member slug resolves as a member who does not exist and 404s — and moving
     * the member slug onto a term archive breaks it the same way round. Whichever of the
     * three is saved is therefore checked against the other two; the archive slug is not
     * one of them, since overlapping the member slug is what ships.
     *
     * Against this submission, not against the option rows: options.php sanitises one
     * option at a time, so comparing with what is stored refuses a straight swap of two
     * slugs — each blocked by the value the other is giving up in the same save — and no
     * order of saving ever gets through. Two fields sent the *same* address still refuse
     * each other, which leaves both as they were rather than half the exchange done.
     */
    private function takenBy( string $option, string $value ): ?string {
        $slugs = [
            'ksTeamMemberSlug'         => $this->submitted( 'ksTeamMemberSlug', $this->settings->memberSlug->value ),
            'ksTeamDepartmentSlug'     => $this->submitted( 'ksTeamDepartmentSlug', $this->settings->departmentSlug->value ),
            'ksTeamSpecializationSlug' => $this->submitted( 'ksTeamSpecializationSlug', $this->settings->specializationSlug->value ),
        ];

        if ( ! isset( $slugs[ $option ] ) ) {
            return null;
        }

        unset( $slugs[ $option ] );

        $taken = array_search( $value, $slugs, true );

        return is_string( $taken ) ? $taken : null;
    }

    /**
     * Where one sibling slug ends up after this save: the posted value when it is a slug,
     * and the stored one otherwise — a field the sanitiser is about to reject keeps what
     * it has, so it still holds its address.
     *
     * Read raw, the way options.php hands a value to a sanitize_callback (unslashed and
     * trimmed, nothing else), so this reaches the same verdict as that field's own pass.
     */
    private function submitted( string $option, string $stored ): string {
        // phpcs:ignore WordPress.Security -- options.php verified the group's nonce before any sanitiser ran; Slug::tryFrom() rejects everything but [a-z0-9/_-].
        $posted = isset( $_POST[ $option ] ) ? wp_unslash( $_POST[ $option ] ) : null;
        $slug   = Slug::tryFrom( is_string( $posted ) ? trim( $posted ) : '' );

        return $slug instanceof Slug ? $slug->value : $stored;
    }

    /** How the screen labels one setting, for a message about another one. */
    private function label( string $option ): string {
        foreach ( $this->fields() as $field ) {
            if ( $field->option === $option ) {
                return $field->label;
            }
        }

        return $option;
    }

    private function addressNotice(): void {
        printf(
            '<p class="description">%s</p>',
            esc_html__( 'Changing any of these changes public URLs. Addresses already indexed or linked from elsewhere will 404 until you redirect them.', 'ks-team' )
        );
    }

    private function fieldsNotice(): void {
        printf(
            '<p class="description">%s</p>',
            esc_html__( 'Which groups of fields a member is edited with. Unticking one hides its inputs and nothing else: whatever is already stored stays stored, keeps appearing on the site, and comes back on the screen the moment the group is ticked again.', 'ks-team' )
        );
    }

    private function namingNotice(): void {
        printf(
            '<p class="description">%s</p>',
            esc_html__( 'Left empty, these use the wording the plugin ships in the language the site runs in. Filled in, they rename the content type and its departments: the admin menus, the labels and buttons WordPress draws around them, and the heading over the archive. The boxes this plugin adds to the editing screen, and the wording inside the templates it ships, keep the language of the site.', 'ks-team' )
        );
    }

    /**
     * @param array{field: Field} $args Field arguments from add_settings_field().
     */
    private function renderField( array $args ): void {
        $field = $args['field'];
        $value = $this->settings->get( $field->option );

        match ( $field->kind ) {
            FieldKind::Toggle => $this->renderToggle( $field->option, $value ),

            FieldKind::Number => printf(
                '<input type="number" id="%1$s" name="%1$s" value="%2$s" class="small-text" min="1" step="1">',
                esc_attr( $field->option ),
                esc_attr( $value )
            ),

            default => printf(
                '<input type="text" id="%1$s" name="%1$s" value="%2$s" class="regular-text" autocomplete="off">',
                esc_attr( $field->option ),
                esc_attr( $value )
            ),
        };

        if ( '' !== $field->description ) {
            printf( '<p class="description">%s</p>', esc_html( $field->description ) );
        }
    }

    /** "On" is read as Settings::flag() reads it, so the box draws what the front end acts on. */
    private function renderToggle( string $option, string $value ): void {
        $on = '' !== trim( $value ) && '0' !== trim( $value );

        ?>
        <input type="checkbox" id="<?php echo esc_attr( $option ); ?>" name="<?php echo esc_attr( $option ); ?>" value="1"<?php checked( $on ); ?>>
        <?php
    }

    private function render(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>

            <?php
            // Core prints these only under options-general.php; this screen hangs off the post type.
            settings_errors();
            ?>

            <form action="options.php" method="post">
                <?php
                settings_fields( self::GROUP );
                do_settings_sections( self::PAGE );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}
