<?php
/**
 * exp_share: the public text of a page of this site, as an anonymous visitor reads it, in Markdown.
 *
 * The page is fetched over HTTP without any cookie, so only what every visitor may read can ever leave the site.
 * Only addresses of this site's own host are fetched: the visitor sends a path, never a host, and the answer must
 * come from this host after any redirect.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_share
 */
class expSharePage
{
    const MAX_HTML = 4194304;

    /** @var string */
    public $title = '';
    /** @var string */
    public $url = '';
    /** @var string */
    public $text = '';

    /** Whether a path the visitor sent is a plain path of this site (no host, no scheme, no dot segments). */
    public static function isSafePath( $path )
    {
        return is_string( $path ) && $path !== '' && $path[0] === '/' && strlen( $path ) <= 2048
            && strpos( $path, '//' ) === false && strpos( $path, '\\' ) === false
            && !preg_match( '#(^|/)\.\.?(/|$)#', $path ) && !preg_match( '/[\x00-\x20\x7f]/', $path );
    }

    /** The page at $path of this host, or null when it is not public (not 200 as an anonymous visitor). */
    public static function fetch( $path )
    {
        if ( !self::isSafePath( $path ) )
            return null;
        $base = rtrim( eZSys::serverURL(), '/' );
        $host = parse_url( $base, PHP_URL_HOST );
        $url = $base . $path;
        $headers = array( 'Accept: text/html', 'Cookie:' );
        if ( class_exists( 'expRequestShield' ) && method_exists( 'expRequestShield', 'selfHeader' ) )
        {
            $self = expRequestShield::selfHeader( $url, 'GET' );
            if ( is_string( $self ) && $self !== '' )
                $headers[] = $self;
        }
        $ch = curl_init( $url );
        $opts = array(
            CURLOPT_RETURNTRANSFER => true,
            // a site may bounce a visitor without cookies through its own sign-on first (a silent single sign-on
            // check) and back: follow it with a cookie store of this fetch only, never a visitor's cookie
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 5,
            CURLOPT_COOKIEFILE => '',
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => (int)expShare::setting( 'PastebinSettings', 'PageTimeout', 15 ),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => (string)expShare::setting( 'PastebinSettings', 'UserAgent', 'exp_share/' . expShare::VERSION ),
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        );
        $resolve = trim( (string)expShare::setting( 'PastebinSettings', 'PageResolve', '' ) );
        if ( $resolve !== '' && $host )
        {
            $port = parse_url( $base, PHP_URL_SCHEME ) === 'http' ? 80 : 443;
            $opts[CURLOPT_RESOLVE] = array( $host . ':' . $port . ':' . $resolve );
        }
        curl_setopt_array( $ch, $opts );
        $html = curl_exec( $ch );
        $status = (int)curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
        $final = (string)curl_getinfo( $ch, CURLINFO_EFFECTIVE_URL );
        if ( strcasecmp( (string)parse_url( $final, PHP_URL_HOST ), (string)$host ) !== 0 )
            return null;
        if ( $status !== 200 || !is_string( $html ) || $html === '' || strlen( $html ) > self::MAX_HTML )
            return null;
        $page = new self();
        $page->parse( $html, $url );
        return $page;
    }

