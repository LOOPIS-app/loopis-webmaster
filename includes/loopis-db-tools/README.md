# Reusable database tools

[`functions.php`](functions.php) provides functions for adding,
editing and listing rows in an existing database table. It does not create
tables, register admin pages or register save handlers. For an example, see
the [QR-code configuration](../qr-codes/functions.php) and
[page](../qr-codes/page.php).

## Configuration

The editor functions take the full database table name, a one-column key array
such as `array( 'id' => '%d' )`, and a column-to-format array such as
`array( 'name' => '%s', 'blog_id' => '%d' )`. They also take the admin page
slug; the form and save functions take the same save action name. Use the
same configuration for rendering and saving.

The editor expects a positive integer key: edit links and submitted keys are
converted with `absint()`. Table and key identifiers used in queries must
contain only letters, numbers and underscores.

## Functions

- `loopis_db_add_row( $table_name, $key, $data_columns, $page_name, $save_action )`
  outputs the add form or, when `edit` is set in the URL, the edit form. It
  includes the save action and nonce.
- `loopis_db_output_table( $table_name, $key, $data_columns, $page_name )`
  outputs the records ordered by key ascending, with edit links.
- `loopis_db_save_row( $table_name, $key, $data_columns, $page_name, $save_action )`
  verifies the form nonce, inserts or updates the row, and redirects to the
  page with `updated=1`. Failed writes stop with an error.
- `loopis_db_identifier( $name )` validates and quotes an SQL identifier.
- `loopis_db_table_label( $table_name )` removes the network database prefix
  from a table name for display when present.

Register a page and an `admin_post_<save_action>` handler separately. The
caller must restrict access to both the page and the save handler; the nonce
does not replace a permission check. Submitted `%d` values use `absint()`,
`%f` values are converted to floats, and other values are sanitized as text.
