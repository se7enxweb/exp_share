<?php
/**
 * exp_share tests that need no kernel and no database: path safety, page text to Markdown, the paste cut,
 * action filtering and the pastebin answer check. Run: php tests/run.php (exit 1 on a failure).
 *
 * @license GNU General Public License v2.0 (or any later version)
 */
error_reporting( E_ALL );
ini_set( 'display_errors', '1' );

// Minimal stand-ins for the kernel classes the code under test reads
class eZINI
{
    public static $data = array();
    public static function instance( $file = 'site.ini' ) { return new self(); }
    public function hasVariable( $g, $n ) { return isset( self::$data[$g][$n] ); }
    public function variable( $g, $n ) { return self::$data[$g][$n]; }
    public function hasGroup( $g ) { return isset( self::$data[$g] ); }
    public function group( $g ) { return self::$data[$g]; }
}
class ezpI18n { public static function tr( $c, $s, $x = null, $a = null ) { return $s; } }

$root = dirname( __DIR__ );
require $root . '/classes/expshare.php';
require $root . '/classes/expsharepage.php';
require $root . '/classes/expsharepastebin.php';

$fail = 0;
$n = 0;
function check( $name, $ok )
{
    global $fail, $n;
    $n++;
    if ( !$ok )
    {
        $fail++;
        echo "FAIL: $name\n";
    }
}

// paths: only plain paths of this site
foreach ( array( '/', '/en/exp/webhooks', '/a/b_c-d/(offset)/10' ) as $p )
    check( "safe path $p", expSharePage::isSafePath( $p ) );
foreach ( array( '', 'en/x', '//evil.example/x', '/a/../b', '/a/./b', '/..', "/a\nb", '/a b', '/a\\b', 'https://x/y' ) as $p )
    check( 'unsafe path ' . json_encode( $p ), !expSharePage::isSafePath( $p ) );

// page text: main only, skipped parts gone, Markdown shapes
eZINI::$data = array(
    'PastebinSettings' => array( 'ContentXPath' => array( '//main', '//body' ), 'SkipXPath' => array( './/*[@class="toc"]' ) ),
);
$html = '<!DOCTYPE html><html><head><title>T - Site</title><link rel="canonical" href="https://example.org/en/page">'
    . '<meta property="og:title" content="The Page"></head><body><nav>menu</nav><main><h1>The Page</h1>'
    . '<div class="toc">Contents</div><p>Hello <strong>bold</strong> and <a href="/x">a link</a>.</p>'
    . '<ul><li>one</li><li>two</li></ul><pre>code  line</pre><script>alert(1)</script>'
    . '<p hidden>secret</p><a href="javascript:alert(1)">js</a><table><tr><th>a</th><th>b</th></tr><tr><td>1</td><td>2</td></tr></table></main></body></html>';
$page = new expSharePage();
$page->parse( $html, 'https://example.org/en/page?x=1' );
check( 'title from og:title', $page->title === 'The Page' );
check( 'canonical address', $page->url === 'https://example.org/en/page' );
check( 'heading', strpos( $page->text, '# The Page' ) !== false );
check( 'bold', strpos( $page->text, '**bold**' ) !== false );
check( 'absolute link', strpos( $page->text, '[a link](https://example.org/x)' ) !== false );
check( 'list', strpos( $page->text, "- one\n- two" ) !== false );
check( 'code block', strpos( $page->text, "```\ncode  line\n```" ) !== false );
check( 'table', strpos( $page->text, '| a | b |' ) !== false && strpos( $page->text, '| 1 | 2 |' ) !== false );
check( 'no nav', strpos( $page->text, 'menu' ) === false );
check( 'no skipped part', strpos( $page->text, 'Contents' ) === false );
check( 'no script', strpos( $page->text, 'alert' ) === false );
check( 'no hidden', strpos( $page->text, 'secret' ) === false );

// the paste: head, address, cut at the cap with a note, valid UTF-8
$page->text = str_repeat( "Zeile mit Umlauten äöü\n", 500 );
$md = $page->markdown( 2000 );
check( 'paste within cap', strlen( $md ) <= 2000 );
check( 'paste starts with title', strpos( $md, "# The Page\n\n<https://example.org/en/page>" ) === 0 );
check( 'paste cut note', strpos( $md, '[...]' ) !== false );
check( 'paste valid UTF-8', mb_check_encoding( $md, 'UTF-8' ) );

// actions: unknown and duplicates dropped, book needs an address, pastebin needs a service
eZINI::$data = array(
    'ShareSettings' => array( 'Actions' => array( 'copy_link', 'nope', 'copy_link', 'book', 'gist', 'pastebin', 'x' ), 'BookURL' => '', 'Gist' => 'enabled' ),
    'PastebinSettings' => array( 'Enabled' => 'true', 'Services' => array( 'bpa_st', 'missing' ) ),
    'Pastebin_bpa_st' => array( 'Name' => 'bpa.st', 'Type' => 'pinnwand', 'Url' => 'https://bpa.st/api/v1/paste' ),
);
check( 'actions filtered', expShare::actions() === array( 'copy_link', 'gist', 'pastebin', 'x' ) );
check( 'services: configured groups only', array_keys( expShare::pastebinServices() ) === array( 'bpa_st' ) );
eZINI::$data['ShareSettings']['BookURL'] = '/book';
eZINI::$data['ShareSettings']['Gist'] = 'disabled';
eZINI::$data['PastebinSettings']['Enabled'] = 'false';
check( 'actions: book on, gist and pastebin off', expShare::actions() === array( 'copy_link', 'book', 'x' ) );
eZINI::$data['ShareSettings']['Actions'] = array();
check( 'no list: every known action', count( expShare::actions() ) === count( expShare::KNOWN_ACTIONS ) - 2 );

// a service of an unknown type is never offered
eZINI::$data['PastebinSettings'] = array( 'Enabled' => 'true', 'Services' => array( 'odd' ) );
eZINI::$data['Pastebin_odd'] = array( 'Type' => 'ftp', 'Url' => 'https://odd.example/' );
check( 'unknown type dropped', expShare::pastebinServices() === array() );
check( 'service URL must be https', expSharePastebin::post( array( 'Type' => 'raw', 'Url' => 'http://x.example/' ), 't', 'x' )['error'] === 'service-url' );

echo ( $fail ? 'FAIL' : 'PASS' ) . ": $n checks, $fail failed\n";
exit( $fail ? 1 : 0 );
