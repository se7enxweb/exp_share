{* exp_share: the Share button. Include it anywhere: {include uri='design:exp_share/button.tpl'}
   Optional parameters:
     class  extra classes on the button (your design's own)
     label  false() shows the icon only (the word stays for screen readers); default true()
     text   the button's word; default "Share"
   The button carries only addresses: the pop-up's script, styles, icons and strings are fetched by
   exp_share_loader.js when the visitor reaches for it (doc/INTERNALS.md). The markup is the same on every page,
   so the button may stand inside a cache-block. *}
{if ezini( 'ShareSettings', 'Enabled', 'exp_share.ini' )|eq( 'true' )}
{def $xs_text = cond( is_set( $text ), $text, 'Share'|i18n( 'extension/exp_share' ) )}
<button type="button" class="exp-share-btn{if is_set( $class )} {$class|wash}{/if}" data-exp-share="{'/exp_share/config'|ezurl( 'no' )}" data-exp-share-js="{'javascript/exp_share.js'|ezdesign( 'no' )}" data-exp-share-css="{'stylesheets/exp_share.css'|ezdesign( 'no' )}" aria-haspopup="dialog" title="{'Share this page'|i18n( 'extension/exp_share' )}"><svg class="exp-share-btn-icon" viewBox="0 0 16 16" width="16" height="16" aria-hidden="true" focusable="false"><path d="M13.5 1a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M11 2.5a2.5 2.5 0 1 1 .603 1.628l-6.718 3.12a2.5 2.5 0 0 1 0 1.504l6.718 3.12a2.5 2.5 0 1 1-.488.876l-6.718-3.12a2.5 2.5 0 1 1 0-3.256l6.718-3.12A2.5 2.5 0 0 1 11 2.5m-8.5 4a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3m11 5.5a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3"/></svg><span class="exp-share-btn-label{if and( is_set( $label ), $label|not )} exp-share-sr{/if}">{$xs_text|wash}</span></button>
{undef $xs_text}
{/if}