    /** Reads title, canonical address and main text from the page's HTML. */
    public function parse( $html, $url )
    {
        $this->url = $url;
        $doc = new DOMDocument();
        $prev = libxml_use_internal_errors( true );
        $doc->loadHTML( '<?xml encoding="utf-8"?>' . $html, LIBXML_NONET | LIBXML_COMPACT );
        libxml_clear_errors();
        libxml_use_internal_errors( $prev );
        $xp = new DOMXPath( $doc );
        foreach ( $xp->query( '//link[@rel="canonical"]/@href' ) as $a )
        {
            $c = trim( $a->nodeValue );
            if ( preg_match( '#^https?://#i', $c ) && parse_url( $c, PHP_URL_HOST ) === parse_url( $url, PHP_URL_HOST ) )
                $this->url = $c;
        }
        foreach ( array( '//meta[@property="og:title"]/@content', '//h1', '//title' ) as $q )
        {
            $n = $xp->query( $q )->item( 0 );
            if ( $n && trim( $n->textContent ) !== '' )
            {
                $this->title = trim( preg_replace( '/\s+/u', ' ', $n->textContent ) );
                break;
            }
        }
        $root = null;
        foreach ( (array)expShare::setting( 'PastebinSettings', 'ContentXPath', array( '//main', '//article', '//body' ) ) as $q )
        {
            $list = @$xp->query( $q );
            if ( $list && $list->length )
            {
                $root = $list->item( 0 );
                break;
            }
        }
        if ( !$root )
            return;
        foreach ( (array)expShare::setting( 'PastebinSettings', 'SkipXPath', array() ) as $q )
        {
            $list = @$xp->query( $q, $root );
            if ( !$list )
                continue;
            $remove = array();
            foreach ( $list as $n )
                $remove[] = $n;
            foreach ( $remove as $n )
                if ( $n->parentNode )
                    $n->parentNode->removeChild( $n );
        }
        $md = trim( preg_replace( "/\n{3,}/", "\n\n", preg_replace( "/[ \t]+$/m", "", $this->block( $root ) ) ) );
        $this->text = $md;
    }

    /** The paste: title, address, text; cut at $maxBytes on a line end with a note. */
    public function markdown( $maxBytes )
    {
        $head = '# ' . $this->title . "\n\n<" . $this->url . ">\n\n";
        $foot = "\n\n---\n" . $this->url . "\n";
        $body = $this->text;
        $room = max( 0, (int)$maxBytes - strlen( $head ) - strlen( $foot ) - 64 );
        if ( strlen( $body ) > $room )
        {
            $cut = substr( $body, 0, $room );
            $nl = strrpos( $cut, "\n" );
            $body = ( $nl !== false && $nl > $room / 2 ? substr( $cut, 0, $nl ) : $cut ) . "\n\n[...]";
            $body = mb_convert_encoding( $body, 'UTF-8', 'UTF-8' );
        }
        return $head . $body . $foot;
    }

    const SKIP = array( 'script', 'style', 'noscript', 'template', 'nav', 'form', 'button', 'input', 'select',
        'textarea', 'svg', 'iframe', 'object', 'embed', 'canvas', 'dialog', 'img', 'picture', 'video', 'audio' );

    protected function block( DOMNode $node, $listDepth = 0 )
    {
        $out = '';
        foreach ( $node->childNodes as $c )
        {
            if ( $c instanceof DOMText )
            {
                $out .= preg_replace( '/\s+/u', ' ', $c->nodeValue );
                continue;
            }
            if ( !$c instanceof DOMElement )
                continue;
            $tag = strtolower( $c->nodeName );
            if ( in_array( $tag, self::SKIP, true ) || $c->getAttribute( 'hidden' ) !== '' || $c->hasAttribute( 'hidden' )
                 || $c->getAttribute( 'aria-hidden' ) === 'true' )
                continue;
            switch ( $tag )
            {
                case 'h1': case 'h2': case 'h3': case 'h4': case 'h5': case 'h6':
                    $out .= "\n\n" . str_repeat( '#', (int)$tag[1] ) . ' ' . trim( $this->inline( $c ) ) . "\n\n";
                    break;
                case 'p': case 'div': case 'section': case 'article': case 'main': case 'header': case 'footer':
                case 'aside': case 'figure': case 'figcaption': case 'dl': case 'details': case 'summary':
                    $out .= "\n\n" . trim( $this->block( $c, $listDepth ) ) . "\n\n";
                    break;
                case 'dt':
                    $out .= "\n\n**" . trim( $this->inline( $c ) ) . "**\n";
                    break;
                case 'dd':
                    $out .= ': ' . trim( $this->block( $c, $listDepth ) ) . "\n";
                    break;
                case 'br':
                    $out .= "\n";
                    break;
                case 'hr':
                    $out .= "\n\n---\n\n";
                    break;
                case 'pre':
                    $out .= "\n\n```\n" . rtrim( $c->textContent ) . "\n```\n\n";
                    break;
                case 'blockquote':
                    $q = trim( $this->block( $c, $listDepth ) );
                    $out .= "\n\n> " . str_replace( "\n", "\n> ", $q ) . "\n\n";
                    break;
                case 'ul': case 'ol':
                    $i = 1;
                    $out .= "\n";
                    foreach ( $c->childNodes as $li )
                    {
                        if ( !$li instanceof DOMElement || strtolower( $li->nodeName ) !== 'li' )
                            continue;
                        $mark = $tag === 'ol' ? ( $i++ ) . '. ' : '- ';
                        $text = trim( preg_replace( "/\n{2,}/", "\n", $this->block( $li, $listDepth + 1 ) ) );
                        $out .= "\n" . str_repeat( '  ', $listDepth ) . $mark . str_replace( "\n", "\n" . str_repeat( '  ', $listDepth + 1 ), $text );
                    }
                    $out .= "\n\n";
                    break;
                case 'table':
                    $out .= "\n\n" . $this->table( $c ) . "\n\n";
                    break;
                default:
                    $out .= $this->inline( $c );
            }
        }
        return $out;
    }

