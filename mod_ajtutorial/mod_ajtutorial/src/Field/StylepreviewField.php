<?php
namespace AJ\Module\Ajtutorial\Site\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;

class StylepreviewField extends FormField
{
    protected $type = 'Stylepreview';

    protected function getInput(): string
    {
        $boxId = 'aj-preview-' . uniqid();
        ob_start();
        ?>
        <div id="<?php echo $boxId; ?>" class="p-3 rounded border" style="background:#f8f9fa;color:#212529;max-width:460px;">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <strong class="aj-prev-title" style="color:inherit;">
                    <i class="aj-prev-icon fa-solid fa-graduation-cap me-1" style="color:#0d6efd;display:none;"></i>
                    <span class="aj-prev-label"><?php echo Text::_('MOD_AJTUTORIAL_PREVIEW_SAMPLE_TITLE'); ?></span>
                </strong>
                <span class="aj-prev-pill badge rounded-pill" style="background:rgba(13,110,253,0.15);color:#0d6efd;">
                    <?php echo Text::sprintf('MOD_AJTUTORIAL_STEP_COUNTER', 2, 3); ?>
                </span>
            </div>
            <div class="progress mb-2" style="height:6px;background:rgba(128,128,128,0.18);">
                <div class="aj-prev-bar progress-bar" style="width:66%;background-color:#0d6efd;"></div>
            </div>
            <div class="d-flex justify-content-between mb-2">
                <span class="btn btn-sm btn-secondary disabled"><?php echo Text::_('MOD_AJTUTORIAL_PREV_STEP'); ?></span>
                <span class="aj-prev-btn btn btn-sm text-white" style="background-color:#0d6efd;"><?php echo Text::_('MOD_AJTUTORIAL_NEXT_STEP'); ?></span>
            </div>
            <div class="p-2 rounded small" style="background:var(--bs-body-bg, #ffffff);color:var(--bs-body-color, #212529);border:1px solid var(--bs-border-color, rgba(0,0,0,0.08));">
                <i class="aj-prev-play fa-solid fa-circle-play me-1" style="color:#0d6efd;"></i>
                <?php echo Text::_('MOD_AJTUTORIAL_PREVIEW_ACTIVE_STEP'); ?>
            </div>
        </div>
        <script>
        (function(){
            var box = document.getElementById(<?php echo json_encode($boxId); ?>);
            if (!box) return;
            function syncPreview() {
                var styleSel = document.querySelector('[name="jform[params][style_preset]"]');
                var accentInp = document.querySelector('[name="jform[params][accent_color]"]');
                var bgInp = document.querySelector('[name="jform[params][bg_color]"]');
                var iconInp = document.querySelector('[name="jform[params][title_icon]"]');

                var st = styleSel ? styleSel.value : 'card';
                var ac = (accentInp && accentInp.value && accentInp.value.trim() !== '') ? accentInp.value.trim() : '#0d6efd';
                var rawBg = (bgInp && bgInp.value) ? bgInp.value.trim() : '';
                var bg = (rawBg !== '' && rawBg.toLowerCase() !== 'transparent') ? rawBg : '';

                if (st === 'minimal') {
                    box.style.background = bg || 'transparent';
                    box.style.border = '1px dashed rgba(128,128,128,0.4)';
                    box.style.borderLeft = '1px dashed rgba(128,128,128,0.4)';
                    box.style.color = 'var(--bs-body-color, inherit)';
                } else if (st === 'bordered') {
                    box.style.background = bg || '#ffffff';
                    box.style.border = '1px solid rgba(0,0,0,0.12)';
                    box.style.borderLeft = '4px solid ' + ac;
                    box.style.color = '#212529';
                } else {
                    box.style.background = bg || '#f8f9fa';
                    box.style.border = '1px solid rgba(0,0,0,0.08)';
                    box.style.borderLeft = '1px solid rgba(0,0,0,0.08)';
                    box.style.color = '#212529';
                }

                box.querySelector('.aj-prev-bar').style.backgroundColor = ac;
                box.querySelector('.aj-prev-btn').style.backgroundColor = ac;
                box.querySelector('.aj-prev-icon').style.color = ac;
                box.querySelector('.aj-prev-play').style.color = ac;

                var pill = box.querySelector('.aj-prev-pill');
                pill.style.color = ac;
                pill.style.backgroundColor = 'color-mix(in srgb, ' + ac + ' 15%, transparent)';

                var iconEl = box.querySelector('.aj-prev-icon');
                var iconVal = iconInp ? iconInp.value.trim() : '';
                if (iconVal !== '') {
                    var hasPrefix = /\bfa-(solid|regular|brands|light|thin|duotone)\b/.test(iconVal);
                    iconEl.className = 'aj-prev-icon me-1 ' + (hasPrefix ? iconVal : 'fa-solid ' + iconVal);
                    iconEl.style.display = '';
                } else {
                    iconEl.className = 'aj-prev-icon me-1';
                    iconEl.style.display = 'none';
                }
            }
            document.addEventListener('change', syncPreview);
            document.addEventListener('input', syncPreview);
            document.addEventListener('pointermove', function(e) {
                if (
                    e.buttons === 1 &&
                    e.target &&
                    e.target.closest &&
                    e.target.closest('joomla-field-color, .minicolors, .minicolors-panel')
                ) {
                    syncPreview();
                }
            });
            document.addEventListener('click', function(e) {
                if (
                    e.target &&
                    e.target.closest &&
                    e.target.closest('joomla-field-color, .minicolors, .minicolors-panel')
                ) {
                    setTimeout(syncPreview, 10);
                }
            });
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', syncPreview);
            } else {
                syncPreview();
            }
        })();
        </script>
        <?php
        return (string) ob_get_clean();
    }
}
