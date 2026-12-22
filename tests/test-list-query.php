<?php
/**
 * The query behind list-images-missing-alt must list exactly the images the
 * plugin has nothing to inject for.
 *
 * tests/test-abilities.php compares the PHP predicate with the injection. This
 * one runs the ability's real SQL, on SQLite in memory, over the same kind of
 * values and compares its rows with the predicate. SQLite knows the statement
 * except for ASCII(), RIGHT() and REGEXP, which are added below with the rules
 * MySQL has for them.
 *
 * Red against 1.2.4: values made of tabs or line breaks were not listed.
 *
 * @package   JPKCom_Gutenberg_Img_Alt
 */

declare(strict_types=1);

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

if ( ! class_exists( 'PDO' ) || ! in_array( 'sqlite', PDO::getAvailableDrivers(), true ) ) {
	fwrite( STDERR, "This test needs the PHP extension pdo_sqlite.\n" );
	exit( 1 );
}

function __( string $text, string $domain = 'default' ): string {
	return $text;
}

function apply_filters( string $hook, mixed $value, mixed ...$args ): mixed {
	return $value;
}

function add_action( mixed ...$args ): bool {
	return true;
}

// As in core, for the characters the plugin passes to it. SQLite has no
// backslash escapes, the fake $wpdb below translates them back.
function esc_sql( string $data ): string {
	return strtr( $data, [ "\0" => '\0', "\n" => '\n', "\r" => '\r', "'" => "\\'", '\\' => '\\\\' ] );
}

// The strict branch of core's is_serialized(), for the types used below.
function maybe_unserialize( mixed $data ): mixed {
	$trimmed = is_string( $data ) ? trim( $data ) : '';

	if ( $trimmed === 'N;' || preg_match( '/^(?:[aO]:[0-9]+:.*[;}]|[bid]:[0-9.E+-]+;|s:[0-9]+:.*";)$/s', $trimmed ) ) {
		return @unserialize( $trimmed );
	}

	return $data;
}

function wp_get_attachment_url( int $attachment_id ): string {
	return 'https://example.test/' . $attachment_id . '.png';
}

function get_post_meta( int $post_id, string $key = '', bool $single = false ): string {
	return '2026/12/' . $post_id . '.png';
}

function determine_locale(): string {
	return 'en_US';
}

/**
 * The part of wpdb the ability uses, on SQLite.
 */
final class Fake_Wpdb {

	public string $posts    = 'posts';
	public string $postmeta = 'postmeta';
	public PDO $pdo;

	public function __construct() {
		$this->pdo = new PDO( 'sqlite::memory:' );
		$this->pdo->setAttribute( PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION );
		$this->pdo->sqliteCreateFunction( 'ASCII', static fn( ?string $s ): int => ord( (string) $s ), 1 );
		$this->pdo->sqliteCreateFunction( 'RIGHT', static fn( ?string $s, int $n ): string => substr( (string) $s, -$n ), 2 );
		$this->pdo->sqliteCreateFunction( 'REGEXP', static fn( string $pattern, ?string $s ): int => preg_match( '/' . $pattern . '/i', (string) $s ), 2 );
		$this->pdo->exec( 'CREATE TABLE posts ( ID INTEGER PRIMARY KEY, post_title TEXT, post_type TEXT, post_mime_type TEXT, post_status TEXT )' );
		$this->pdo->exec( 'CREATE TABLE postmeta ( meta_id INTEGER PRIMARY KEY, post_id INTEGER, meta_key TEXT, meta_value TEXT )' );
	}

	private function run( string $sql ): PDOStatement {
		// RIGHT is a keyword in SQLite and needs quotes as a function name.
		return $this->pdo->query( strtr( $sql, [ "'\\0'" => 'char(0)', "'\\n'" => 'char(10)', "'\\r'" => 'char(13)', 'RIGHT(' => '"RIGHT"(', '%%' => '%' ] ) );
	}

	public function prepare( string $sql, mixed ...$args ): string {
		return vsprintf( $sql, $args );
	}

	public function get_var( string $sql ): mixed {
		return $this->run( $sql )->fetchColumn();
	}

	/** @return object[] */
	public function get_results( string $sql ): array {
		return $this->run( $sql )->fetchAll( PDO::FETCH_OBJ );
	}

}

require_once dirname( __DIR__ ) . '/includes/abilities.php';

$cases = [
	'no row'                         => null,
	'empty'                          => '',
	'the character 0'                => '0',
	'spaces'                         => '   ',
	'a tab'                          => "\t",
	'a Windows line break'           => "\r\n",
	'a vertical tab'                 => "\x0B",
	'spaces, tab and line break'     => " \t \n ",
	'a serialised array'             => serialize( [ 'Ein Hund' ] ),
	'a serialised array after a tab' => "\t" . serialize( [ 'Ein Hund' ] ),
	'a serialised integer'           => 'i:42;',
	'a serialised null, line break'  => "N;\n",
	'ordinary text'                  => 'Ein Hund im Schnee',
	'text with a tab in it'          => "Ein\tHund",
	'text between line breaks'       => "\nHund\n",
	'a non-breaking space'           => "\u{00A0}",
	'a form feed'                    => "\f",
	'text starting with 0'           => '0 Grad',
	'text that looks serialised'     => 'a:1: Hund',
	'an upper-case type token'       => 'I:42;',
];

$wpdb = new Fake_Wpdb();
$ids  = [];

$add_post = $wpdb->pdo->prepare( "INSERT INTO posts ( post_title, post_type, post_mime_type, post_status ) VALUES ( ?, 'attachment', 'image/png', 'inherit' )" );
$add_meta = $wpdb->pdo->prepare( "INSERT INTO postmeta ( post_id, meta_key, meta_value ) VALUES ( ?, '_wp_attachment_image_alt', ? )" );

foreach ( $cases as $label => $value ) {
	$add_post->execute( [ $label ] );
	$ids[ $label ] = (int) $wpdb->pdo->lastInsertId();

	if ( $value !== null ) {
		$add_meta->execute( [ $ids[ $label ], $value ] );
	}
}

$result = jpkcom_gutenberg_img_alt_ability_list_inner( [ 'per_page' => 100 ] );
$listed = array_column( $result['images'], 'reason', 'title' );

$pass = 0;
$fail = 0;

function chk( string $label, bool $ok, string $why = '' ): void {
	global $pass, $fail;

	if ( $ok ) {
		$pass++;
		echo "  PASS  {$label}\n";
		return;
	}

	$fail++;
	echo "  FAIL  {$label}\n";

	if ( $why !== '' ) {
		echo "        why:  {$why}\n";
	}
}

foreach ( $cases as $label => $value ) {
	$injects = jpkcom_gutenberg_img_alt_would_inject( $value );

	chk(
		$label . ( $injects ? ': not listed' : ': listed' ),
		isset( $listed[ $label ] ) === ! $injects,
		$injects ? 'The plugin injects this text.' : 'Nothing is injected for this image, and the ability calls it fine.'
	);
}

chk( 'total counts the same images', $result['total'] === count( $listed ), $result['total'] . ' against ' . count( $listed ) );
chk( 'tabs and line breaks are reported as whitespace_only', ( $listed['a tab'] ?? '' ) === 'whitespace_only' && ( $listed['a Windows line break'] ?? '' ) === 'whitespace_only' );

printf( "\n  %d passed, %d failed\n", $pass, $fail );

exit( $fail > 0 ? 1 : 0 );