    protected function inline( DOMElement $el )
    {
        $tag = strtolower( $el->nodeName );
        if ( in_array( $tag, self::SKIP, true ) )
            return '';
        if ( $tag === 'code' || $tag === 'kbd' || $tag === 'samp' )
            return '`' . str_replace( '`', "'", $el->textContent ) . '`';
        $text = '';
        foreach ( $el->childNodes as $c )
        {
            if ( $c instanceof DOMText )
                $text .= preg_replace( '/\s+/u', ' ', $c->nodeValue );
            elseif ( $c instanceof DOMElement )
                $text .= strtolower( $c->nodeName ) === 'br' ? "\n" : $this->inline( $c );
        }
        if ( $tag === 'a' )
        {
            $href = $this->absolute( $el->getAttribute( 'href' ) );
            $t = trim( $text );
            return ( $href !== '' && $t !== '' && strpos( $href, '#' ) !== 0 ) ? '[' . str_replace( array( '[', ']' ), '', $t ) . '](' . $href . ')' : $text;
        }
        if ( ( $tag === 'strong' || $tag === 'b' ) && trim( $text ) !== '' )
            return '**' . trim( $text ) . '** ';
        if ( ( $tag === 'em' || $tag === 'i' ) && trim( $text ) !== '' )
            return '*' . trim( $text ) . '* ';
        return $text;
    }

    protected function table( DOMElement $table )
    {
        $rows = array();
        foreach ( $table->getElementsByTagName( 'tr' ) as $tr )
        {
            $cells = array();
            foreach ( $tr->childNodes as $td )
                if ( $td instanceof DOMElement && in_array( strtolower( $td->nodeName ), array( 'td', 'th' ), true ) )
                    $cells[] = str_replace( '|', '/', trim( preg_replace( '/\s+/u', ' ', $this->inline( $td ) ) ) );
            if ( $cells )
                $rows[] = '| ' . implode( ' | ', $cells ) . ' |';
        }
        if ( count( $rows ) > 1 )
            array_splice( $rows, 1, 0, preg_replace( '/[^|]+/', ' --- ', $rows[0] ) );
        return implode( "\n", $rows );
    }

    protected function absolute( $href )
    {
        $href = trim( (string)$href );
        if ( $href === '' || preg_match( '#^(javascript|data|vbscript):#i', $href ) )
            return '';
        if ( preg_match( '#^(https?:|mailto:|\#)#i', $href ) )
            return $href;
        $p = parse_url( $this->url );
        $origin = $p['scheme'] . '://' . $p['host'] . ( isset( $p['port'] ) ? ':' . $p['port'] : '' );
        if ( strpos( $href, '//' ) === 0 )
            return $p['scheme'] . ':' . $href;
        return $href[0] === '/' ? $origin . $href : $origin . '/' . $href;
    }
}
