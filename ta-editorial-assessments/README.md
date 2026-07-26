# TA Editorial Assessments

A WordPress plugin for managing editorial assessment briefs with custom post type, taxonomy, admin meta boxes, shortcode, REST API, and WP-CLI integration.

## Features

- **Custom Post Type**: `assessment_brief` with role, duration, rubric, and status fields
- **Custom Taxonomy**: `assessment_role` for categorizing briefs by role
- **Admin Meta Boxes**: Duration, reviewer notes, and scoring rubric management
- **Shortcode**: `[ta_assessment_briefs]` for displaying briefs with role filtering
- **REST API**: JSON endpoints for retrieving published briefs
- **WP-CLI Command**: CSV import with dry-run mode
- **JavaScript Enhancements**: Character counter and repeatable rubric rows

## Requirements

- WordPress 5.0+
- PHP 7.2+

## Installation

### Manual Installation

1. Download the plugin ZIP file
2. Navigate to `Plugins > Add New` in WordPress admin
3. Click "Upload Plugin" and select the ZIP file
4. Activate the plugin

### Manual Installation via FTP

1. Upload the `ta-editorial-assessments` folder to `/wp-content/plugins/`
2. Navigate to `Plugins` in WordPress admin
3. Activate the "TA Editorial Assessments" plugin

## Usage

### Creating Assessment Briefs

1. Navigate to `Assessment Briefs > Add New` in WordPress admin
2. Fill in the title and content
3. Select an assessment role from the taxonomy
4. Configure assessment details in the meta boxes:
   - **Duration**: Estimated time to complete
   - **Status**: Current status (draft, pending, active, completed, archived)
   - **Reviewer Notes**: Internal notes (max 1000 characters)
   - **Scoring Rubric**: Add criteria, descriptions, and points
5. Publish the brief

### Shortcode Usage

Display assessment briefs on any page or post:

```php
// Basic usage
[ta_assessment_briefs]

// Filter by role
[ta_assessment_briefs role="developer"]

// Filter by status
[ta_assessment_briefs status="active"]

// Grid layout with 3 columns
[ta_assessment_briefs columns="3"]

// Limit results and order
[ta_assessment_briefs limit="5" orderby="title" order="ASC"]

// Custom template from theme
[ta_assessment_briefs template="custom-template"]
```

**Shortcode Attributes:**
- `role` - Filter by assessment role slug
- `limit` - Number of briefs to show (default: 10)
- `orderby` - Order by date/title/modified/menu_order (default: date)
- `order` - Order direction ASC/DESC (default: DESC)
- `status` - Filter by status meta field
- `template` - Custom template file from theme
- `columns` - Grid columns 1-4 (default: 1)

### REST API Endpoints

#### List All Briefs

```bash
GET /wp-json/ta-assessments/v1/briefs
```

Query parameters:
- `role` - Filter by role slug
- `status` - Filter by status
- `per_page` - Items per page (default: 10, max: 100)
- `page` - Page number (default: 1)
- `orderby` - Order by date/title/modified/menu_order
- `order` - ASC/DESC

Example:
```bash
curl https://example.com/wp-json/ta-assessments/v1/briefs?role=developer&status=active
```

#### Get Single Brief

```bash
GET /wp-json/ta-assessments/v1/briefs/{id}
```

Example:
```bash
curl https://example.com/wp-json/ta-assessments/v1/briefs/123
```

### WP-CLI Commands

#### Import from CSV

```bash
wp ta-assessments import assessments.csv --dry-run
wp ta-assessments import assessments.csv --author=1 --status=publish
wp ta-assessments import assessments.csv --skip-existing
```

**CSV Format:**

Required columns:
- `title` - Brief title
- `content` - Brief content

