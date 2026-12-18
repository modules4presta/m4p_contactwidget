<?php

/**
 * m4p_contactwidget
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

/**
 * Places on the page and the button position per screen width: the hooks of the places and displayM4pContact,
 * their defaults (only the floating button on), the old distance from the bottom on phones moved into the position
 * of the first width, and the product of a request sent from a product page.
 */
function upgrade_module_3_7_0(M4p_ContactWidget $module): bool
{
    $table = _DB_PREFIX_ . M4p_ContactWidget::TABLE;
    $hasColumn = (bool) Db::getInstance()->executeS('SHOW COLUMNS FROM `' . $table . '` LIKE \'id_product\'');
    if (!$hasColumn && !Db::getInstance()->execute('ALTER TABLE `' . $table . '` ADD `id_product` INT UNSIGNED NULL DEFAULT NULL AFTER `page_url`')) {
        return false;
    }

    $offsetPx = (int) Configuration::get(M4p_ContactWidget::CFG_OFFSET_MOBILE);
    if ($offsetPx > 0) {
        M4pContactPositions::migrateOffsetMobile($offsetPx);
    }
    Configuration::deleteByName(M4p_ContactWidget::CFG_OFFSET_MOBILE);

    $module->applyDefaults();

    return $module->registerHooks();
}
