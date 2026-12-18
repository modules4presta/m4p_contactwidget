{**
 * m4p_contactwidget
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 *}
{strip}
{$m4pSchedule = $m4p_contact.schedule}
{$m4pPlace = $m4p_contact_place}
<div class="m4p-contact-place m4p-contact-place--{$m4pPlace.style|escape:'html':'UTF-8'} m4p-contact-place--at-{$m4pPlace.place|escape:'html':'UTF-8'}" data-cta-placement="{$m4pPlace.place|escape:'html':'UTF-8'}" data-cta-kind="{$m4pPlace.style|escape:'html':'UTF-8'}">
  {if $m4pPlace.style == 'button'}
    <button type="button" class="m4p-contact-place__button btn btn-outline-primary" data-m4p-contact-open aria-haspopup="dialog" aria-controls="m4p-contact-panel" aria-expanded="false">
      {$m4p_contact.icons.phone nofilter}<span>{$m4p_contact.label|escape:'html':'UTF-8'}</span>
    </button>
  {elseif $m4pPlace.style == 'line'}
    <p class="m4p-contact-place__line">
      {if $m4p_contact.phone}
        <a class="m4p-contact-place__phone" data-cta-channel="phone" href="tel:{$m4p_contact.phone_href|escape:'html':'UTF-8'}">{$m4p_contact.icons.phone nofilter}<span>{$m4p_contact.phone|escape:'html':'UTF-8'}</span></a>
      {/if}
      {if $m4pSchedule}
        <span class="m4p-contact-place__status{if $m4pSchedule.status.open} is-open{/if}" data-m4p-contact-badge>{$m4pSchedule.status.badge|escape:'html':'UTF-8'}</span>
      {elseif $m4p_contact.hours}
        <span class="m4p-contact-place__status">{$m4p_contact.hours|escape:'html':'UTF-8'}</span>
      {/if}
      <button type="button" class="m4p-contact-place__link" data-m4p-contact-open="form" aria-haspopup="dialog" aria-controls="m4p-contact-panel" aria-expanded="false">{$m4p_contact.inline_button|escape:'html':'UTF-8'}</button>
    </p>
  {else}
    <section class="m4p-contact-place__card"{if $m4p_contact.title} aria-labelledby="{$m4pPlace.id|escape:'html':'UTF-8'}-title"{/if}>
      {if $m4p_contact.title}
        <p class="m4p-contact-place__title" id="{$m4pPlace.id|escape:'html':'UTF-8'}-title">{$m4p_contact.title|escape:'html':'UTF-8'}</p>
      {/if}
      {if $m4p_contact.phone}
        <a class="m4p-contact-place__phone m4p-contact-place__phone--large" data-cta-channel="phone" href="tel:{$m4p_contact.phone_href|escape:'html':'UTF-8'}">{$m4p_contact.icons.phone nofilter}<span>{$m4p_contact.phone|escape:'html':'UTF-8'}</span></a>
      {/if}
      {if $m4pSchedule}
        <p class="m4p-contact-place__hours">{$m4p_contact.icons.clock nofilter}<span class="m4p-contact-place__status{if $m4pSchedule.status.open} is-open{/if}" data-m4p-contact-badge>{$m4pSchedule.status.badge|escape:'html':'UTF-8'}</span></p>
      {elseif $m4p_contact.hours}
        <p class="m4p-contact-place__hours">{$m4p_contact.icons.clock nofilter}<span class="m4p-contact-place__status">{$m4p_contact.hours|escape:'html':'UTF-8'}</span></p>
      {/if}
      <button type="button" class="m4p-contact-place__button btn btn-primary" data-m4p-contact-open="form" aria-haspopup="dialog" aria-controls="m4p-contact-panel" aria-expanded="false">
        {$m4p_contact.icons['paper-plane'] nofilter}<span>{$m4p_contact.inline_button|escape:'html':'UTF-8'}</span>
      </button>
    </section>
  {/if}
</div>
{/strip}
