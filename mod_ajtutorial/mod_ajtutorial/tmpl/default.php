<?php
\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

if (!empty($debugMessage)) : ?>
    <div class="alert alert-info my-2"><?php echo htmlspecialchars($debugMessage, ENT_QUOTES, 'UTF-8'); ?></div>
    <?php return;
endif;

if (empty($steps)) {
    return;
}

$stylePreset    = (string) $params->get('style_preset', 'card');
$accentColor    = trim((string) $params->get('accent_color', '#0d6efd'));
$bgColor        = trim((string) $params->get('bg_color', ''));
$titleIcon      = trim((string) $params->get('title_icon', ''));
$showProgress   = (int) $params->get('show_progress', 1) === 1;
$showList       = (int) $params->get('show_list', 1) === 1;
$listOpen       = (int) $params->get('list_open', 0) === 1;
$showCatBadge   = (int) $params->get('show_cat_badge', 1) === 1;
$stepSingular   = trim((string) $params->get('step_label_singular', ''));
$stepPlural     = trim((string) $params->get('step_label_plural', ''));
$moduleclassSfx = htmlspecialchars((string) $params->get('moduleclass_sfx', ''), ENT_QUOTES, 'UTF-8');

$rawHeaderTag = strtolower(trim((string) $params->get('header_tag', 'h3')));
$headerTag    = in_array($rawHeaderTag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'p', 'span'], true) ? $rawHeaderTag : 'h3';

