<?php

declare(strict_types=1);

use TYPO3\CMS\Backend\Form\FormDataProvider\SiteResolving;
use TYPO3\CMS\Backend\Form\FormDataProvider\TcaCategory;
use TYPO3\CMS\Backend\Form\FormDataProvider\TcaSelectTreeItems;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Extbase\Utility\ExtensionUtility;
use WerkraumMedia\ThueCat\Controller\PlaceController;
use WerkraumMedia\ThueCat\Controller\TrailController;
use WerkraumMedia\ThueCat\Frontend\Cache\FrontendCacheRegistration;
use WerkraumMedia\ThueCat\Import\ImportCacheRegistration;
use WerkraumMedia\ThueCat\Routing\FilterRouteEnhancer;
use WerkraumMedia\ThueCat\Routing\PersistedAliasListMapper;
use WerkraumMedia\ThueCat\Typo3\FormDataProvider\AnchorStartingPoints;
use WerkraumMedia\ThueCat\Typo3\FormEngine\ReverseRelationElement;
use WerkraumMedia\ThueCat\Typo3\Hook\AddTitleForStaticUrlsDataHandlerHook;

defined('TYPO3') || die();

ImportCacheRegistration::register();
FrontendCacheRegistration::register();

(static function (string $extensionKey): void {
    ExtensionManagementUtility::addTypoScriptSetup(
        '@import "EXT:' . $extensionKey . '/Configuration/TypoScript/Default/Setup.typoscript"'
    );

    AddTitleForStaticUrlsDataHandlerHook::register();

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['routing']['enhancers']['ThueCatFilter'] = FilterRouteEnhancer::class;
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['routing']['aspects']['PersistedAliasListMapper'] = PersistedAliasListMapper::class;

    // Non-cacheable: the plugin's own caches serve the rendered result.
    ExtensionUtility::registerControllerActions(
        'ThueCat',
        'PlaceList',
        [PlaceController::class => ['filteredList']],
        [PlaceController::class => ['filteredList']]
    );
    ExtensionUtility::registerControllerActions(
        'ThueCat',
        'PlaceShow',
        [PlaceController::class => ['show']],
        []
    );
    ExtensionUtility::registerControllerActions(
        'ThueCat',
        'PlaceSearch',
        [PlaceController::class => ['searchForm']],
        [PlaceController::class => ['searchForm']]
    );
    ExtensionUtility::registerControllerActions(
        'ThueCat',
        'PlaceListSelected',
        [PlaceController::class => ['selectedList']],
        []
    );
    ExtensionUtility::registerControllerActions(
        'ThueCat',
        'TrailListSelected',
        [TrailController::class => ['selectedList']],
        []
    );
    ExtensionUtility::registerControllerActions(
        'ThueCat',
        'TrailShow',
        [TrailController::class => ['show']],
        []
    );

    // Both actions are USER_INT, so these never reach a cache identifier.
    // Excluding them waives only the cHash validation, which would otherwise 404
    // every filter and pagination URL; Extbase maps them into a typed demand and
    // filteredListAction re-forces locked filters.
    $GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'][] = '^tx_thuecat_placelist[demand]';
    $GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'][] = '^tx_thuecat_placelist[currentPage]';
    $GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'][] = '^tx_thuecat_placesearch[demand]';
    // The search word of both actions, outside the plugin namespace so list URLs stay readable.
    $GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'][] = 'q';

    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1793106237] = [
        'nodeName' => ReverseRelationElement::RENDER_TYPE,
        'priority' => 40,
        'class' => ReverseRelationElement::class,
    ];

    foreach (['tcaDatabaseRecord', 'flexFormSegment', 'tcaSelectTreeAjaxFieldData'] as $formDataGroup) {
        // Before the tree providers consume startingPoints; after the site is known.
        $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['formDataGroup'][$formDataGroup][AnchorStartingPoints::class] = [
            'depends' => [SiteResolving::class],
            'before' => [TcaSelectTreeItems::class, TcaCategory::class],
        ];
    }

    // Queued, never run in the request: a consumer on the command line works through the roots.
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['routing']['WerkraumMedia\\ThueCat\\Removal\\Message\\*'] = 'doctrine';
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['messenger']['routing']['WerkraumMedia\\ThueCat\\Import\\Job\\Message\\*'] = 'doctrine';
})('thuecat');
