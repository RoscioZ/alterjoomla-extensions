<?php
/**
 * @package     AJ.Module
 * @subpackage  mod_ajtutorial
 * @copyright   (C) 2026 AJ. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace AJ\Module\Ajtutorial\Site\Field;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\ParameterType;

class CategoryimporterField extends FormField
{
    protected $type = 'Categoryimporter';

    protected function getInput(): string
    {
        $app         = Factory::getApplication();
        $db          = Factory::getContainer()->get(DatabaseInterface::class);
        $user        = $app->getIdentity();
        $groups      = $user->getAuthorisedViewLevels();
        $nowDate     = Factory::getDate()->toSql();

        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('a.id'),
                $db->quoteName('a.title'),
                $db->quoteName('a.catid'),
                $db->quoteName('a.language'),
            ])
            ->from($db->quoteName('#__content', 'a'))
            ->join('INNER', $db->quoteName('#__categories', 'c') . ' ON ' . $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'))
            ->where($db->quoteName('a.state') . ' = 1')
            ->where($db->quoteName('c.published') . ' = 1')
            ->whereIn($db->quoteName('a.access'), $groups)
            ->whereIn($db->quoteName('c.access'), $groups)
            ->where('(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= :nowUp)')
            ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= :nowDown)')
            ->order($db->quoteName('a.ordering') . ' ASC')
            ->bind(':nowUp', $nowDate, ParameterType::STRING)
            ->bind(':nowDown', $nowDate, ParameterType::STRING);

        $db->setQuery($query);
        $articles = $db->loadObjectList() ?: [];

        $categories = HTMLHelper::_('category.options', 'com_content');
        $languages  = HTMLHelper::_('contentlanguage.existing', true, true);
        $uid        = 'aj-imp-' . uniqid();

        ob_start();
        ?>
        <div id="<?php echo $uid; ?>" class="p-3 rounded border mb-2" style="background:var(--bs-tertiary-bg, rgba(128,128,128,0.06));">
            <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small mb-1"><?php echo Text::_('MOD_AJTUTORIAL_IMPORTER_CAT'); ?></label>
                    <select class="form-select form-select-sm aj-imp-cat">
                        <option value="0"><?php echo Text::_('JOPTION_SELECT_CATEGORY'); ?></option>
                        <?php foreach ($categories as $cat) : ?>
                            <option value="<?php echo (int) $cat->value; ?>"><?php echo htmlspecialchars((string) $cat->text, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label small mb-1"><?php echo Text::_('JFIELD_LANGUAGE_LABEL'); ?></label>
                    <select class="form-select form-select-sm aj-imp-lang">
                        <option value=""><?php echo Text::_('JOPTION_SELECT_LANGUAGE'); ?></option>
                        <?php foreach ($languages as $lang) : ?>
                            <option value="<?php echo htmlspecialchars((string) $lang->value, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars((string) $lang->text, ENT_QUOTES, 'UTF-8'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <button type="button" class="btn btn-primary btn-sm w-100 aj-imp-btn">
                        <span class="icon-plus" aria-hidden="true"></span> <?php echo Text::_('MOD_AJTUTORIAL_IMPORTER_BTN'); ?>
                    </button>
                </div>
            </div>
            <div class="aj-imp-msg small mt-2 text-info"></div>
        </div>
        <script>
        (function(){
            var wrap = document.getElementById(<?php echo json_encode($uid); ?>);
            if (!wrap) return;
            var articles = <?php echo json_encode($articles, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
            var btn = wrap.querySelector('.aj-imp-btn');
            var msg = wrap.querySelector('.aj-imp-msg');

            function findBlocksSubform() {
                return document.querySelector('joomla-field-subform[name="jform[params][blocks]"], joomla-field-subform[data-input-name="jform[params][blocks]"]');
            }

            function getExistingIds() {
                var ids = {};
                var subform = findBlocksSubform();
                var scope = subform || document;
                scope.querySelectorAll('input[type="hidden"]').forEach(function(inp){
                    var name = inp.getAttribute('name') || '';
                    var idAttr = inp.getAttribute('id') || '';
                    if (/(\[article_id\]|_article_id(?:_id)?$)/.test(name) || /_article_id(?:_id)?$/.test(idAttr)) {
                        var v = parseInt(inp.value, 10);
                        if (v > 0) ids[v] = true;
                    }
                });
                return ids;
            }

            function populateRow(row, art) {
                if (!row || !art) return;
                var typeSel = row.querySelector('select[name$="[block_type]"]');
                if (typeSel) {
                    typeSel.value = 'article';
                    typeSel.dispatchEvent(new Event('change', {bubbles: true}));
                }
                row.querySelectorAll('input[type="hidden"]').forEach(function(h){
                    var name = h.getAttribute('name') || '';
                    var idAttr = h.getAttribute('id') || '';
                    if (/(\[article_id\]|_article_id(?:_id)?$)/.test(name) || /_article_id(?:_id)?$/.test(idAttr)) {
                        h.value = art.id;
                        h.setAttribute('value', art.id);
                        h.dispatchEvent(new Event('change', {bubbles: true}));
                    }
                });
                row.querySelectorAll('input[type="text"]').forEach(function(t){
                    var idAttr = t.getAttribute('id') || '';
                    var name = t.getAttribute('name') || '';
                    if (idAttr.indexOf('article_id') !== -1 || name.indexOf('article_id') !== -1) {
                        t.value = art.title;
                        t.setAttribute('value', art.title);
                    }
                });
                var clrBtn = row.querySelector('.button-clear');
                if (clrBtn) clrBtn.classList.remove('hidden');
            }
            btn.addEventListener('click', function(){
                var catId = parseInt(wrap.querySelector('.aj-imp-cat').value, 10);
                var lang = wrap.querySelector('.aj-imp-lang').value;
                if (!catId) {
                    msg.textContent = <?php echo json_encode(Text::_('MOD_AJTUTORIAL_IMPORTER_SELECT_FIRST')); ?>;
                    return;
                }
                var existing = getExistingIds();
                var toAdd = articles.filter(function(a){
                    if (parseInt(a.catid, 10) !== catId) return false;
                    if (existing[parseInt(a.id, 10)]) return false;
                    if (lang !== '' && a.language !== '*' && a.language !== lang) return false;
                    return true;
                });
                if (toAdd.length === 0) {
                    msg.textContent = <?php echo json_encode(Text::_('MOD_AJTUTORIAL_IMPORTER_NONE')); ?>;
                    return;
                }
                var subform = findBlocksSubform();
                if (!subform) return;
                var addBtn = subform.querySelector('.group-add');
                if (!addBtn) return;

                var queue = toAdd.slice();
                var addedCount = 0;

                function processNext() {
                    if (queue.length === 0) {
                        msg.textContent = addedCount + ' ' + <?php echo json_encode(Text::_('MOD_AJTUTORIAL_IMPORTER_ADDED')); ?>;
                        return;
                    }
                    var art = queue.shift();
                    var handled = false;
                    var fallbackTimer = null;

                    function finishRow(row) {
                        if (handled) return;
                        handled = true;
                        if (fallbackTimer) clearTimeout(fallbackTimer);
                        subform.removeEventListener('subform-row-add', onRowAdd);
                        populateRow(row, art);
                        addedCount++;
                        setTimeout(processNext, 20);
                    }

                    function onRowAdd(ev) {
                        var row = (ev && ev.detail && ev.detail.row) ? ev.detail.row : null;
                        if (!row) {
                            var rows = subform.querySelectorAll('.subform-repeatable-group');
                            row = rows[rows.length - 1];
                        }
                        finishRow(row);
                    }

                    subform.addEventListener('subform-row-add', onRowAdd);
                    addBtn.click();

                    fallbackTimer = setTimeout(function(){
                        var rows = subform.querySelectorAll('.subform-repeatable-group');
                        finishRow(rows[rows.length - 1]);
                    }, 80);
                }

                processNext();
            });

            var form = document.getElementById('module-form');
            if (form) {
                form.addEventListener('submit', function(){
                    var subform = findBlocksSubform();
                    var scope = subform || document;
                    var rows = scope.querySelectorAll('.subform-repeatable-group');
                    rows.forEach(function(row, idx){
                        row.querySelectorAll('input, select').forEach(function(el){
                            if (el.name && el.name.indexOf('blocksX') !== -1) {
                                el.name = el.name.replace('blocksX', 'blocks' + idx);
                            }
                        });
                    });
                }, true);
            }
        })();
        </script>
        <?php
        return (string) ob_get_clean();
    }
}