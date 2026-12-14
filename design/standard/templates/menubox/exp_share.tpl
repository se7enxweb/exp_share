{* exp_share: the sidebar box variant, for designs with "menubox" sidebar boxes:
   {include uri='design:menubox/exp_share.tpl'}
   One quiet button under the box title; everything else lives in the pop-up. Same markup on every page. *}
{if ezini( 'ShareSettings', 'Enabled', 'exp_share.ini' )|eq( 'true' )}
<div class="menubox menubox-share">
    <div class="menubox-title">{'Share'|i18n( 'extension/exp_share' )}</div>
    <div class="menubox-content">{include uri='design:exp_share/button.tpl' class='exp-share-btn-menubox' text='Share this page'|i18n( 'extension/exp_share' )}</div>
</div>
{/if}
