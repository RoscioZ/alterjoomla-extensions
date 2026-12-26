<?php
/**
 * @package     AJ.Module
 * @subpackage  mod_ajtutorial
 * @copyright   (C) 2026 AJ. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace AJ\Module\Ajtutorial\Site\Dispatcher;

\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\Content\Site\Helper\RouteHelper;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\DatabaseInterface;
use Joomla\Database\DatabaseQuery;
use Joomla\Database\ParameterType;

class Dispatcher extends AbstractModuleDispatcher implements DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    protected function getLayoutData(): array|false
    {
        $data   = parent::getLayoutData();
        $params = $data['params'];
        $app    = $this->getApplication();
        $input  = $app->getInput();

        $option = $input->getCmd('option', '');
        $view   = $input->getCmd('view', '');

        if ((int) $params->get('only_articles', 0) === 1 && ($option !== 'com_content' || $view !== 'article')) {
            return false;
        }

        $wa = $app->getDocument()->getWebAssetManager();
        $wa->getRegistry()->addExtensionRegistryFile('mod_ajtutorial');
        if ($wa->assetExists('style', 'mod_ajtutorial.site')) {
            $wa->useStyle('mod_ajtutorial.site');
        } else {
            $wa->registerAndUseStyle('mod_ajtutorial.site', 'mod_ajtutorial/site.css');
        }

        $currentArticleId = 0;
        if ($option === 'com_content' && $view === 'article') {
            $currentArticleId = $input->getInt('id', 0);
        }

        $blocks = (array) $params->get('blocks', []);
        $steps  = $this->resolveSteps($blocks);

        $isAdmin = $app->getIdentity()->authorise('core.admin');
        if (empty($steps)) {
            $data['steps']             = [];
            $data['totalSteps']        = 0;
            $data['currentIndex']      = -1;
            $data['currentArticlePos'] = -1;
            $data['prevStep']          = null;
            $data['nextStep']          = null;
            $data['progressPercent']   = 0;
            $data['debugMessage']      = $isAdmin ? Text::_('MOD_AJTUTORIAL_DEBUG_EMPTY') : '';

            return $data;
        }

        $currentIndex = -1;
        if ($currentArticleId > 0) {
            foreach ($steps as $idx => $step) {
                if (($step['type'] ?? 'article') === 'article' && (int) $step['id'] === $currentArticleId) {
                    $currentIndex = $idx;
                    break;
                }
            }
        }

        $articleSteps = array_values(array_filter(
            $steps,
            static fn(array $step): bool => ($step['type'] ?? 'article') === 'article'
        ));
        $totalSteps = count($articleSteps);

        $currentArticlePos = -1;
        if ($currentArticleId > 0) {
            foreach ($articleSteps as $pos => $articleStep) {
                if ((int) $articleStep['id'] === $currentArticleId) {
                    $currentArticlePos = $pos;
                    break;
                }
            }
        }

        $prevStep = null;
        if ($currentIndex > 0) {
            for ($i = $currentIndex - 1; $i >= 0; $i--) {
                if (($steps[$i]['type'] ?? 'article') === 'article') {
                    $prevStep = $steps[$i];
                    break;
                }
            }
        }

        $nextStep   = null;
        $stepsCount = count($steps);
        if ($currentIndex >= 0 && $currentIndex < $stepsCount - 1) {
            for ($i = $currentIndex + 1; $i < $stepsCount; $i++) {
                if (($steps[$i]['type'] ?? 'article') === 'article') {
                    $nextStep = $steps[$i];
                    break;
                }
            }
        } elseif ($currentIndex === -1) {
            foreach ($steps as $step) {
                if (($step['type'] ?? 'article') === 'article') {
                    $nextStep = $step;
                    break;
                }
            }
        }

        $progressPercent = 0;
        if ($currentArticlePos >= 0 && $totalSteps > 0) {
            $progressPercent = (int) round((($currentArticlePos + 1) / $totalSteps) * 100);
        }

        $data['steps']             = $steps;
        $data['totalSteps']        = $totalSteps;
        $data['currentIndex']      = $currentIndex;
        $data['currentArticlePos'] = $currentArticlePos;
        $data['prevStep']          = $prevStep;
        $data['nextStep']          = $nextStep;
        $data['progressPercent']   = $progressPercent;
        $data['debugMessage']      = '';

        return $data;
    }
    private function resolveSteps(array $blocks): array
    {
        if (empty($blocks)) {
            return [];
        }

        $db          = $this->getDatabase();
        $user        = $this->getApplication()->getIdentity();
        $groups      = $user->getAuthorisedViewLevels();
        $isMultilang = Multilanguage::isEnabled();
        $currentLang = $this->getApplication()->getLanguage()->getTag();
        $nowDate     = Factory::getDate()->toSql();

        $singleArticleIds = [];
        foreach ($blocks as $block) {
            $block = (array) $block;
            if (($block['block_type'] ?? 'article') === 'article') {
                $aid = (int) ($block['article_id'] ?? 0);
                if ($aid > 0) {
                    $singleArticleIds[$aid] = $aid;
                }
            }
        }

        $articlesById = $this->fetchArticlesByIds($db, array_values($singleArticleIds), $groups, $isMultilang, $currentLang, $nowDate);

        $steps          = [];
        $seenArticleIds = [];

        foreach ($blocks as $block) {
            $block = (array) $block;
            $type  = $block['block_type'] ?? 'article';

            if ($type === 'article') {
                $aid = (int) ($block['article_id'] ?? 0);
                if ($aid <= 0 || isset($seenArticleIds[$aid]) || !isset($articlesById[$aid])) {
                    continue;
                }
                $article              = $articlesById[$aid];
                $seenArticleIds[$aid] = true;
                $title                = trim((string) ($block['custom_title'] ?? '')) ?: $article->title;
                $badge                = trim((string) ($block['module_label'] ?? '')) ?: $article->category_title;
                $slug                 = $article->alias ? ($article->id . ':' . $article->alias) : (string) $article->id;
                $catSlug              = $article->cat_alias ? ($article->catid . ':' . $article->cat_alias) : (string) $article->catid;
                $steps[]              = [
                    'type'     => 'article',
                    'id'       => (int) $article->id,
                    'title'    => $title,
                    'badge'    => $badge,
                    'url'      => Route::_(RouteHelper::getArticleRoute($slug, $catSlug, $article->language)),
                    'external' => false,
                ];
            } elseif ($type === 'category') {
                $catid = (int) ($block['catid'] ?? 0);
                if ($catid <= 0) {
                    continue;
                }
                $ordering = (string) ($block['cat_ordering'] ?? 'a.ordering ASC');
                $limit    = (int) ($block['cat_limit'] ?? 0);
                $catBadge = trim((string) ($block['cat_badge'] ?? ''));
                $articles = $this->fetchCategoryArticles($db, $catid, $ordering, $limit, $groups, $isMultilang, $currentLang, $nowDate);
                foreach ($articles as $article) {
                    $aid = (int) $article->id;
                    if (isset($seenArticleIds[$aid])) {
                        continue;
                    }
                    $seenArticleIds[$aid] = true;
                    $slug                 = $article->alias ? ($article->id . ':' . $article->alias) : (string) $article->id;
                    $catSlug              = $article->cat_alias ? ($article->catid . ':' . $article->cat_alias) : (string) $article->catid;
                    $steps[]              = [
                        'type'     => 'article',
                        'id'       => $aid,
                        'title'    => $article->title,
                        'badge'    => $catBadge ?: $article->category_title,
                        'url'      => Route::_(RouteHelper::getArticleRoute($slug, $catSlug, $article->language)),
                        'external' => false,
                    ];
                }
            } elseif ($type === 'custom') {
                $title = trim((string) ($block['link_title'] ?? ''));
                $url   = $this->sanitizeUrl((string) ($block['custom_url'] ?? ''));
                if ($title !== '' && $url !== '') {
                    $steps[] = [
                        'type'     => 'custom',
                        'id'       => 0,
                        'title'    => $title,
                        'badge'    => trim((string) ($block['module_label'] ?? '')),
                        'url'      => $url,
                        'external' => $this->isExternalUrl($url),
                    ];
                }
            }
        }

        return $steps;
    }

    private function getBaseArticleQuery(DatabaseInterface $db, array $groups, bool $isMultilang, string $currentLang, string $nowDate): DatabaseQuery
    {
        $query = $db->getQuery(true)
            ->select([
                $db->quoteName('a.id'),
                $db->quoteName('a.title'),
                $db->quoteName('a.alias'),
                $db->quoteName('a.catid'),
                $db->quoteName('a.language'),
                $db->quoteName('c.title', 'category_title'),
                $db->quoteName('c.alias', 'cat_alias'),
            ])
            ->from($db->quoteName('#__content', 'a'))
            ->join('INNER', $db->quoteName('#__categories', 'c') . ' ON ' . $db->quoteName('c.id') . ' = ' . $db->quoteName('a.catid'))
            ->where($db->quoteName('a.state') . ' = 1')
            ->where($db->quoteName('c.published') . ' = 1')
            ->whereIn($db->quoteName('a.access'), $groups)
            ->whereIn($db->quoteName('c.access'), $groups)
            ->where('(' . $db->quoteName('a.publish_up') . ' IS NULL OR ' . $db->quoteName('a.publish_up') . ' <= :nowUp)')
            ->where('(' . $db->quoteName('a.publish_down') . ' IS NULL OR ' . $db->quoteName('a.publish_down') . ' >= :nowDown)')
            ->bind(':nowUp', $nowDate, ParameterType::STRING)
            ->bind(':nowDown', $nowDate, ParameterType::STRING);

        if ($isMultilang) {
            $query->whereIn($db->quoteName('a.language'), [$currentLang, '*'], ParameterType::STRING)
                ->whereIn($db->quoteName('c.language'), [$currentLang, '*'], ParameterType::STRING);
        }

        return $query;
    }

    private function fetchArticlesByIds(DatabaseInterface $db, array $ids, array $groups, bool $isMultilang, string $currentLang, string $nowDate): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn(int $id): bool => $id > 0
        )));

        if (empty($ids)) {
            return [];
        }

        $query = $this->getBaseArticleQuery($db, $groups, $isMultilang, $currentLang, $nowDate)
            ->whereIn($db->quoteName('a.id'), $ids);

        $db->setQuery($query);
        $rows = $db->loadObjectList() ?: [];

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int) $row->id] = $row;
        }

        return $indexed;
    }

    private function fetchCategoryArticles(DatabaseInterface $db, int $catid, string $ordering, int $limit, array $groups, bool $isMultilang, string $currentLang, string $nowDate): array
    {
        $allowedOrders = [
            'a.ordering ASC'   => ['a.ordering', 'ASC'],
            'a.created ASC'    => ['a.created', 'ASC'],
            'a.created DESC'   => ['a.created', 'DESC'],
            'a.publish_up ASC' => ['a.publish_up', 'ASC'],
            'a.title ASC'      => ['a.title', 'ASC'],
        ];
        [$orderCol, $orderDir] = $allowedOrders[$ordering] ?? ['a.ordering', 'ASC'];

        $query = $this->getBaseArticleQuery($db, $groups, $isMultilang, $currentLang, $nowDate)
            ->where($db->quoteName('a.catid') . ' = :catid')
            ->order($db->quoteName($orderCol) . ' ' . $orderDir)
            ->bind(':catid', $catid, ParameterType::INTEGER);

        $db->setQuery($query, 0, $limit > 0 ? $limit : 0);

        return $db->loadObjectList() ?: [];
    }

    private function sanitizeUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }

        if (str_starts_with($url, '//')) {
            if (str_starts_with($url, '///')) {
                return '';
            }
            $host = parse_url('https:' . $url, PHP_URL_HOST);

            return is_string($host) && $host !== '' ? $url : '';
        }

        if (str_starts_with($url, '/')) {
            return $url;
        }

        $parts  = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host   = (string) ($parts['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            return '';
        }

        return $url;
    }

    private function isExternalUrl(string $url): bool
    {
        if (str_starts_with($url, '//')) {
            $host        = parse_url('https:' . $url, PHP_URL_HOST);
            $currentHost = Uri::getInstance()->getHost();

            if (!is_string($host) || $host === '') {
                return false;
            }

            if ($currentHost === '') {
                return true;
            }

            return strcasecmp($host, $currentHost) !== 0;
        }

        return !Uri::isInternal($url);
    }
}