$styleClass = 'aj-style-' . preg_replace('/[^a-z0-9_-]/i', '', $stylePreset);
$inlineVars = [];
if (preg_match('/^#([a-f0-9]{3}|[a-f0-9]{6}|[a-f0-9]{8})$/i', $accentColor)) {
    $inlineVars[] = '--aj-accent:' . $accentColor;
}
if (preg_match('/^#([a-f0-9]{3}|[a-f0-9]{6}|[a-f0-9]{8})$/i', $bgColor)) {
    $inlineVars[] = '--aj-bg:' . $bgColor;
}
$inlineStyle      = $inlineVars ? ' style="' . implode(';', $inlineVars) . '"' : '';
$activeArticlePos = $currentArticlePos ?? $currentIndex;
?>
<div class="mod-ajtutorial <?php echo $styleClass . ($moduleclassSfx ? ' ' . $moduleclassSfx : ''); ?>"<?php echo $inlineStyle; ?>>
    <div class="aj-tut-header">
        <?php if (!empty($module->showtitle)) : ?>
            <<?php echo $headerTag; ?> class="aj-tut-title">
                <?php if ($titleIcon !== '') : ?>
                    <i class="<?php echo htmlspecialchars($titleIcon, ENT_QUOTES, 'UTF-8'); ?>" aria-hidden="true"></i>
                <?php endif; ?>
                <span><?php echo htmlspecialchars((string) $module->title, ENT_QUOTES, 'UTF-8'); ?></span>
            </<?php echo $headerTag; ?>>
        <?php endif; ?>

        <span class="aj-tut-counter">
            <?php if ($activeArticlePos >= 0) : ?>
                <?php if ($stepSingular !== '') : ?>
                    <?php echo htmlspecialchars($stepSingular, ENT_QUOTES, 'UTF-8') . ' ' . ($activeArticlePos + 1) . ' ' . Text::_('MOD_AJTUTORIAL_OF') . ' ' . $totalSteps; ?>
                <?php else : ?>
                    <?php echo Text::sprintf('MOD_AJTUTORIAL_STEP_COUNTER', $activeArticlePos + 1, $totalSteps); ?>
                <?php endif; ?>
                &middot; <?php echo (int) $progressPercent; ?>%
            <?php else : ?>
                <?php if ($stepPlural !== '') : ?>
                    <?php echo Text::sprintf('MOD_AJTUTORIAL_CUSTOM_TOTAL_STEPS', $totalSteps, htmlspecialchars($stepPlural, ENT_QUOTES, 'UTF-8')); ?>
                <?php else : ?>
                    <?php echo Text::sprintf('MOD_AJTUTORIAL_TOTAL_STEPS', $totalSteps); ?>
                <?php endif; ?>
            <?php endif; ?>
        </span>
    </div>

    <?php if ($showProgress) : ?>
        <div class="aj-tut-progress" role="progressbar" aria-label="<?php echo Text::_('MOD_AJTUTORIAL_PROGRESS_ARIA'); ?>" aria-valuenow="<?php echo $progressPercent; ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="aj-tut-progress-bar" style="width: <?php echo $progressPercent; ?>%"></div>
        </div>
    <?php endif; ?>

    <?php if ($prevStep || $nextStep) : ?>
        <nav class="aj-tut-nav" aria-label="<?php echo Text::_('MOD_AJTUTORIAL_NAV_ARIA'); ?>">
            <?php if ($prevStep) : ?>
                <?php $prevTooltip = Text::_('MOD_AJTUTORIAL_PREV_STEP') . ': ' . $prevStep['title']; ?>
                <a class="aj-tut-btn aj-tut-btn-prev aj-tut-has-tooltip"
                   href="<?php echo htmlspecialchars($prevStep['url'], ENT_QUOTES, 'UTF-8'); ?>"
                   aria-label="<?php echo htmlspecialchars($prevTooltip, ENT_QUOTES, 'UTF-8'); ?>"
                   data-tooltip="<?php echo htmlspecialchars($prevTooltip, ENT_QUOTES, 'UTF-8'); ?>">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    <span><?php echo Text::_('MOD_AJTUTORIAL_PREV_STEP'); ?></span>
                </a>
            <?php endif; ?>

            <?php if ($nextStep) : ?>
                <?php $nextLabel = $activeArticlePos >= 0 ? Text::_('MOD_AJTUTORIAL_NEXT_STEP') : Text::_('MOD_AJTUTORIAL_START_STEP'); ?>
                <?php $nextTooltip = $nextLabel . ': ' . $nextStep['title']; ?>
                <a class="aj-tut-btn aj-tut-btn-next aj-tut-has-tooltip"
                   href="<?php echo htmlspecialchars($nextStep['url'], ENT_QUOTES, 'UTF-8'); ?>"
                   aria-label="<?php echo htmlspecialchars($nextTooltip, ENT_QUOTES, 'UTF-8'); ?>"
                   data-tooltip="<?php echo htmlspecialchars($nextTooltip, ENT_QUOTES, 'UTF-8'); ?>">
                    <span><?php echo $nextLabel; ?></span>
                    <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <?php if ($showList) : ?>
        <details class="aj-tut-details"<?php echo $listOpen ? ' open' : ''; ?>>
            <summary class="aj-tut-summary">
                <?php if ($stepPlural !== '') : ?>
                    <?php echo Text::sprintf('MOD_AJTUTORIAL_CUSTOM_TOGGLE_INDEX', htmlspecialchars($stepPlural, ENT_QUOTES, 'UTF-8')); ?>
                <?php else : ?>
                    <?php echo Text::_('MOD_AJTUTORIAL_TOGGLE_INDEX'); ?>
                <?php endif; ?>
            </summary>
            <ol class="aj-tut-list">
                <?php foreach ($steps as $idx => $step) :
                    $isCustom    = (($step['type'] ?? 'article') === 'custom');
                    $isCurrent   = (!$isCustom && $idx === $currentIndex);
                    $isCompleted = (!$isCustom && $currentIndex > 0 && $idx < $currentIndex);
                    $isExternal  = ($isCustom && !empty($step['external']));
                    $liClass     = 'aj-tut-item' . ($isCurrent ? ' is-current' : '') . ($isCompleted ? ' is-completed' : '');
                ?>
                    <li class="<?php echo $liClass; ?>">
                        <a class="aj-tut-step-link" href="<?php echo htmlspecialchars($step['url'], ENT_QUOTES, 'UTF-8'); ?>"<?php echo $isCurrent ? ' aria-current="step"' : ''; ?><?php echo $isExternal ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                            <span class="aj-tut-step-icon" aria-hidden="true">
                                <?php if ($isCustom) : ?>
                                    <i class="fa-solid <?php echo $isExternal ? 'fa-arrow-up-right-from-square' : 'fa-link'; ?>"></i>
                                <?php elseif ($isCompleted) : ?>
                                    <i class="fa-solid fa-circle-check"></i>
                                <?php elseif ($isCurrent) : ?>
                                    <i class="fa-solid fa-circle-play"></i>
                                <?php else : ?>
                                    <i class="fa-regular fa-circle"></i>
                                <?php endif; ?>
                            </span>
                            <span><?php echo htmlspecialchars($step['title'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </a>
                        <?php if ($showCatBadge && !empty($step['badge'])) : ?>
                            <span class="aj-tut-badge"><?php echo htmlspecialchars($step['badge'], ENT_QUOTES, 'UTF-8'); ?></span>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </details>
    <?php endif; ?>
</div>