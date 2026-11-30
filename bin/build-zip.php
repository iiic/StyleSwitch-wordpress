<?php
/**
 * Builds the ZIP of the plugin for wordpress.org, also the content of trunk/ in SVN.
 *
 * Usage: php bin/build-zip.php
 * Result: dist/style-switch-{version}.zip with the folder style-switch/.
 *
 * - Leaves out the files and folders listed in .distignore ( development files, assets/img which goes to /assets/ in SVN ).
 * - Removes the @todo notes from the doc comments of the PHP files, they are notes for the author.
 * - Checks the result: no hidden files, no @todo left, PHP files without syntax errors.
 *
 * Needs only PHP with zlib, not the zip extension.
 *
 * @package StyleSwitch
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

const SLUG = 'style-switch';

$root = dirname( __DIR__ );

$header = (string) file_get_contents( $root . '/' . SLUG . '.php', false, null, 0, 8192 );
if ( ! preg_match( '/^[ \t\/*#@]*Version:\s*(\S+)/mi', $header, $match ) ) {
	fail( 'The Version header was not found in ' . SLUG . '.php.' );
}
$version = $match[1];

$ignored = read_distignore( $root . '/.distignore' );
$files   = list_files( $root, $ignored );
if ( ! $files ) {
	fail( 'No files to pack.' );
}

$contents = array();
$problems = array();
foreach ( $files as $path ) {
	$content = (string) file_get_contents( $root . '/' . $path );
	if ( '.php' === substr( $path, -4 ) ) {
		$content = strip_todo( $content );
		if ( preg_match( '/@todo\b/', $content ) ) {
			$problems[] = "$path: a @todo outside of a doc comment tag line was left";
		}
		$lint = lint_php( $content );
		if ( '' !== $lint ) {
			$problems[] = "$path: $lint";
		}
	}
	if ( preg_match( '~(^|/)\.~', $path ) ) {
		$problems[] = "$path: hidden files are not allowed on wordpress.org";
	}
	$contents[ SLUG . '/' . $path ] = array( $content, (int) filemtime( $root . '/' . $path ) );
}
if ( $problems ) {
	fail( "The ZIP was not built:\n  " . implode( "\n  ", $problems ) );
}

if ( ! is_dir( $root . '/dist' ) && ! mkdir( $root . '/dist' ) ) {
	fail( 'The folder dist cannot be created.' );
}
$zip_file = $root . '/dist/' . SLUG . '-' . $version . '.zip';
write_zip( $zip_file, $contents );

printf( "%s\n%d files, %s KB\n", $zip_file, count( $contents ), number_format( filesize( $zip_file ) / 1024, 1 ) );
foreach ( array_keys( $contents ) as $name ) {
	echo '  ', $name, "\n";
}

/**
 * Prints the error and ends with a non-zero exit code.
 *
 * @param string $message The error.
 */
function fail( string $message ): void {
	fwrite( STDERR, $message . "\n" );
	exit( 1 );
}

/**
 * Paths from .distignore, without the leading and the trailing slash.
 *
 * @param string $file Path of .distignore.
 * @return string[]
 */
function read_distignore( string $file ): array {
	if ( ! is_file( $file ) ) {
		fail( '.distignore was not found.' );
	}
	$paths = array();
	foreach ( (array) file( $file, FILE_IGNORE_NEW_LINES ) as $line ) {
		$line = trim( (string) $line );
		if ( '' !== $line && '#' !== $line[0] ) {
			$paths[] = trim( $line, '/' );
		}
	}
	return $paths;
}

/**
 * Files of the plugin not left out by .distignore, as paths from the root with "/", sorted.
 *
 * @param string   $root    Root folder of the plugin.
 * @param string[] $ignored Paths from .distignore.
 * @return string[]
 */
function list_files( string $root, array $ignored ): array {
	$files    = array();
	$iterator = new RecursiveIteratorIterator(
		new RecursiveCallbackFilterIterator(
			new RecursiveDirectoryIterator( $root, FilesystemIterator::SKIP_DOTS | FilesystemIterator::UNIX_PATHS ),
			static function ( SplFileInfo $file ) use ( $root, $ignored ): bool {
				$path = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) ) ), '/' );
				foreach ( $ignored as $ignored_path ) {
					if ( $path === $ignored_path || 0 === strpos( $path, $ignored_path . '/' ) ) {
						return false;
					}
				}
				return true;
			}
		)
	);
	foreach ( $iterator as $file ) {
		if ( $file->isFile() ) {
			$files[] = ltrim( str_replace( '\\', '/', substr( $file->getPathname(), strlen( $root ) ) ), '/' );
		}
	}
	sort( $files, SORT_STRING );
	return $files;
}

