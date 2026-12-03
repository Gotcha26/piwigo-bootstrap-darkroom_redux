{* EXIF card of the picture info panel (#card-metadata): summary, "Show EXIF data" toggle and
   full table. Included by picture_info_cards.tpl (#107), and by child themes that override
   that file (BC-BG resolves it here through the core's template dirs, child then parent) :
   do not rename or move it without checking them.
   Reads from the template context: $metadata, $theme_config. Guarded on $metadata itself, so
   an includer needs no condition of its own. *}
{if isset($metadata)}
{* The core indexes $metadata.0.lines by the translated label as soon as one exists, whatever
   provides it (exif_view, Easy Camera EXIF, a local language file), else by the raw key:
   look up the former, then fall back to the latter, with no condition on a plugin (#105). *}
{assign var="exif_make" value='exif_field_Make'|@translate}
{assign var="exif_model" value='exif_field_Model'|@translate}
{assign var="exif_lens" value='exif_field_UndefinedTag:0xA434'|@translate}
{assign var="exif_fnumber" value='exif_field_FNumber'|@translate}
{assign var="exif_iso" value='exif_field_ISOSpeedRatings'|@translate}
{assign var="exif_focal_length" value='exif_field_FocalLength'|@translate}
{assign var="exif_flash" value='exif_field_Flash'|@translate}
{assign var="exif_exposure_time" value='exif_field_ExposureTime'|@translate}
{assign var="exif_exposure_bias" value='exif_field_ExposureBiasValue'|@translate}
{if !is_array($metadata.0.lines) || !array_key_exists($exif_make, $metadata.0.lines)}{assign var="exif_make" value="Make"}{/if}
{if !is_array($metadata.0.lines) || !array_key_exists($exif_model, $metadata.0.lines)}{assign var="exif_model" value="Model"}{/if}
{if !is_array($metadata.0.lines) || !array_key_exists($exif_lens, $metadata.0.lines)}{assign var="exif_lens" value="UndefinedTag:0xA434"}{/if}
{if !is_array($metadata.0.lines) || !array_key_exists($exif_fnumber, $metadata.0.lines)}{assign var="exif_fnumber" value="FNumber"}{/if}
{if !is_array($metadata.0.lines) || !array_key_exists($exif_iso, $metadata.0.lines)}{assign var="exif_iso" value="ISOSpeedRatings"}{/if}
{if !is_array($metadata.0.lines) || !array_key_exists($exif_focal_length, $metadata.0.lines)}{assign var="exif_focal_length" value="FocalLength"}{/if}
{if !is_array($metadata.0.lines) || !array_key_exists($exif_flash, $metadata.0.lines)}{assign var="exif_flash" value="Flash"}{/if}
{if !is_array($metadata.0.lines) || !array_key_exists($exif_exposure_time, $metadata.0.lines)}{assign var="exif_exposure_time" value="ExposureTime"}{/if}
{if !is_array($metadata.0.lines) || !array_key_exists($exif_exposure_bias, $metadata.0.lines)}{assign var="exif_exposure_bias" value="ExposureBiasValue"}{/if}

      <div id="card-metadata" class="card mb-2">
        <div class="card-body">
          <h5 class="card-title">{'EXIF Metadata'|@translate}</h5>
          <div id="metadata">
            {if is_array($metadata.0.lines) && (array_key_exists("{$exif_make}", $metadata.0.lines) || array_key_exists("{$exif_model}", $metadata.0.lines))}
            <div class="row" style="line-height: 40px">
              <div class="col-12">
                <span class="camera-compact fa-3x mr-3" title="{$exif_make} &amp; {$exif_model}"></span>
                {if is_array($metadata.0.lines) && (array_key_exists("{$exif_make}", $metadata.0.lines))}{$metadata.0.lines[{$exif_make}]}{/if}
                {if is_array($metadata.0.lines) && (array_key_exists("{$exif_model}", $metadata.0.lines))}{$metadata.0.lines[{$exif_model}]}{/if}
              </div>
            </div>
            {/if}
            {if is_array($metadata.0.lines) && (array_key_exists("{$exif_lens}", $metadata.0.lines))}
            <div class="row" style="line-height: 40px">
              <div class="col-12">
                <span class="camera-lens-h fa-3x mr-3" title="{$exif_lens}"></span>
                    {$metadata.0.lines[{$exif_lens}]}
              </div>
            </div>
            {/if}
            <div class="row">
              <div class="col-12{if $theme_config->fluid_width} col-xl-10{/if}">
                <div class="row">
                  {if is_array($metadata.0.lines) && (array_key_exists("{$exif_fnumber}", $metadata.0.lines))}
                  <div class="col-6 col-sm-4">
                    <span class="camera-aperture fa-2x pr-2" title="{$exif_fnumber}"></span> {if $metadata.0.lines[{$exif_fnumber}]|lower|truncate:2:'':true != 'f/'}f/{/if}{$metadata.0.lines[{$exif_fnumber}]}
                  </div>
                  {/if}
                  {if is_array($metadata.0.lines) && (array_key_exists("{$exif_focal_length}", $metadata.0.lines))}
                  <div class="col-6 col-sm-4 d-flex align-items-start">
                    <span class="camera-focal-length fa-2x pr-2 flex-shrink-0" title="{$exif_focal_length}"></span><div class="bd-exif-value pl-1">{$metadata.0.lines[{$exif_focal_length}]|regex_replace:'/\s*(\([^()]*\))\s*$/u':'<small class="d-block text-nowrap">$1</small>'}</div>
                  </div>
                  {/if}
                  {if is_array($metadata.0.lines) && (array_key_exists("{$exif_exposure_time}", $metadata.0.lines))}
                  <div class="col-6 col-sm-4">
                    <span class="camera-shutter-speed fa-2x pr-2" title="{$exif_exposure_time}"></span> {$metadata.0.lines[{$exif_exposure_time}]}
                  </div>
                  {/if}
                  {if is_array($metadata.0.lines) && (array_key_exists("{$exif_iso}", $metadata.0.lines))}
                  <div class="col-6 col-sm-4">
                    <span class="camera-iso fa-2x pr-2" title="{$exif_iso}"></span> {$metadata.0.lines[{$exif_iso}]}
                  </div>
                  {/if}
                  {if is_array($metadata.0.lines) && (array_key_exists("{$exif_exposure_bias}", $metadata.0.lines))}
                  <div class="col-6 col-sm-4">
                    <span class="camera-exposure fa-2x pr-2" title="{$exif_exposure_bias}"></span> {$metadata.0.lines[{$exif_exposure_bias}]}
                  </div>
                  {/if}
                  {if is_array($metadata.0.lines) && (array_key_exists("{$exif_flash}", $metadata.0.lines))}
                  <div class="col-6 col-sm-4 d-flex align-items-start">
                    <span class="camera-flash fa-2x pr-2 flex-shrink-0" title="{$exif_flash}"></span><div class="bd-exif-value pl-1">{$metadata.0.lines[{$exif_flash}]}</div>
                  </div>
                  {/if}
                </div>
              </div>
            </div>
          </div>
          <button id="show_exif_data" class="btn btn-primary btn-raised mt-1" style="text-transform: none;"><i class="fas fa-info mr-1"></i> {'Show EXIF data'|@translate}</button>
{footer_script require='jquery'}
$('#show_exif_data').on('click', function() {
  if ($('#full_exif_data').hasClass('d-none')) {
    $('#full_exif_data').addClass('d-flex').removeClass('d-none');
    $('#show_exif_data').html('<i class="fas fa-info mr-1"></i> {"Hide EXIF data"|@translate|escape:'javascript'}');
  } else {
    $('#full_exif_data').addClass('d-none').removeClass('d-flex');
    $('#show_exif_data').html('<i class="fas fa-info mr-1"></i> {"Show EXIF data"|@translate|escape:'javascript'}');
  }
});
{/footer_script}
          <div id="full_exif_data" class="d-none flex-column mt-2">
{foreach from=$metadata item=meta}
{foreach from=$meta.lines item=value key=label}
            <div>
              <dl class="row mb-0">
                <dt class="col-sm-6">{$label}</dt>
                <dd class="col-sm-6">{$value}</dd>
              </dl>
            </div>
{/foreach}
{/foreach}
          </div>
        </div>
      </div>
{/if}