Optional columns:
- `excerpt` - Brief excerpt
- `role` - Assessment role (will create term if doesn't exist)
- `duration` - Duration value (number)
- `duration_unit` - Duration unit (minutes/hours/days)
- `status` - Status (draft/pending/active/completed/archived)
- `reviewer_notes` - Internal notes
- `rubric` - JSON array of rubric rows

**Example CSV:**
```csv
title,content,excerpt,role,duration,duration_unit,status,reviewer_notes,rubric
"PHP Assessment","Test PHP skills...","Basic PHP test","developer",2,hours,active,"Review carefully","[{\"criteria\":\"Syntax\",\"description\":\"PHP syntax\",\"points\":10}]"
```

## Hooks and Filters

### Actions

#### `ta_assessments_after_save_meta`
Fires after meta boxes are saved.

```php
add_action( 'ta_assessments_after_save_meta', function( $post_id, $post ) {
    // Custom processing after save
}, 10, 2 );
```

### Filters

#### `ta_assessments_cpt_args`
Filter custom post type registration arguments.

```php
add_filter( 'ta_assessments_cpt_args', function( $args ) {
    $args['menu_icon'] = 'dashicons-list-view';
    return $args;
} );
```

#### `ta_assessments_taxonomy_args`
Filter taxonomy registration arguments.

```php
add_filter( 'ta_assessments_taxonomy_args', function( $args ) {
    $args['public'] = false;
    return $args;
} );
```

#### `ta_assessments_status_options`
Filter available status options.

```php
add_filter( 'ta_assessments_status_options', function( $statuses ) {
    $statuses['custom_status'] = 'Custom Status';
    return $statuses;
} );
```

#### `ta_assessments_shortcode_query_args`
Filter WP_Query arguments for shortcode.

```php
add_filter( 'ta_assessments_shortcode_query_args', function( $query_args, $atts ) {
    // Custom query logic
    return $query_args;
}, 10, 2 );
```

#### `ta_assessments_shortcode_output`
Filter final shortcode HTML output.

```php
add_filter( 'ta_assessments_shortcode_output', function( $output, $query, $atts ) {
    // Modify output
    return $output;
}, 10, 3 );
```

#### `ta_assessments_rest_query_args`
Filter WP_Query arguments for REST API.

```php
add_filter( 'ta_assessments_rest_query_args', function( $query_args, $request ) {
    // Custom query logic for REST API
    return $query_args;
}, 10, 2 );
```

#### `ta_assessments_rest_response`
Filter REST API list response.

```php
add_filter( 'ta_assessments_rest_response', function( $response, $query, $request ) {
    // Modify response data
    return $response;
}, 10, 3 );
```

#### `ta_assessments_rest_single_response`
Filter REST API single item response.

```php
add_filter( 'ta_assessments_rest_single_response', function( $data, $post, $request ) {
    // Modify single item data
    return $data;
}, 10, 3 );
```

#### `ta_assessments_rest_prepare_brief`
Filter brief data preparation for REST API.

```php
add_filter( 'ta_assessments_rest_prepare_brief', function( $data, $post ) {
    // Add custom fields to response
    $data['custom_field'] = get_post_meta( $post->ID, 'custom_field', true );
    return $data;
}, 10, 2 );
```

## Theme Customization

### Template Override

Create a custom template in your theme:

```
wp-content/themes/your-theme/ta-assessments/custom-template.php
```

Then use it in the shortcode:
```php
[ta_assessment_briefs template="custom-template"]
```

### Styling Override

The plugin loads frontend styles that can be overridden in your theme's `style.css`:

```css
/* Override card styling */
.ta-assessments-card {
    border: 2px solid #your-color;
    border-radius: 8px;
}

/* Override status badges */
.ta-assessments-status-active {
    background: #your-color;
}
```

## Security Decisions

### Input Sanitization
- All user inputs are sanitized using WordPress functions:
  - `sanitize_text_field()` for text inputs
  - `sanitize_textarea_field()` for textareas
  - `absint()` for numeric values
  - `sanitize_key()` for slugs and keys
  - `wp_kses_post()` for HTML content

### Output Escaping
- All output is properly escaped:
  - `esc_html()` for plain text
  - `esc_attr()` for HTML attributes
  - `esc_url()` for URLs
  - `esc_url_raw()` for URLs in attributes
  - `wp_kses_post()` for allowed HTML

### Capability Checks
- All administrative actions require proper capabilities:
  - `current_user_can( 'edit_post', $post_id )` for editing
  - `current_user_can( 'manage_categories' )` for taxonomy management
  - REST API is public but only returns published posts

### Nonce Verification
- All form submissions use WordPress nonces:
  - `wp_verify_nonce()` for form validation
  - Custom nonce action and name for meta boxes

### SQL Injection Prevention
- All database queries use WordPress prepared statements:
  - `$wpdb->prepare()` for custom queries
  - WP_Query for standard queries (auto-prepared)

### Authentication
- REST API endpoints are public (read-only)
- Only published posts are returned
- No sensitive data exposed in API responses

## Rollback Procedures

### Plugin Deactivation

1. Navigate to `Plugins` in WordPress admin
2. Deactivate "TA Editorial Assessments"
3. Data remains in database (posts, meta, terms)

### Plugin Deletion

1. Deactivate the plugin
2. Click "Delete" link
3. Confirm deletion
4. **Warning**: This removes plugin files but NOT database data

### Data Cleanup

To completely remove plugin data:

```php
// Run in a custom plugin or via WP-CLI
// Remove all assessment briefs
$posts = get_posts( array(
    'post_type' => 'assessment_brief',
    'posts_per_page' => -1,
) );

foreach ( $posts as $post ) {
    wp_delete_post( $post->ID, true ); // true = force delete
}

// Remove taxonomy terms
$terms = get_terms( array(
    'taxonomy' => 'assessment_role',
    'hide_empty' => false,
) );

foreach ( $terms as $term ) {
    wp_delete_term( $term->term_id, 'assessment_role' );
}

// Remove plugin options
delete_option( 'ta_assessments_options' );
```

### Version Rollback

If you need to rollback to a previous version:

1. Download the desired version from release history
2. Deactivate current plugin
3. Delete current plugin files via FTP
4. Upload previous version files
5. Reactivate plugin

## Troubleshooting

### Permalinks Not Working

After activation, if you get 404 errors:

1. Navigate to `Settings > Permalinks`
2. Click "Save Changes" to flush rewrite rules

### Meta Boxes Not Saving

- Check user capabilities (must have `edit_post` capability)
- Verify nonce is present in form
- Check browser console for JavaScript errors

### Shortcode Not Displaying

- Verify shortcode syntax is correct
- Check that briefs are published
- Ensure role slug matches exactly
- Try without filters first: `[ta_assessment_briefs]`

### REST API Returning 404

- Verify REST API is enabled in WordPress
- Check that posts are published
- Test with default WordPress REST API first
- Check for conflicts with other plugins

## Performance Considerations

### Caching
- Consider using a caching plugin for front-end output
- REST API responses can be cached by reverse proxies
- Shortcode output is not cached by default

### Database Queries
- Shortcode uses `no_found_rows` for better performance
- REST API uses standard WP_Query with pagination
- Consider limiting `per_page` on high-traffic sites

### Optimization
- Disable admin JS on non-admin screens
- Frontend CSS is lightweight (~2KB)
- Consider lazy loading for large rubric datasets

## Architecture Decisions & Tradeoffs

### Plugin vs Theme
**Decision**: Built as a plugin rather than theme functionality.
**Rationale**: Assessment briefs are data structures that should persist regardless of theme changes. Plugin approach ensures data portability and separation of concerns.
**Tradeoff**: Slightly more complex initial setup vs theme functions.php, but provides better maintainability.

### Custom Post Type vs Custom Tables
**Decision**: Used WordPress CPT with post meta instead of custom database tables.
**Rationale**: Leverages WordPress built-in functionality (revisions, autosave, permissions) and simplifies development. Post meta is sufficient for the data volume.
**Tradeoff**: Post meta queries are less performant than custom tables at scale, but acceptable for typical editorial assessment volumes.

### REST API Public Access
**Decision**: Made REST API endpoints public (no authentication required).
**Rationale**: Assessment briefs are meant to be publicly discoverable content. Simplifies integration with front-end applications.
**Tradeoff**: Cannot restrict access to specific users. If access control is needed, would require authentication middleware.

### Shortcode vs Block Editor
**Decision**: Implemented shortcode rather than Gutenberg block.
**Rationale**: Shortcodes work across all WordPress versions and editors. Lower complexity and better compatibility.
**Tradeoff**: Less modern UI in block editor. Could add block wrapper in future for better UX.

### Meta Box Implementation
**Decision**: Used traditional meta boxes instead of block editor sidebars.
**Rationale**: More reliable across WordPress versions and easier to maintain. Better support for complex repeatable fields.
**Tradeoff**: Not optimized for block editor experience. Could migrate to block-based UI in future.

### JavaScript Framework Choice
**Decision**: Used vanilla jQuery instead of React/Vue.
**Rationale**: WordPress includes jQuery by default. No build process required. Simpler dependency management.
**Tradeoff**: Less modern developer experience. For complex UI, React would be better but adds complexity.

## Testing

### Manual Testing Checklist

**CPT Registration:**
- [ ] Custom post type appears in admin menu
- [ ] Can create/edit/delete assessment briefs
- [ ] Custom columns display correctly in list view
- [ ] Permalinks work without 404 errors
- [ ] Rewrite rules flush on activation/deactivation

**Taxonomy:**
- [ ] Can add/edit/delete assessment roles
- [ ] Roles appear in meta box when editing briefs
- [ ] Can filter briefs by role in admin
- [ ] Role archives work correctly

**Meta Boxes:**
- [ ] Duration field saves and retrieves correctly
- [ ] Status dropdown saves and retrieves correctly
- [ ] Reviewer notes character counter works
- [ ] Rubric rows can be added/removed
- [ ] Rubric data saves as array correctly
- [ ] Nonce verification prevents CSRF
- [ ] Capability checks prevent unauthorized access

**Shortcode:**
- [ ] Basic shortcode displays briefs
- [ ] Role filtering works
- [ ] Status filtering works
- [ ] Grid layout displays correctly
- [ ] Custom template loading works
- [ ] Empty state shows when no briefs

**REST API:**
- [ ] List endpoint returns published briefs
- [ ] Single endpoint returns specific brief
- [ ] Role filter parameter works
- [ ] Status filter parameter works
- [ ] Pagination works correctly
- [ ] Invalid IDs return 404 errors
- [ ] Unpublished posts return 403 errors

**WP-CLI:**
- [ ] Import command runs without errors
- [ ] Dry-run mode works correctly
- [ ] Skip-existing flag works
- [ ] Author assignment works
- [ ] Status assignment works
- [ ] CSV parsing handles various formats
- [ ] Error messages are informative

**Security:**
- [ ] All inputs are sanitized
- [ ] All outputs are escaped
- [ ] Nonce verification works
- [ ] Capability checks prevent unauthorized access
- [ ] SQL injection attempts are blocked

### Sample Data for Testing

Create sample assessment briefs using WP-CLI:

```bash
# Import sample data
wp ta-assessments import sample-assessments.csv --dry-run
wp ta-assessments import sample-assessments.csv
```

**Sample CSV Content (sample-assessments.csv):**
```csv
title,content,excerpt,role,duration,duration_unit,status,reviewer_notes
"PHP Developer Assessment","Evaluate PHP skills including OOP, Laravel knowledge, and database design.","Comprehensive PHP evaluation","developer",4,hours,active,"Focus on clean code practices"
"WordPress Plugin Assessment","Test ability to create custom plugins with proper WordPress APIs.","Plugin development test","developer",3,hours,active,"Check for security best practices"
"Frontend Developer Assessment","Evaluate HTML, CSS, JavaScript skills and modern frameworks.","Frontend skills evaluation","developer",3,hours,active,"Include responsive design questions"
"Content Editor Assessment","Test editorial skills, WordPress content management, and SEO basics.","Content management test","editor",2,hours,pending,"Review attention to detail"
"Project Manager Assessment","Evaluate project planning, team coordination, and Agile methodologies.","Project management test","manager",2,hours,active,"Assess communication skills"
```

### Automated Testing (Future Enhancement)

Currently no automated tests are included. Recommended additions:

**Unit Tests (PHPUnit):**
- Test CPT registration arguments
- Test taxonomy registration arguments
- Test meta field sanitization
- Test status validation
- Test rubric data parsing

**Integration Tests:**
- Test REST API endpoints
- Test shortcode rendering
- Test WP-CLI import function
- Test meta box save process

**End-to-End Tests:**
- Test complete user workflow
- Test admin interface interactions
- Test front-end display

## What I Would Improve

### Short-Term Improvements

1. **Add Unit Tests**: Implement PHPUnit tests for core functions to ensure reliability and catch regressions.

2. **Block Editor Support**: Add a Gutenberg block for the shortcode to provide better UX in the block editor.

3. **Search Integration**: Add custom search parameters to make assessment briefs searchable via WordPress search.

4. **Email Notifications**: Add email notifications when brief status changes (e.g., from pending to active).

5. **Bulk Actions**: Add bulk edit capabilities in admin for updating status or role across multiple briefs.

## Support

For issues, questions, or contributions:
- GitHub Issues: [Plugin Repository URL]
- Documentation: [Documentation URL]

## License

GPL-2.0+

## Credits

Developed by TechAbout