/**
 * Removes the @todo tags with their indented continuation lines from the doc comments, and the empty comment lines
 * left before the end of the comment.
 *
 * @param string $code PHP code.
 */
function strip_todo( string $code ): string {
	$lines   = explode( "\n", $code );
	$kept    = array();
	$in_todo = false;
	foreach ( $lines as $line ) {
		if ( preg_match( '~^\s*\*\s*@todo\b~', $line ) ) {
			$in_todo = true;
			continue;
		}
		// A continuation line is indented more than a tag: " *         2. …".
		if ( $in_todo && preg_match( '~^\s*\*(?: {2,}|\t)\s*\S~', $line ) ) {
			continue;
		}
		$in_todo = false;
		$kept[]  = $line;
	}
	if ( count( $kept ) === count( $lines ) ) {
		return $code;
	}
	return (string) preg_replace( '~(?:\n[ \t]*\*[ \t\r]*)+(\n[ \t]*\*/)~', '$1', implode( "\n", $kept ) );
}

/**
 * Checks the syntax of PHP code with the PHP running this script.
 *
 * @param string $code PHP code.
 * @return string The error, empty when the code is fine.
 */
function lint_php( string $code ): string {
	$file = tempnam( sys_get_temp_dir(), 'style-switch-lint-' );
	file_put_contents( $file, $code );
	exec( escapeshellarg( PHP_BINARY ) . ' -n -l ' . escapeshellarg( $file ) . ' 2>&1', $output, $status );
	unlink( $file );
	return 0 === $status ? '' : trim( str_replace( $file, '', implode( ' ', $output ) ) );
}

/**
 * Writes a ZIP file ( deflate, UTF-8 names, Unix permissions 644 and 755 ) with the folders of the files.
 *
 * @param string                     $zip_file Path of the ZIP file.
 * @param array<string, array{0: string, 1: int}> $files    Content and modification time by the path in the ZIP.
 */
function write_zip( string $zip_file, array $files ): void {
	$entries = array();
	foreach ( $files as $name => $file ) {
		$folder = dirname( $name );
		while ( '.' !== $folder && ! isset( $entries[ $folder . '/' ] ) ) {
			$entries[ $folder . '/' ] = array( '', $file[1] );
			$folder                   = dirname( $folder );
		}
		$entries[ $name ] = $file;
	}
	ksort( $entries, SORT_STRING );

	$data      = '';
	$directory = '';
	foreach ( $entries as $name => list( $content, $mtime ) ) {
		$is_folder  = '/' === substr( $name, -1 );
		$compressed = $is_folder ? '' : (string) gzdeflate( $content, 9 );
		$method     = $is_folder ? 0 : 8;
		$crc        = $is_folder ? 0 : crc32( $content );
		$time       = getdate( max( $mtime, 315532800 ) ); // DOS dates start in 1980.
		$dos_time   = ( $time['hours'] << 11 ) | ( $time['minutes'] << 5 ) | intdiv( $time['seconds'], 2 );
		$dos_date   = ( ( $time['year'] - 1980 ) << 9 ) | ( $time['mon'] << 5 ) | $time['mday'];
		$attributes = $is_folder ? ( ( 040755 << 16 ) | 0x10 ) : ( 0100644 << 16 );
		// Version needed, flags ( UTF-8 names ), method, time, date, CRC-32, compressed and uncompressed size, name length.
		$common = pack( 'vvvvvVVVv', 20, 0x0800, $method, $dos_time, $dos_date, $crc, strlen( $compressed ), strlen( $content ), strlen( $name ) );
		$offset = strlen( $data );

		// Local header: + extra field length.
		$data .= "PK\x03\x04" . $common . pack( 'v', 0 ) . $name . $compressed;
		// Central directory: version made by ( Unix ) + the same + extra, comment, disk, internal and external attributes, offset.
		$directory .= "PK\x01\x02" . pack( 'v', ( 3 << 8 ) | 20 ) . $common . pack( 'vvvvVV', 0, 0, 0, 0, $attributes, $offset ) . $name;
	}
	$end = "PK\x05\x06" . pack( 'vvvvVVv', 0, 0, count( $entries ), count( $entries ), strlen( $directory ), strlen( $data ), 0 );

	if ( false === file_put_contents( $zip_file, $data . $directory . $end ) ) {
		fail( "$zip_file cannot be written." );
	}
}
