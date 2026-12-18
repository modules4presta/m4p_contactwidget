<?php

/**
 * m4p_contactwidget
 *
 * @author    Modules4Presta <contact@modules4presta.io>
 * @copyright 2026 Nice Code sp. z o.o. (Modules4Presta)
 * @license   https://opensource.org/licenses/MIT MIT License
 */

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/M4pContactSchedule.php';
require_once __DIR__ . '/classes/M4pContactPositions.php';

use PrestaShop\PrestaShop\Core\Module\WidgetInterface;

/**
 * Floating contact widget in the corner of the shop: a labelled button with the desk's open/closed status,
 * a panel with phone, e-mail and opening hours from the back office, plus a "we will call you back" form
 * (phone or e-mail with consent) stored in its own table. The same panel opens from blocks placed on the page
 * (product page, cart, footer…), from {widget name='m4p_contactwidget'} and from the displayM4pContact hook.
 */
class M4p_ContactWidget extends Module implements WidgetInterface
{
    public const TABLE = 'm4p_contact_request';
    public const ADMIN_CONTROLLER = 'AdminM4pContactRequests';
    public const CFG_PRIVACY_CMS_ID = 'M4P_CONTACTWIDGET_PRIVACY_CMS_ID';
    public const CFG_NOTIFY_EMAIL = 'M4P_CONTACTWIDGET_NOTIFY_EMAIL';
    public const CFG_RETENTION_DAYS = 'M4P_CONTACTWIDGET_RETENTION_DAYS';
    public const CFG_LAST_PURGE = 'M4P_CONTACTWIDGET_LAST_PURGE';
    public const CFG_PHONE = 'M4P_CONTACTWIDGET_PHONE';
    public const CFG_EMAIL = 'M4P_CONTACTWIDGET_EMAIL';
    public const CFG_MODULE_CSS = 'M4P_CONTACTWIDGET_MODULE_CSS';
    /** Per-language texts. */
    public const CFG_TITLE = 'M4P_CONTACTWIDGET_TITLE';
    public const CFG_INTRO = 'M4P_CONTACTWIDGET_INTRO';
    public const CFG_HOURS = 'M4P_CONTACTWIDGET_HOURS';
    public const CFG_BUBBLE = 'M4P_CONTACTWIDGET_BUBBLE';
    public const CFG_LABEL = 'M4P_CONTACTWIDGET_LABEL';
    public const CFG_CALLBACK_OPEN = 'M4P_CONTACTWIDGET_CALLBACK_OPEN';
    public const CFG_CALLBACK_CLOSED = 'M4P_CONTACTWIDGET_CALLBACK_CLOSED';
    /** Opening hours: JSON of ISO weekday => [from, to], and dated exceptions, one per line. */
    public const CFG_SCHEDULE = 'M4P_CONTACTWIDGET_SCHEDULE';
    /** The sales department in m4p_core; when filled in it replaces the widget's own phone and weekly hours. */
    public const CORE_PHONE = 'M4P_CORE_SALES_PHONE';
    public const CORE_SCHEDULE = 'M4P_CORE_SALES_HOURS';
    public const CFG_EXCEPTIONS = 'M4P_CONTACTWIDGET_EXCEPTIONS';
    /** Former extra distance from the bottom on phones, in px; moved into the positions per width in 3.7.0. */
    public const CFG_OFFSET_MOBILE = 'M4P_CONTACTWIDGET_OFFSET_MOBILE';
    /** JSON of place key => {on, style}: the floating button and the blocks on the page. */
    public const CFG_PLACES = 'M4P_CONTACTWIDGET_PLACES';
    /** Per-language label of the button in the blocks on the page that opens the form. */
    public const CFG_INLINE_BUTTON = 'M4P_CONTACTWIDGET_INLINE_BUTTON';
    /** Hook themes and CMS content can call to place a block. */
    public const HOOK_CONTACT = 'displayM4pContact';
    /** CSS selectors of page elements the button steps aside for while it would cover them. */
    public const CFG_AVOID = 'M4P_CONTACTWIDGET_AVOID';
    /** Channel switches: the phone and e-mail rows, and the two options of the call-back form. */
    public const CFG_SHOW_PHONE = 'M4P_CONTACTWIDGET_SHOW_PHONE';
    /** Next to the button label: open now / opens at, with the status dot. */
    public const CFG_FAB_STATUS = 'M4P_CONTACTWIDGET_FAB_STATUS';
    public const CFG_SHOW_EMAIL = 'M4P_CONTACTWIDGET_SHOW_EMAIL';
    public const CFG_FORM_PHONE = 'M4P_CONTACTWIDGET_FORM_PHONE';
    public const CFG_FORM_EMAIL = 'M4P_CONTACTWIDGET_FORM_EMAIL';
    /** Comma-separated keys of PAGE_GROUPS the widget is hidden on. */
    public const CFG_HIDDEN_PAGES = 'M4P_CONTACTWIDGET_HIDDEN_PAGES';
    /** Per-language form texts and the privacy link address used instead of the CMS page. */
    public const CFG_FORM_TITLE_PHONE = 'M4P_CONTACTWIDGET_FORM_TITLE_PHONE';
    public const CFG_FORM_TITLE_EMAIL = 'M4P_CONTACTWIDGET_FORM_TITLE_EMAIL';
    public const CFG_SUBMIT_PHONE = 'M4P_CONTACTWIDGET_SUBMIT_PHONE';
    public const CFG_SUBMIT_EMAIL = 'M4P_CONTACTWIDGET_SUBMIT_EMAIL';
    public const CFG_CONSENT = 'M4P_CONTACTWIDGET_CONSENT';
    public const CFG_PRIVACY_LABEL = 'M4P_CONTACTWIDGET_PRIVACY_LABEL';
    public const CFG_PRIVACY_URL = 'M4P_CONTACTWIDGET_PRIVACY_URL';
    public const CFG_SUCCESS = 'M4P_CONTACTWIDGET_SUCCESS';

    /** Name of the cookie entry holding the per-visitor form secret. */
    public const COOKIE_NONCE = 'm4p_contact_nonce';

    private const CFG_KEYS = [
        self::CFG_PRIVACY_CMS_ID,
        self::CFG_NOTIFY_EMAIL,
        self::CFG_RETENTION_DAYS,
        self::CFG_LAST_PURGE,
        self::CFG_PHONE,
        self::CFG_EMAIL,
        self::CFG_MODULE_CSS,
        self::CFG_TITLE,
        self::CFG_INTRO,
        self::CFG_HOURS,
        self::CFG_BUBBLE,
        self::CFG_LABEL,
        self::CFG_CALLBACK_OPEN,
        self::CFG_CALLBACK_CLOSED,
        self::CFG_SCHEDULE,
        self::CFG_EXCEPTIONS,
        self::CFG_OFFSET_MOBILE,
        self::CFG_PLACES,
        self::CFG_INLINE_BUTTON,
        M4pContactPositions::CFG_WIDTHS,
        M4pContactPositions::CFG_POSITIONS,
        self::CFG_AVOID,
        self::CFG_SHOW_PHONE,
        self::CFG_FAB_STATUS,
        self::CFG_SHOW_EMAIL,
        self::CFG_FORM_PHONE,
        self::CFG_FORM_EMAIL,
        self::CFG_HIDDEN_PAGES,
        self::CFG_FORM_TITLE_PHONE,
        self::CFG_FORM_TITLE_EMAIL,
        self::CFG_SUBMIT_PHONE,
        self::CFG_SUBMIT_EMAIL,
        self::CFG_CONSENT,
        self::CFG_PRIVACY_LABEL,
        self::CFG_PRIVACY_URL,
        self::CFG_SUCCESS,
    ];

    private const LANG_KEYS = [
        self::CFG_TITLE,
        self::CFG_INTRO,
        self::CFG_HOURS,
        self::CFG_BUBBLE,
        self::CFG_LABEL,
        self::CFG_CALLBACK_OPEN,
        self::CFG_CALLBACK_CLOSED,
        self::CFG_FORM_TITLE_PHONE,
        self::CFG_FORM_TITLE_EMAIL,
        self::CFG_SUBMIT_PHONE,
        self::CFG_SUBMIT_EMAIL,
        self::CFG_CONSENT,
        self::CFG_PRIVACY_LABEL,
        self::CFG_PRIVACY_URL,
        self::CFG_SUCCESS,
        self::CFG_INLINE_BUTTON,
    ];

    private const SWITCH_KEYS = [
        self::CFG_SHOW_PHONE,
        self::CFG_FAB_STATUS,
        self::CFG_SHOW_EMAIL,
        self::CFG_FORM_PHONE,
        self::CFG_FORM_EMAIL,
    ];

    /** Places of the widget: the floating button, and the hook of each block on the page. */
    private const PLACES = [
        'floating' => '',
        'product_buy' => 'displayProductAdditionalInfo',
        'product_help' => 'displayProductHelpBox',
        'cart' => 'displayShoppingCartFooter',
        'account' => 'displayCustomerAccount',
        'not_found' => 'displayNotFound',
        'footer' => 'displayFooterBefore',
        'banner' => 'displayBanner',
    ];

    private const STYLES = ['button', 'line', 'card'];

    private const DEFAULT_STYLES = [
        'product_buy' => 'line',
        'product_help' => 'card',
        'cart' => 'line',
        'account' => 'card',
        'not_found' => 'card',
        'footer' => 'line',
        'banner' => 'line',
    ];

    /** @var array<string, mixed>|null|false the panel data of this request; false until computed */
    private $view = false;

    /** Set once a block on the page has been drawn, so the panel it opens is drawn at the end of the page. */
    private $blockRendered = false;

    /** Blocks drawn in this request, for their element ids. */
    private $blockCount = 0;

    /** Rows kept per shop unless the setting says otherwise. */
    private const DEFAULT_RETENTION_DAYS = 365;

    /** At most one purge per shop in this many seconds. */
    private const PURGE_INTERVAL = 86400;

    /** Page types offered in the settings, by the php_self of their controllers; 'other' takes the rest. */
    private const PAGE_GROUPS = [
        'index' => ['index'],
        'category' => ['category'],
        'product' => ['product'],
        'cms' => ['cms'],
        'search' => ['search'],
        'brands' => ['manufacturer', 'supplier'],
        'listings' => ['best-sales', 'new-products', 'prices-drop'],
        'contact' => ['contact', 'stores'],
        'cart' => ['cart'],
        'order' => ['order'],
        'order_confirmation' => ['order-confirmation'],
        'login' => ['authentication', 'registration', 'password'],
        'account' => ['my-account', 'identity', 'address', 'addresses', 'history', 'order-detail', 'order-follow', 'order-slip', 'discount', 'guest-tracking'],
        'other' => [],
    ];

    /** The cart and the checkout have their own help line. */
    private const DEFAULT_HIDDEN_PAGES = 'cart,order,order_confirmation';

    private const ICONS = ['phone', 'envelope', 'clock', 'xmark', 'paper-plane', 'circle-check', 'circle-alert', 'chevron-right'];

    public function __construct()
    {
        $this->name = 'm4p_contactwidget';
        $this->tab = 'front_office_features';
        $this->version = '3.7.0';
        $this->author = 'Modules4Presta';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '1.7.6.0', 'max' => _PS_VERSION_];

        parent::__construct();

        $this->displayName = $this->trans('Contact widget', [], 'Modules.M4pcontactwidget.Admin');
        $this->description = $this->trans('A floating button in the corner of the shop with the phone, e-mail, opening hours and a "we will call you back" form.', [], 'Modules.M4pcontactwidget.Admin');
        $this->confirmUninstall = $this->trans('Remove the module? The submissions collected so far are deleted with it.', [], 'Modules.M4pcontactwidget.Admin');
    }

    public function install(): bool
    {
        // Best guess for the privacy policy page, so the consent link works out of the box.
        $guessedCmsId = (int) Db::getInstance()->getValue(
            'SELECT c.id_cms FROM `' . _DB_PREFIX_ . 'cms` c
             JOIN `' . _DB_PREFIX_ . 'cms_lang` cl ON cl.id_cms = c.id_cms
             WHERE c.active = 1 AND (cl.link_rewrite LIKE \'%polityka-prywatnosci%\' OR cl.link_rewrite LIKE \'%privacy%\')'
        );

        Configuration::updateValue(self::CFG_PRIVACY_CMS_ID, $guessedCmsId);
        Configuration::updateValue(self::CFG_NOTIFY_EMAIL, Configuration::get('PS_SHOP_EMAIL'));
        $this->applyDefaults();

        return parent::install()
            && $this->installDb()
            && $this->installTab()
            && $this->registerHooks();
    }

    public function uninstall(): bool
    {
        Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE . '`');

        foreach (self::CFG_KEYS as $key) {
            Configuration::deleteByName($key);
        }

        return $this->uninstallTab() && parent::uninstall();
    }

    public function registerHooks(): bool
    {
        return $this->registerHook('displayBeforeBodyClosingTag')
            && $this->registerHook('actionFrontControllerSetMedia')
            && $this->registerHook('actionExportGDPRData')
            && $this->registerHook('actionDeleteGDPRCustomer')
            && $this->registerHook('actionObjectShopDeleteAfter')
            && $this->registerHook(array_values(array_filter(self::PLACES)))
            && $this->registerHook(self::HOOK_CONTACT);
    }

    /**
     * Customers > Contact widget requests.
     */
    public function installTab(): bool
    {
        if (Tab::getIdFromClassName(self::ADMIN_CONTROLLER)) {
            return true;
        }

        $tab = new Tab();
        $tab->class_name = self::ADMIN_CONTROLLER;
        $tab->module = $this->name;
        $tab->id_parent = (int) Tab::getIdFromClassName('AdminParentCustomer');
        $tab->active = true;
        foreach (Language::getLanguages(false) as $language) {
            $tab->name[(int) $language['id_lang']] = $this->trans('Contact widget requests', [], 'Modules.M4pcontactwidget.Admin', $language['locale']);
        }

        return (bool) $tab->add();
    }

    private function uninstallTab(): bool
    {
        $idTab = (int) Tab::getIdFromClassName(self::ADMIN_CONTROLLER);

        return !$idTab || (new Tab($idTab))->delete();
    }

    /**
     * Writes the settings that are not stored yet: contact data from the shop settings, the retention
     * period and default texts in every language. Used on install and upgrade; saved values stay.
     */
    public function applyDefaults(): void
    {
        $plain = [
            self::CFG_PHONE => (string) Configuration::get('PS_SHOP_PHONE'),
            self::CFG_EMAIL => (string) Configuration::get('PS_SHOP_EMAIL'),
            self::CFG_MODULE_CSS => 1,
            self::CFG_RETENTION_DAYS => self::DEFAULT_RETENTION_DAYS,
            self::CFG_SCHEDULE => '',
            self::CFG_EXCEPTIONS => '',
            self::CFG_AVOID => '',
            self::CFG_PLACES => (string) json_encode(self::defaultPlaces()),
            self::CFG_SHOW_PHONE => 1,
            self::CFG_FAB_STATUS => 1,
            self::CFG_SHOW_EMAIL => 1,
            self::CFG_FORM_PHONE => 1,
            self::CFG_FORM_EMAIL => 1,
            self::CFG_HIDDEN_PAGES => self::DEFAULT_HIDDEN_PAGES,
        ];
        foreach ($plain as $key => $value) {
            if (!Configuration::hasKey($key)) {
                Configuration::updateValue($key, $value);
            }
        }

        $texts = array_fill_keys(self::LANG_KEYS, []);
        foreach (Language::getLanguages(false) as $language) {
            $id = (int) $language['id_lang'];
            $locale = (string) $language['locale'];
            $texts[self::CFG_TITLE][$id] = $this->trans('Need help?', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_INTRO][$id] = $this->trans('Call or write to us, or leave your number and we will call you back.', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_HOURS][$id] = '';
            $texts[self::CFG_BUBBLE][$id] = $this->trans('Have a question? We are happy to help.', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_LABEL][$id] = $this->trans('Contact', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_CALLBACK_OPEN][$id] = $this->trans('We call back during the opening hours of the desk.', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_CALLBACK_CLOSED][$id] = $this->trans('We will call you back as soon as we open.', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_FORM_TITLE_PHONE][$id] = $this->trans('We will call you back', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_FORM_TITLE_EMAIL][$id] = $this->trans('We will write back to you', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_SUBMIT_PHONE][$id] = $this->trans('Call me back', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_SUBMIT_EMAIL][$id] = $this->trans('Send', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_CONSENT][$id] = $this->trans('I agree to the processing of my personal data in order to be contacted.', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_PRIVACY_LABEL][$id] = $this->trans('Privacy policy', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_PRIVACY_URL][$id] = '';
            $texts[self::CFG_SUCCESS][$id] = $this->trans('Thank you, we will contact you as soon as possible.', [], 'Modules.M4pcontactwidget.Shop', $locale);
            $texts[self::CFG_INLINE_BUTTON][$id] = $this->trans('Leave your number', [], 'Modules.M4pcontactwidget.Shop', $locale);
        }
        $idLangDefault = (int) Configuration::get('PS_LANG_DEFAULT');
        foreach ($texts as $key => $values) {
            if (!Configuration::hasKey($key, $idLangDefault)) {
                Configuration::updateValue($key, $values);
            }
        }
    }

    public function installDb(): bool
    {
        // ip_date carries the per-address rate check and shop_date both the back-office list and the
        // retention purge, which run on every submission and would otherwise scan the whole table.
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE . '` (
            `id_m4p_contact_request` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `channel` ENUM(\'phone\',\'email\') NOT NULL,
            `contact_value` VARCHAR(191) NOT NULL,
            `consent` TINYINT(1) NOT NULL DEFAULT 0,
            `id_shop` INT UNSIGNED NOT NULL DEFAULT 1,
            `ip_address` VARCHAR(45) NOT NULL DEFAULT \'\',
            `page_url` VARCHAR(512) NOT NULL DEFAULT \'\',
            `id_product` INT UNSIGNED NULL DEFAULT NULL,
            `date_add` DATETIME NOT NULL,
            PRIMARY KEY (`id_m4p_contact_request`),
            KEY `ip_date` (`ip_address`, `date_add`),
            KEY `shop_date` (`id_shop`, `date_add`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4';

        return Db::getInstance()->execute($sql);
    }

    /**
     * The secret behind the form token, kept in the visitor's cookie. Issued by the submit controller
     * when the panel asks for a token, so the page markup stays the same for every visitor.
     */
    public static function issueNonce(Cookie $cookie): void
    {
        if ((string) $cookie->{self::COOKIE_NONCE} !== '') {
            return;
        }

        $cookie->{self::COOKIE_NONCE} = Tools::passwdGen(32, 'ALPHANUMERIC');
        $cookie->write();
    }

    /**
     * Token the form carries: tied to the visitor's own cookie, so it is neither guessable nor reusable
     * from another browser.
     */
    public static function formToken(Cookie $cookie): string
    {
        $nonce = (string) $cookie->{self::COOKIE_NONCE};

        return $nonce === '' ? '' : Tools::hash($nonce . 'm4p_contactwidget');
    }

    /**
     * The floating button: switched on in the places and not hidden on this type of page.
     */
    private function floatingShownHere(): bool
    {
        if (!$this->places()['floating']['on']) {
            return false;
        }
        $page = (string) ($this->context->controller->php_self ?? '');
        $group = 'other';
        foreach (self::PAGE_GROUPS as $key => $pages) {
            if (in_array($page, $pages, true)) {
                $group = $key;
                break;
            }
        }

        return !in_array($group, $this->hiddenPages(), true);
    }

    /**
     * @return array<string, array{on: int, style: string}>
     */
    private static function defaultPlaces(): array
    {
        $places = ['floating' => ['on' => 1, 'style' => 'button']];
        foreach (self::DEFAULT_STYLES as $place => $style) {
            $places[$place] = ['on' => 0, 'style' => $style];
        }

        return $places;
    }

    /**
     * @return array<string, array{on: int, style: string}>
     */
    private function places(): array
    {
        $places = self::defaultPlaces();
        $stored = json_decode((string) Configuration::get(self::CFG_PLACES), true);
        if (!is_array($stored)) {
            return $places;
        }
        foreach ($places as $place => $default) {
            $row = $stored[$place] ?? null;
            if (!is_array($row)) {
                continue;
            }
            $places[$place] = [
                'on' => (int) !empty($row['on']),
                'style' => in_array($row['style'] ?? '', self::STYLES, true) ? (string) $row['style'] : $default['style'],
            ];
        }

        return $places;
    }

    private function anyBlockOn(): bool
    {
        foreach ($this->places() as $place => $settings) {
            if ($place !== 'floating' && $settings['on']) {
                return true;
            }
        }

        return false;
    }

    private function placeOfHook(string $hookName): ?string
    {
        foreach (self::PLACES as $place => $hook) {
            if ($hook !== '' && strcasecmp($hook, $hookName) === 0) {
                return $place;
            }
        }

        return null;
    }

    /**
     * @return string[]
     */
    private function hiddenPages(): array
    {
        $value = Configuration::get(self::CFG_HIDDEN_PAGES);
        if ($value === false) {
            $value = self::DEFAULT_HIDDEN_PAGES;
        }

        return array_values(array_intersect(explode(',', (string) $value), array_keys(self::PAGE_GROUPS)));
    }

    /**
     * Form options switched on, in display order.
     *
     * @return string[]
     */
    public static function formChannels(): array
    {
        $channels = [];
        if ((int) Configuration::get(self::CFG_FORM_PHONE)) {
            $channels[] = 'phone';
        }
        if ((int) Configuration::get(self::CFG_FORM_EMAIL)) {
            $channels[] = 'email';
        }

        return $channels;
    }

    private function privacyUrl(int $idLang): string
    {
        $url = trim((string) Configuration::get(self::CFG_PRIVACY_URL, $idLang));
        if ($url !== '') {
            return $url;
        }
        $idCms = (int) Configuration::get(self::CFG_PRIVACY_CMS_ID);

        return $idCms > 0 ? $this->context->link->getCMSLink($idCms) : '';
    }

    /**
     * The assets load wherever the floating button shows or any block on the page is switched on; the positions of
     * the button per screen width come in a stylesheet generated from the settings, after widget.css.
     */
    public function hookActionFrontControllerSetMedia(): void
    {
        $floating = $this->floatingShownHere();
        if (!$floating && !$this->anyBlockOn()) {
            return;
        }

        if (Configuration::get(self::CFG_MODULE_CSS)) {
            $this->context->controller->registerStylesheet(
                'm4p-contactwidget',
                'modules/' . $this->name . '/views/css/widget.css',
                ['media' => 'all', 'priority' => 1000, 'version' => (string) filemtime(__DIR__ . '/views/css/widget.css')]
            );
            $positions = $floating ? M4pContactPositions::stylesheet($this->name, __DIR__, (int) $this->context->shop->id) : null;
            if ($positions !== null) {
                $this->context->controller->registerStylesheet(
                    'm4p-contactwidget-positions',
                    $positions,
                    ['media' => 'all', 'priority' => 1001, 'version' => (string) filemtime(_PS_ROOT_DIR_ . '/' . $positions)]
                );
            }
        }
        $this->context->controller->registerJavascript(
            'm4p-contactwidget',
            'modules/' . $this->name . '/views/js/widget.js',
            ['position' => 'bottom', 'priority' => 200, 'version' => (string) filemtime(__DIR__ . '/views/js/widget.js')]
        );
    }

    /**
     * The markup is the same for every visitor (the form token is fetched when the panel opens), so
     * full-page caches can keep it.
     */
    public static function phone(): string
    {
        $core = Module::isEnabled('m4p_core') ? trim((string) Configuration::get(self::CORE_PHONE)) : '';

        return $core !== '' ? $core : trim((string) Configuration::get(self::CFG_PHONE));
    }

    public static function scheduleJson(): string
    {
        $core = Module::isEnabled('m4p_core') ? trim((string) Configuration::get(self::CORE_SCHEDULE)) : '';

        return $core !== '' ? $core : (string) Configuration::get(self::CFG_SCHEDULE);
    }

    /**
     * The floating button with the panel, or the panel alone when only blocks on the page open it.
     */
    public function hookDisplayBeforeBodyClosingTag(): string
    {
        $floating = $this->floatingShownHere();
        if (!$floating && !$this->blockRendered) {
            return '';
        }
        $view = $this->view();
        if ($view === null) {
            return '';
        }

        $controller = $this->context->controller;
        $this->context->smarty->assign('m4p_contact', $view + [
            'fab' => $floating,
            'id_product' => $controller instanceof ProductController ? (int) Tools::getValue('id_product') : 0,
        ]);

        return $this->display(__FILE__, 'views/templates/hook/widget.tpl');
    }

    /**
     * A block on the page: on the hook of a place switched on in the settings, on displayM4pContact, or from
     * {widget name='m4p_contactwidget' style='card'} (style: button, line or card).
     *
     * @param string|null $hookName
     * @param array<string, mixed> $configuration
     */
    public function renderWidget($hookName, array $configuration)
    {
        $variables = $this->getWidgetVariables($hookName, $configuration);
        if ($variables === []) {
            return '';
        }
        $this->blockRendered = true;
        $this->context->smarty->assign($variables);

        return $this->display(__FILE__, 'views/templates/hook/place.tpl');
    }

    /**
     * @param string|null $hookName
     * @param array<string, mixed> $configuration
     *
     * @return array<string, mixed> empty when nothing is drawn here
     */
    public function getWidgetVariables($hookName, array $configuration)
    {
        $place = $this->placeOfHook((string) $hookName);
        if ($place !== null) {
            $settings = $this->places()[$place];
            if (!$settings['on']) {
                return [];
            }
            $style = $settings['style'];
        } else {
            $place = strcasecmp((string) $hookName, self::HOOK_CONTACT) === 0 ? 'hook' : 'widget';
            $style = in_array($configuration['style'] ?? '', self::STYLES, true) ? (string) $configuration['style'] : 'card';
        }
        $view = $this->view();
        if ($view === null) {
            return [];
        }

        ++$this->blockCount;

        return ['m4p_contact' => $view, 'm4p_contact_place' => ['place' => $place, 'style' => $style, 'id' => 'm4p-contact-block-' . $this->blockCount]];
    }

    /**
     * Data of the panel and of the blocks, the same for every visitor (the form token is fetched when the panel
     * opens), so full-page caches can keep it; null when there is nothing to show.
     *
     * @return array<string, mixed>|null
     */
    private function view(): ?array
    {
        if ($this->view !== false) {
            return $this->view;
        }

        $idLang = (int) $this->context->language->id;
        $phone = (int) Configuration::get(self::CFG_SHOW_PHONE) ? self::phone() : '';
        $email = (int) Configuration::get(self::CFG_SHOW_EMAIL) ? trim((string) Configuration::get(self::CFG_EMAIL)) : '';
        $hours = (string) Configuration::get(self::CFG_HOURS, $idLang);
        $formChannels = self::formChannels();

        $schedule = M4pContactSchedule::fromConfiguration();
        if ($phone === '' && !Validate::isEmail($email) && !$formChannels && !$schedule->isConfigured() && $hours === '') {
            $this->view = null;

            return null;
        }
        $now = new DateTimeImmutable('now', $schedule->timezone());
        $label = (string) Configuration::get(self::CFG_LABEL, $idLang) ?: $this->trans('Contact', [], 'Modules.M4pcontactwidget.Shop');
        $inlineButton = trim((string) Configuration::get(self::CFG_INLINE_BUTTON, $idLang));

        $this->view = [
            'label' => $label,
            'inline_button' => $formChannels && $inlineButton !== '' ? $inlineButton : $label,
            'callback_open' => (string) Configuration::get(self::CFG_CALLBACK_OPEN, $idLang),
            'callback_closed' => (string) Configuration::get(self::CFG_CALLBACK_CLOSED, $idLang),
            'avoid' => (string) Configuration::get(self::CFG_AVOID),
            'schedule' => $schedule->isConfigured() ? $this->scheduleView($schedule, $now) : null,
            'fab_status' => (bool) Configuration::get(self::CFG_FAB_STATUS),
            'title' => (string) Configuration::get(self::CFG_TITLE, $idLang),
            'intro' => (string) Configuration::get(self::CFG_INTRO, $idLang),
            'hours' => $hours,
            'bubble' => (string) Configuration::get(self::CFG_BUBBLE, $idLang),
            'phone' => $phone,
            'phone_href' => preg_replace('/[^0-9+]/', '', $phone),
            'email' => Validate::isEmail($email) ? $email : '',
            'form_channels' => $formChannels,
            'form_title_phone' => (string) Configuration::get(self::CFG_FORM_TITLE_PHONE, $idLang),
            'form_title_email' => (string) Configuration::get(self::CFG_FORM_TITLE_EMAIL, $idLang),
            'submit_phone' => (string) Configuration::get(self::CFG_SUBMIT_PHONE, $idLang),
            'submit_email' => (string) Configuration::get(self::CFG_SUBMIT_EMAIL, $idLang),
            'consent' => (string) Configuration::get(self::CFG_CONSENT, $idLang),
            'privacy_label' => (string) Configuration::get(self::CFG_PRIVACY_LABEL, $idLang),
            'privacy_url' => $this->privacyUrl($idLang),
            'submit_url' => $this->context->link->getModuleLink($this->name, 'submit', [], true),
            'icons' => $this->getIcons(),
        ];

        return $this->view;
    }

    /**
     * Lucide icons (ISC licence) shipped in views/img, inlined as decorative SVG.
     *
     * @return array<string, string>
     */
    private function getIcons(): array
    {
        $icons = [];
        foreach (self::ICONS as $name) {
            $icons[$name] = str_replace(
                '<svg ',
                '<svg class="m4p-contact-widget__svg" aria-hidden="true" focusable="false" ',
                (string) Tools::file_get_contents(__DIR__ . '/views/img/' . $name . '.svg')
            );
        }

        return $icons;
    }

    /**
     * Status for the first render, the opening periods the script keeps the status current with, the weekly
     * hours grouped into rows and the upcoming exceptions.
     *
     * @return array<string, mixed>
     */
    private function scheduleView(M4pContactSchedule $schedule, DateTimeImmutable $now): array
    {
        $timezone = $schedule->timezone();
        $periods = [];
        foreach ($schedule->periods($now) as $period) {
            $day = new DateTimeImmutable($period['date'], $timezone);
            $periods[] = $period + [
                'day' => $this->shortDay((int) $day->format('N')) . ' ' . $day->format('j.m'),
                'from' => (new DateTimeImmutable('@' . $period['start']))->setTimezone($timezone)->format('G:i'),
                'to' => (new DateTimeImmutable('@' . $period['end']))->setTimezone($timezone)->format('G:i'),
            ];
        }

        $labels = $this->statusLabels();
        $today = $now->format('Y-m-d');
        $tomorrow = $now->modify('+1 day')->format('Y-m-d');
        $status = ['open' => false, 'button' => '', 'badge' => $labels['closed']];
        foreach ($periods as $period) {
            if ($now->getTimestamp() >= $period['end']) {
                continue;
            }
            if ($now->getTimestamp() >= $period['start']) {
                $status = ['open' => true, 'button' => str_replace('%time%', $period['to'], $labels['button_open']), 'badge' => str_replace('%time%', $period['to'], $labels['badge_open'])];
                break;
            }
            $when = $period['date'] === $today ? 'today' : ($period['date'] === $tomorrow ? 'tomorrow' : 'later');
            $status = [
                'open' => false,
                'button' => str_replace(['%time%', '%day%'], [$period['from'], $period['day']], $labels['button_' . $when]),
                'badge' => str_replace(['%time%', '%day%'], [$period['from'], $period['day']], $labels['badge_' . $when]),
            ];
            break;
        }

        $rows = [];
        $todayNumber = (int) $now->format('N');
        $todayRange = $schedule->rangeOn($now);
        foreach ($schedule->week() as $day => $range) {
            $last = end($rows);
            if ($last && $last['range'] === $range && $last['to'] === $day - 1) {
                $rows[key($rows)]['to'] = $day;
                continue;
            }
            $rows[] = ['from' => $day, 'to' => $day, 'range' => $range];
        }
        $hours = [];
        foreach ($rows as $row) {
            $hours[] = [
                'days' => $row['from'] === $row['to'] ? $this->longDay($row['from']) : $this->capitalize($this->shortDay($row['from'])) . '–' . $this->shortDay($row['to']),
                'hours' => $row['range'] ? $this->displayTime($row['range'][0]) . '–' . $this->displayTime($row['range'][1]) : '',
                'today' => $todayNumber >= $row['from'] && $todayNumber <= $row['to'] && $todayRange === $row['range'],
            ];
        }
        $exceptions = [];
        foreach ($schedule->upcomingExceptions($now) as $date => $range) {
            $exceptions[] = [
                'days' => class_exists('M4pCoreDates') ? M4pCoreDates::day(new DateTimeImmutable($date, $timezone)) : (new DateTimeImmutable($date, $timezone))->format('j.m'),
                'hours' => $range ? $this->displayTime($range[0]) . '–' . $this->displayTime($range[1]) : '',
                'today' => $date === $today,
            ];
        }

        return [
            'status' => $status,
            'hours' => $hours,
            'exceptions' => $exceptions,
            'script' => [
                'timezone' => $timezone->getName(),
                'periods' => array_map(static function (array $period): array {
                    return ['date' => $period['date'], 'start' => $period['start'], 'end' => $period['end'], 'day' => $period['day'], 'from' => $period['from'], 'to' => $period['to']];
                }, $periods),
                'labels' => $labels,
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function statusLabels(): array
    {
        return [
            'closed' => $this->trans('Closed', [], 'Modules.M4pcontactwidget.Shop'),
            'button_open' => $this->trans('open until %time%', [], 'Modules.M4pcontactwidget.Shop'),
            'badge_open' => $this->trans('Open until %time%', [], 'Modules.M4pcontactwidget.Shop'),
            'button_today' => $this->trans('from %time%', [], 'Modules.M4pcontactwidget.Shop'),
            'badge_today' => $this->trans('Closed, we open today at %time%', [], 'Modules.M4pcontactwidget.Shop'),
            'button_tomorrow' => $this->trans('tomorrow from %time%', [], 'Modules.M4pcontactwidget.Shop'),
            'badge_tomorrow' => $this->trans('Closed, we open tomorrow at %time%', [], 'Modules.M4pcontactwidget.Shop'),
            'button_later' => $this->trans('%day% from %time%', [], 'Modules.M4pcontactwidget.Shop'),
            'badge_later' => $this->trans('Closed, we open %day% at %time%', [], 'Modules.M4pcontactwidget.Shop'),
        ];
    }

    private function capitalize(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1);
    }

    /** 07:30 as 7:30. */
    private function displayTime(string $time): string
    {
        [$hours, $minutes] = explode(':', $time);

        return (int) $hours . ':' . $minutes;
    }

    private function shortDay(int $day): string
    {
        $names = [
            1 => $this->trans('Mon', [], 'Modules.M4pcontactwidget.Shop'),
            2 => $this->trans('Tue', [], 'Modules.M4pcontactwidget.Shop'),
            3 => $this->trans('Wed', [], 'Modules.M4pcontactwidget.Shop'),
            4 => $this->trans('Thu', [], 'Modules.M4pcontactwidget.Shop'),
            5 => $this->trans('Fri', [], 'Modules.M4pcontactwidget.Shop'),
            6 => $this->trans('Sat', [], 'Modules.M4pcontactwidget.Shop'),
            7 => $this->trans('Sun', [], 'Modules.M4pcontactwidget.Shop'),
        ];

        return $names[$day];
    }

    private function longDay(int $day): string
    {
        $names = [
            1 => $this->trans('Monday', [], 'Modules.M4pcontactwidget.Shop'),
            2 => $this->trans('Tuesday', [], 'Modules.M4pcontactwidget.Shop'),
            3 => $this->trans('Wednesday', [], 'Modules.M4pcontactwidget.Shop'),
            4 => $this->trans('Thursday', [], 'Modules.M4pcontactwidget.Shop'),
            5 => $this->trans('Friday', [], 'Modules.M4pcontactwidget.Shop'),
            6 => $this->trans('Saturday', [], 'Modules.M4pcontactwidget.Shop'),
            7 => $this->trans('Sunday', [], 'Modules.M4pcontactwidget.Shop'),
        ];

        return $names[$day];
    }

    /**
     * Deletes rows older than the retention setting of the current shop, at most once a day per shop.
     * Called on every submission and when the back-office list opens.
     */
    public function purgeOldRows(): void
    {
        $days = (int) Configuration::get(self::CFG_RETENTION_DAYS);
        if ($days <= 0) {
            return;
        }

        $last = (int) Configuration::get(self::CFG_LAST_PURGE);
        if ($last > 0 && (time() - $last) < self::PURGE_INTERVAL) {
            return;
        }

        // The cut-off is computed in PHP, the clock the rows were written with, so the retention period
        // does not shift with the time zone the database session runs in.
        Db::getInstance()->execute(
            'DELETE FROM `' . _DB_PREFIX_ . self::TABLE . '`
             WHERE `id_shop` = ' . (int) $this->context->shop->id . '
               AND `date_add` < \'' . pSQL(date('Y-m-d H:i:s', time() - ($days * 86400))) . '\''
        );

        Configuration::updateValue(self::CFG_LAST_PURGE, time());
    }

    /**
     * Submissions the psgdpr module exports for a customer, matched on the e-mail address they left
     * in the widget.
     *
     * @param array<string, mixed> $params
     *
     * @return string|bool
     */
    public function hookActionExportGDPRData(array $params)
    {
        $email = isset($params['email']) ? (string) $params['email'] : '';
        if ($email === '' || !Validate::isEmail($email)) {
            return false;
        }

        $rows = Db::getInstance()->executeS(
            'SELECT `date_add`, `channel`, `contact_value`, `page_url`, `ip_address`
             FROM `' . _DB_PREFIX_ . self::TABLE . '`
             WHERE `contact_value` = \'' . pSQL($email) . '\'
             ORDER BY `date_add` DESC'
        );

        return json_encode($rows ?: []);
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return string|bool
     */
    public function hookActionDeleteGDPRCustomer(array $params)
    {
        $email = isset($params['email']) ? (string) $params['email'] : '';
        if ($email === '' || !Validate::isEmail($email)) {
            return false;
        }

        $deleted = Db::getInstance()->execute(
            'DELETE FROM `' . _DB_PREFIX_ . self::TABLE . '`
             WHERE `contact_value` = \'' . pSQL($email) . '\''
        );

        return $deleted ? '1' : false;
    }

    /**
     * Submissions belong to the shop they were left in, so a shop that is removed takes them with it.
     *
     * @param array<string, mixed> $params
     */
    public function hookActionObjectShopDeleteAfter(array $params): void
    {
        if (!isset($params['object']) || !$params['object'] instanceof Shop) {
            return;
        }

        Db::getInstance()->execute(
            'DELETE FROM `' . _DB_PREFIX_ . self::TABLE . '`
             WHERE `id_shop` = ' . (int) $params['object']->id
        );
    }

    public function getContent(): string
    {
        $alerts = [];
        if (Tools::isSubmit('submitM4pContactWidget')) {
            $alerts[] = $this->saveSettings();
        }
        if (Shop::isFeatureActive()) {
            $alerts[] = ['type' => 'info', 'text' => $this->trans('The settings belong to the shop selected above.', [], 'Modules.M4pcontactwidget.Admin')];
        }

        $this->context->controller->addCSS($this->_path . 'views/css/m4p-admin.css?v=' . filemtime(__DIR__ . '/views/css/m4p-admin.css'), 'all');
        $this->context->controller->addJS($this->_path . 'views/js/m4p-admin.js?v=' . filemtime(__DIR__ . '/views/js/m4p-admin.js'));
        $this->context->smarty->assign('m4p_page', $this->adminPage($alerts));

        return $this->context->smarty->fetch(__DIR__ . '/views/templates/admin/m4p-admin/page.tpl');
    }

    /**
     * @return array{type: string, text: string}
     */
    private function saveSettings(): array
    {
        $notifyEmail = trim((string) Tools::getValue(self::CFG_NOTIFY_EMAIL));
        $email = trim((string) Tools::getValue(self::CFG_EMAIL));
        $retention = (int) Tools::getValue(self::CFG_RETENTION_DAYS);

        if (($notifyEmail !== '' && !Validate::isEmail($notifyEmail)) || ($email !== '' && !Validate::isEmail($email))) {
            return ['type' => 'danger', 'text' => $this->trans('That e-mail address is not valid, so nothing was saved.', [], 'Modules.M4pcontactwidget.Admin')];
        }

        if ($retention < 0) {
            return ['type' => 'danger', 'text' => $this->trans('Enter the number of days as 0 or more.', [], 'Modules.M4pcontactwidget.Admin')];
        }

        $week = [];
        foreach (range(1, 7) as $day) {
            $value = trim((string) Tools::getValue('m4p_hours_' . $day));
            if ($value === '') {
                continue;
            }
            $parts = preg_split('/\s*[-–]\s*/u', $value) ?: [];
            if (count($parts) !== 2 || !M4pContactSchedule::isRange($parts[0], $parts[1])) {
                return ['type' => 'danger', 'text' => $this->trans('Enter the hours as from–to, e.g. 7:30-16:00, or leave the day empty when the desk is closed. Nothing was saved.', [], 'Modules.M4pcontactwidget.Admin')];
            }
            $week[$day] = [M4pContactSchedule::normalizeTime($parts[0]), M4pContactSchedule::normalizeTime($parts[1])];
        }
        $exceptions = trim((string) Tools::getValue(self::CFG_EXCEPTIONS));
        $validLines = count(M4pContactSchedule::parseExceptions($exceptions));
        $lines = count(array_filter(array_map('trim', preg_split('/\R/', $exceptions) ?: [])));
        if ($validLines !== $lines) {
            return ['type' => 'danger', 'text' => $this->trans('Write each exception on its own line as a date and hours, e.g. 2026-12-24 8:00-12:00, or a date and "closed". Nothing was saved.', [], 'Modules.M4pcontactwidget.Admin')];
        }
        $places = $this->placesFromInput(Tools::getValue(self::CFG_PLACES));
        if ($places === null) {
            return ['type' => 'danger', 'text' => $this->trans('Choose the look of each place on the page from the list. Nothing was saved.', [], 'Modules.M4pcontactwidget.Admin')];
        }
        $positionsInput = Tools::getValue(M4pContactPositions::CFG_POSITIONS);
        $positionsError = M4pContactPositions::check(is_array($positionsInput) ? $positionsInput : []);
        if ($positionsError !== '') {
            return ['type' => 'danger', 'text' => $this->positionsError($positionsError) . ' ' . $this->trans('Nothing was saved.', [], 'Modules.M4pcontactwidget.Admin')];
        }
        foreach (Language::getLanguages(false) as $language) {
            $privacyUrl = trim((string) Tools::getValue(self::CFG_PRIVACY_URL . '_' . (int) $language['id_lang']));
            if ($privacyUrl !== '' && !Validate::isAbsoluteUrl($privacyUrl)) {
                return ['type' => 'danger', 'text' => $this->trans('Enter the privacy policy address in full, starting with https://, or leave it empty. Nothing was saved.', [], 'Modules.M4pcontactwidget.Admin')];
            }
        }
        $hiddenPages = [];
        foreach (array_keys(self::PAGE_GROUPS) as $group) {
            if (Tools::getValue(self::CFG_HIDDEN_PAGES . '_' . $group)) {
                $hiddenPages[] = $group;
            }
        }

        Configuration::updateValue(self::CFG_PRIVACY_CMS_ID, (int) Tools::getValue(self::CFG_PRIVACY_CMS_ID));
        Configuration::updateValue(self::CFG_NOTIFY_EMAIL, $notifyEmail);
        Configuration::updateValue(self::CFG_RETENTION_DAYS, $retention);
        Configuration::updateValue(self::CFG_PHONE, trim((string) Tools::getValue(self::CFG_PHONE)));
        Configuration::updateValue(self::CFG_EMAIL, $email);
        Configuration::updateValue(self::CFG_MODULE_CSS, (int) (bool) Tools::getValue(self::CFG_MODULE_CSS));
        Configuration::updateValue(self::CFG_SCHEDULE, $week ? (string) json_encode($week) : '');
        Configuration::updateValue(self::CFG_EXCEPTIONS, $exceptions);
        if ($places !== []) {
            Configuration::updateValue(self::CFG_PLACES, (string) json_encode($places));
        }
        M4pContactPositions::saveInput(is_array($positionsInput) ? $positionsInput : []);
        Configuration::updateValue(self::CFG_AVOID, trim(str_replace(['<', '>', '{', '}', ';'], '', (string) Tools::getValue(self::CFG_AVOID))));
        Configuration::updateValue(self::CFG_HIDDEN_PAGES, implode(',', $hiddenPages));
        foreach (self::SWITCH_KEYS as $key) {
            Configuration::updateValue($key, (int) (bool) Tools::getValue($key));
        }
        foreach (self::LANG_KEYS as $key) {
            $values = [];
            foreach (Language::getLanguages(false) as $language) {
                $values[(int) $language['id_lang']] = trim((string) Tools::getValue($key . '_' . (int) $language['id_lang']));
            }
            Configuration::updateValue($key, $values);
        }

        return ['type' => 'success', 'text' => $this->trans('Settings updated.', [], 'Modules.M4pcontactwidget.Admin')];
    }

    /**
     * The posted places; [] when the table did not arrive whole (the marker after the rows is missing).
     *
     * @param mixed $raw
     *
     * @return array<string, array{on: int, style: string}>|null null when a style is not one of the list
     */
    private function placesFromInput($raw): ?array
    {
        if (!is_array($raw) || !isset($raw['_sent'])) {
            return [];
        }
        $places = [];
        foreach (self::defaultPlaces() as $place => $default) {
            $row = isset($raw[$place]) && is_array($raw[$place]) ? $raw[$place] : [];
            $style = (string) ($row['style'] ?? $default['style']);
            if (!in_array($style, self::STYLES, true)) {
                return null;
            }
            $places[$place] = ['on' => (int) !empty($row['on']), 'style' => $style];
        }

        return $places;
    }

    private function positionsError(string $code): string
    {
        switch ($code) {
            case M4pContactPositions::ERROR_LABEL:
                return $this->trans('Give every screen width a name of up to 32 characters, without the characters < > = { }.', [], 'Modules.M4pcontactwidget.Admin');
            case M4pContactPositions::ERROR_WIDTH:
                return $this->trans('Enter the starting width of every screen width as a whole number of pixels from 0 to 3840.', [], 'Modules.M4pcontactwidget.Admin');
            case M4pContactPositions::ERROR_UNIQUE:
                return $this->trans('Two screen widths start at the same number of pixels – change one of them.', [], 'Modules.M4pcontactwidget.Admin');
            case M4pContactPositions::ERROR_FIRST:
                return $this->trans('One screen width has to start at 0 px, so the button has a position on every screen.', [], 'Modules.M4pcontactwidget.Admin');
            case M4pContactPositions::ERROR_COUNT:
                return $this->trans('Keep at most 8 screen widths.', [], 'Modules.M4pcontactwidget.Admin');
            case M4pContactPositions::ERROR_CORNER:
                return $this->trans('Choose the corner of the button for every screen width.', [], 'Modules.M4pcontactwidget.Admin');
            default:
                return $this->trans('Enter the distance of the button from the top or bottom edge from 0 to 400 px, and from the side edge from 0 to 200 px.', [], 'Modules.M4pcontactwidget.Admin');
        }
    }

    /**
     * Data of the settings page drawn by the m4p-admin-kit templates in views/templates/admin/m4p-admin.
     *
     * @param array<int, array{type: string, text: string}> $alerts
     *
     * @return array<string, mixed>
     */
    private function adminPage(array $alerts): array
    {
        $languages = [];
        foreach (Language::getLanguages(false) as $language) {
            $languages[] = ['id' => (int) $language['id_lang'], 'iso' => (string) $language['iso_code'], 'name' => (string) $language['name']];
        }
        $enabled = Module::isEnabled($this->name);
        $repository = 'https://github.com/modules4presta/' . $this->name;

        return [
            'id' => 'm4p-contactwidget',
            'action' => AdminController::$currentIndex . '&configure=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules'),
            'submit_name' => 'submitM4pContactWidget',
            'lang_id' => (int) $this->context->language->id,
            'languages' => $languages,
            'header' => [
                'logo' => $this->_path . 'views/img/brand/m4p-free.svg',
                'mark' => 'CW',
                'name' => $this->displayName,
                'purpose' => $this->trans('A button in the corner of the shop through which customers call, write or leave a number to be called back.', [], 'Modules.M4pcontactwidget.Admin'),
                'version' => $this->version,
                'enabled' => $enabled,
                'status' => $enabled ? $this->trans('Enabled', [], 'Modules.M4pcontactwidget.Admin') : $this->trans('Disabled', [], 'Modules.M4pcontactwidget.Admin'),
                'update' => $this->updateState(),
                'links' => [
                    ['label' => $this->trans('Documentation', [], 'Modules.M4pcontactwidget.Admin'), 'url' => $repository . '#readme'],
                    ['label' => $this->trans('Changes', [], 'Modules.M4pcontactwidget.Admin'), 'url' => $repository . '/blob/main/CHANGELOG.md'],
                    ['label' => $this->trans('Help', [], 'Modules.M4pcontactwidget.Admin'), 'url' => $repository . '/issues'],
                ],
            ],
            'tiles' => $this->stateTiles(),
            'alerts' => $alerts,
            'tabs' => [
                ['id' => 'content', 'label' => $this->trans('Content', [], 'Modules.M4pcontactwidget.Admin'), 'cards' => $this->contentCards()],
                ['id' => 'look', 'label' => $this->trans('Appearance', [], 'Modules.M4pcontactwidget.Admin'), 'cards' => $this->lookCards()],
                ['id' => 'behaviour', 'label' => $this->trans('Behaviour', [], 'Modules.M4pcontactwidget.Admin'), 'cards' => $this->behaviourCards()],
                ['id' => 'advanced', 'label' => $this->trans('Advanced', [], 'Modules.M4pcontactwidget.Admin'), 'cards' => $this->advancedCards()],
            ],
            'i18n' => [
                'state' => $this->trans('Module state', [], 'Modules.M4pcontactwidget.Admin'),
                'tasks' => $this->trans('Settings', [], 'Modules.M4pcontactwidget.Admin'),
                'changed' => $this->trans('Changed fields: %count%', [], 'Modules.M4pcontactwidget.Admin'),
                'saving' => $this->trans('Saving…', [], 'Modules.M4pcontactwidget.Admin'),
                'discard' => $this->trans('Discard changes', [], 'Modules.M4pcontactwidget.Admin'),
                'save' => $this->trans('Save changes', [], 'Modules.M4pcontactwidget.Admin'),
                'select_all' => $this->trans('Select all', [], 'Modules.M4pcontactwidget.Admin'),
                'selected' => $this->trans('Selected %checked% of %total%', [], 'Modules.M4pcontactwidget.Admin'),
                'field_language' => $this->trans('Field language', [], 'Modules.M4pcontactwidget.Admin'),
                'filled' => $this->trans('Filled in', [], 'Modules.M4pcontactwidget.Admin'),
                'empty' => $this->trans('Empty', [], 'Modules.M4pcontactwidget.Admin'),
                'empty_languages' => $this->trans('Empty languages: %count%', [], 'Modules.M4pcontactwidget.Admin'),
                'on' => $this->trans('On', [], 'Modules.M4pcontactwidget.Admin'),
                'off' => $this->trans('Off', [], 'Modules.M4pcontactwidget.Admin'),
            ],
        ];
    }

    /**
     * Update line of the header from m4p_core's update check; null hides it when m4p_core is not there.
     *
     * @return array{type: string, label: string, url: string}|null
     */
    private function updateState(): ?array
    {
        if (!Module::isEnabled('m4p_core')) {
            return null;
        }
        Module::getInstanceByName('m4p_core');
        if (!class_exists('M4pCoreUpdates')) {
            return null;
        }

        foreach (M4pCoreUpdates::components() as $row) {
            if ($row['theme'] || $row['name'] !== $this->name) {
                continue;
            }
            if ($row['state'] === M4pCoreUpdates::STATE_UPDATE) {
                return ['type' => 'info', 'label' => $this->trans('Version %version% available', ['%version%' => $row['available']], 'Modules.M4pcontactwidget.Admin'), 'url' => (string) $row['url']];
            }
            if ($row['state'] === M4pCoreUpdates::STATE_CURRENT) {
                return ['type' => 'success', 'label' => $this->trans('Up to date', [], 'Modules.M4pcontactwidget.Admin'), 'url' => ''];
            }
        }

        return ['type' => 'neutral', 'label' => $this->trans('Updates: not checked', [], 'Modules.M4pcontactwidget.Admin'), 'url' => ''];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function stateTiles(): array
    {
        $shops = implode(',', array_map('intval', Shop::getContextListShopID()));
        $requests = Db::getInstance()->getRow(
            'SELECT COUNT(*) AS total, MAX(`date_add`) AS last_date,
                    SUM(`date_add` >= DATE_SUB(NOW(), INTERVAL 30 DAY)) AS recent
             FROM `' . _DB_PREFIX_ . self::TABLE . '`
             WHERE `id_shop` IN (' . $shops . ')'
        ) ?: [];
        $total = (int) ($requests['total'] ?? 0);
        $recent = (int) ($requests['recent'] ?? 0);

        $groups = count(self::PAGE_GROUPS);
        $shown = $groups - count($this->hiddenPages());

        $missing = $this->languagesWithMissingTexts();
        $languages = Language::getLanguages(false);
        $complete = count($languages) - count($missing);

        return [
            [
                'label' => $this->trans('Requests', [], 'Modules.M4pcontactwidget.Admin'),
                'url' => $this->context->link->getAdminLink(self::ADMIN_CONTROLLER),
                'state' => $total > 0 ? 'ok' : 'empty',
                'state_label' => $total > 0 ? $this->trans('In order', [], 'Modules.M4pcontactwidget.Admin') : $this->trans('No data', [], 'Modules.M4pcontactwidget.Admin'),
                'value' => (string) $total,
                'note' => $total > 0
                    ? $this->trans('last on %date%', ['%date%' => Tools::displayDate((string) $requests['last_date'])], 'Modules.M4pcontactwidget.Admin')
                    : $this->trans('none so far', [], 'Modules.M4pcontactwidget.Admin'),
            ],
            [
                'label' => $this->trans('New requests', [], 'Modules.M4pcontactwidget.Admin'),
                'state' => $recent > 0 ? 'ok' : 'empty',
                'state_label' => $recent > 0 ? $this->trans('In order', [], 'Modules.M4pcontactwidget.Admin') : $this->trans('No data', [], 'Modules.M4pcontactwidget.Admin'),
                'value' => (string) $recent,
                'note' => $recent > 0 ? $this->trans('in the last 30 days', [], 'Modules.M4pcontactwidget.Admin') : $this->trans('none in the last 30 days', [], 'Modules.M4pcontactwidget.Admin'),
            ],
            [
                'label' => $this->trans('Pages with the widget', [], 'Modules.M4pcontactwidget.Admin'),
                'state' => $shown > 0 ? 'ok' : 'warning',
                'state_label' => $shown > 0 ? $this->trans('In order', [], 'Modules.M4pcontactwidget.Admin') : $this->trans('Needs attention', [], 'Modules.M4pcontactwidget.Admin'),
                'value' => (string) $shown,
                'suffix' => $this->trans('of %total%', ['%total%' => $groups], 'Modules.M4pcontactwidget.Admin'),
                'note' => $shown > 0 ? '' : $this->trans('hidden on every page', [], 'Modules.M4pcontactwidget.Admin'),
            ],
            [
                'label' => $this->trans('Translations', [], 'Modules.M4pcontactwidget.Admin'),
                'state' => $missing ? 'warning' : 'ok',
                'state_label' => $missing ? $this->trans('Needs attention', [], 'Modules.M4pcontactwidget.Admin') : $this->trans('In order', [], 'Modules.M4pcontactwidget.Admin'),
                'value' => (string) $complete,
                'suffix' => $this->trans('of %total%', ['%total%' => count($languages)], 'Modules.M4pcontactwidget.Admin'),
                'note' => $missing
                    ? $this->trans('missing texts: %languages%', ['%languages%' => implode(', ', $missing)], 'Modules.M4pcontactwidget.Admin')
                    : $this->trans('all texts filled in', [], 'Modules.M4pcontactwidget.Admin'),
            ],
        ];
    }

    /**
     * Languages (ISO codes) lacking a text that another language has filled in; texts left empty
     * everywhere are switched off on purpose and do not count.
     *
     * @return string[]
     */
    private function languagesWithMissingTexts(): array
    {
        $languages = Language::getLanguages(false);
        $missing = [];
        foreach (self::LANG_KEYS as $key) {
            $values = [];
            foreach ($languages as $language) {
                $values[(int) $language['id_lang']] = trim((string) Configuration::get($key, (int) $language['id_lang']));
            }
            if (!array_filter($values, 'strlen')) {
                continue;
            }
            foreach ($languages as $language) {
                if ($values[(int) $language['id_lang']] === '') {
                    $missing[(int) $language['id_lang']] = strtoupper((string) $language['iso_code']);
                }
            }
        }

        return array_values($missing);
    }

    /**
     * @return array<int, string>
     */
    private function langValues(string $key): array
    {
        $values = [];
        foreach (Language::getLanguages(false) as $language) {
            $values[(int) $language['id_lang']] = (string) Configuration::get($key, (int) $language['id_lang']);
        }

        return $values;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function contentCards(): array
    {
        $cmsOptions = [['value' => 0, 'label' => $this->trans('None (no link)', [], 'Modules.M4pcontactwidget.Admin')]];
        $cmsPages = Db::getInstance()->executeS(
            'SELECT c.id_cms, cl.meta_title FROM `' . _DB_PREFIX_ . 'cms` c
             JOIN `' . _DB_PREFIX_ . 'cms_lang` cl ON cl.id_cms = c.id_cms AND cl.id_lang = ' . (int) $this->context->language->id . '
             ORDER BY cl.meta_title'
        ) ?: [];
        foreach ($cmsPages as $page) {
            $cmsOptions[] = ['value' => (int) $page['id_cms'], 'label' => (string) $page['meta_title']];
        }

        return [
            [
                'title' => $this->trans('Button and bubble', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('The label of the button in the corner of the page and the prompt next to it.', [], 'Modules.M4pcontactwidget.Admin'),
                'fields' => [
                    ['type' => 'ml_text', 'name' => self::CFG_LABEL, 'label' => $this->trans('Button label', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('A short label, e.g. "Contact".', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_LABEL)],
                    ['type' => 'ml_text', 'name' => self::CFG_BUBBLE, 'label' => $this->trans('Speech bubble', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('Appears once per visit, after the customer scrolls past the first screen. An empty field turns the bubble off.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_BUBBLE)],
                    ['type' => 'ml_text', 'name' => self::CFG_INLINE_BUTTON, 'label' => $this->trans('Button in the blocks on the page', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('In the line and card blocks from the Appearance tab, e.g. "Leave your number"; opens the contact window on the form. Without the form the button label is used.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_INLINE_BUTTON)],
                ],
            ],
            [
                'title' => $this->trans('Contact window', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('The heading, text and contact details the customer sees after clicking the button.', [], 'Modules.M4pcontactwidget.Admin'),
                'fields' => [
                    ['type' => 'ml_text', 'name' => self::CFG_TITLE, 'label' => $this->trans('Heading', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_TITLE)],
                    ['type' => 'ml_textarea', 'name' => self::CFG_INTRO, 'label' => $this->trans('Text under the heading', [], 'Modules.M4pcontactwidget.Admin'), 'rows' => 3, 'value' => $this->langValues(self::CFG_INTRO)],
                    ['type' => 'text', 'name' => self::CFG_PHONE, 'label' => $this->trans('Phone number', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('The number shows exactly as entered. An empty field hides the row. The phone of the sales department in the shared settings of M4P Core takes precedence.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (string) Configuration::get(self::CFG_PHONE)],
                    ['type' => 'email', 'name' => self::CFG_EMAIL, 'label' => $this->trans('E-mail address', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('An empty field hides the row.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (string) Configuration::get(self::CFG_EMAIL)],
                    ['type' => 'ml_text', 'name' => self::CFG_HOURS, 'label' => $this->trans('Opening hours text', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('Shown only when no hours are entered for the days of the week. An empty field hides the row.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_HOURS)],
                ],
            ],
            [
                'title' => $this->trans('Call-back form', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('Texts of the form in the contact window.', [], 'Modules.M4pcontactwidget.Admin'),
                'fields' => [
                    ['type' => 'ml_text', 'name' => self::CFG_FORM_TITLE_PHONE, 'label' => $this->trans('Heading – call-back', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_FORM_TITLE_PHONE)],
                    ['type' => 'ml_text', 'name' => self::CFG_SUBMIT_PHONE, 'label' => $this->trans('Button – call-back', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_SUBMIT_PHONE)],
                    ['type' => 'ml_text', 'name' => self::CFG_FORM_TITLE_EMAIL, 'label' => $this->trans('Heading – reply by e-mail', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_FORM_TITLE_EMAIL)],
                    ['type' => 'ml_text', 'name' => self::CFG_SUBMIT_EMAIL, 'label' => $this->trans('Button – reply by e-mail', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_SUBMIT_EMAIL)],
                    ['type' => 'ml_text', 'name' => self::CFG_CALLBACK_OPEN, 'label' => $this->trans('Note during opening hours', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('Under the form heading while the desk is open, e.g. when the call-back follows.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_CALLBACK_OPEN)],
                    ['type' => 'ml_text', 'name' => self::CFG_CALLBACK_CLOSED, 'label' => $this->trans('Note outside opening hours', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_CALLBACK_CLOSED)],
                    ['type' => 'ml_textarea', 'name' => self::CFG_CONSENT, 'label' => $this->trans('Consent text', [], 'Modules.M4pcontactwidget.Admin'), 'rows' => 3, 'help' => $this->trans('Next to the checkbox the customer has to tick before sending.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_CONSENT)],
                    ['type' => 'ml_text', 'name' => self::CFG_PRIVACY_LABEL, 'label' => $this->trans('Privacy policy link text', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('Shown after the consent text. An empty field: no link.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_PRIVACY_LABEL)],
                    ['type' => 'select', 'name' => self::CFG_PRIVACY_CMS_ID, 'label' => $this->trans('Privacy policy page', [], 'Modules.M4pcontactwidget.Admin'), 'options' => $cmsOptions, 'value' => (int) Configuration::get(self::CFG_PRIVACY_CMS_ID)],
                    ['type' => 'ml_text', 'name' => self::CFG_PRIVACY_URL, 'label' => $this->trans('Privacy policy address', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('Fill in only when the policy is not a page of the shop, e.g. https://example.com/privacy. The address replaces the page selected above.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => $this->langValues(self::CFG_PRIVACY_URL)],
                    ['type' => 'ml_textarea', 'name' => self::CFG_SUCCESS, 'label' => $this->trans('Message after sending', [], 'Modules.M4pcontactwidget.Admin'), 'rows' => 2, 'value' => $this->langValues(self::CFG_SUCCESS)],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function lookCards(): array
    {
        return [
            [
                'title' => $this->trans('Places on the page', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('Several places can show at once; each opens the same contact window. The cart and the checkout of the theme may already have their own help line – switch the cart place on only when it does not.', [], 'Modules.M4pcontactwidget.Admin'),
                'fields' => [$this->placesField()],
            ],
            [
                'title' => $this->trans('Button position', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('Where the floating button sits at each screen width. Choose the corner on the sketch and enter the distance from the two edges.', [], 'Modules.M4pcontactwidget.Admin'),
                'fields' => [$this->positionField()],
            ],
            [
                'title' => $this->trans('What the widget shows', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('Parts of the button and of the contact window.', [], 'Modules.M4pcontactwidget.Admin'),
                'layout' => 'rows',
                'fields' => [
                    ['type' => 'switch', 'name' => self::CFG_FAB_STATUS, 'label' => $this->trans('Show the hours on the button', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('Next to the label: whether the desk is open now, or when it opens. Off: the label alone.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (int) Configuration::get(self::CFG_FAB_STATUS)],
                    ['type' => 'switch', 'name' => self::CFG_SHOW_PHONE, 'label' => $this->trans('Phone in the window', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('The number from the Content tab.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (int) Configuration::get(self::CFG_SHOW_PHONE)],
                    ['type' => 'switch', 'name' => self::CFG_SHOW_EMAIL, 'label' => $this->trans('E-mail address in the window', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('The address from the Content tab.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (int) Configuration::get(self::CFG_SHOW_EMAIL)],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function behaviourCards(): array
    {
        $week = M4pContactSchedule::parseWeek((string) Configuration::get(self::CFG_SCHEDULE));
        $hours = [];
        foreach (range(1, 7) as $day) {
            $range = $week[$day] ?? null;
            $hours[] = [
                'type' => 'text',
                'name' => 'm4p_hours_' . $day,
                'label' => $this->longDay($day),
                'narrow' => true,
                'placeholder' => $this->trans('Closed', [], 'Modules.M4pcontactwidget.Admin'),
                'value' => $range ? $this->displayTime($range[0]) . '-' . $this->displayTime($range[1]) : '',
            ];
        }
        $hiddenPages = $this->hiddenPages();
        $pages = [];
        foreach ($this->pageGroupOptions() as $option) {
            $pages[] = [
                'name' => self::CFG_HIDDEN_PAGES . '_' . $option['id'],
                'label' => $option['name'],
                'checked' => in_array($option['id'], $hiddenPages, true),
            ];
        }

        return [
            [
                'title' => $this->trans('Call-back form', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('How the customer leaves their details.', [], 'Modules.M4pcontactwidget.Admin'),
                'layout' => 'rows',
                'fields' => [
                    ['type' => 'switch', 'name' => self::CFG_FORM_PHONE, 'label' => $this->trans('Call-back by phone', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('The visitor leaves a phone number.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (int) Configuration::get(self::CFG_FORM_PHONE)],
                    ['type' => 'switch', 'name' => self::CFG_FORM_EMAIL, 'label' => $this->trans('Reply by e-mail', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('The visitor leaves an e-mail address. With both options off the form is hidden.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (int) Configuration::get(self::CFG_FORM_EMAIL)],
                ],
            ],
            [
                'title' => $this->trans('Opening hours', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('Enter from–to, e.g. 7:30-16:00; an empty day means the desk is closed. The button shows whether the desk is open now, in the shop time zone. With no day filled in, the button shows no status and the window shows the opening hours text from the Content tab. The hours of the sales department in M4P Core take precedence when set.', [], 'Modules.M4pcontactwidget.Admin'),
                'layout' => 'rows',
                'fields' => $hours,
            ],
            [
                'title' => $this->trans('Exceptions to the hours', [], 'Modules.M4pcontactwidget.Admin'),
                'fields' => [
                    ['type' => 'textarea', 'name' => self::CFG_EXCEPTIONS, 'label' => $this->trans('Exceptions', [], 'Modules.M4pcontactwidget.Admin'), 'rows' => 4, 'help' => $this->trans('One date per line, e.g. 2026-12-24 8:00-12:00 or 2026-12-25 closed. The window shows the next two weeks.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (string) Configuration::get(self::CFG_EXCEPTIONS)],
                ],
            ],
            [
                'title' => $this->trans('Pages where the widget is hidden', [], 'Modules.M4pcontactwidget.Admin'),
                'fields' => [
                    ['type' => 'checklist', 'name' => self::CFG_HIDDEN_PAGES, 'label' => $this->trans('Hide the widget on', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('Applies to the floating button only. The places on the page from the Appearance tab show wherever they are switched on.', [], 'Modules.M4pcontactwidget.Admin'), 'items' => $pages],
                ],
            ],
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function advancedCards(): array
    {
        $retentionHelp = $this->trans('Older submissions are deleted once a day. Enter 0 to keep them until they are deleted by hand.', [], 'Modules.M4pcontactwidget.Admin');
        $lastPurge = (int) Configuration::get(self::CFG_LAST_PURGE);
        if ($lastPurge > 0) {
            $retentionHelp .= ' ' . $this->trans('Last clean-up: %date%.', ['%date%' => Tools::displayDate(date('Y-m-d H:i:s', $lastPurge))], 'Modules.M4pcontactwidget.Admin');
        }

        return [
            [
                'title' => $this->trans('Notifications and data', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('Where the requests go and how long they are kept.', [], 'Modules.M4pcontactwidget.Admin'),
                'fields' => [
                    ['type' => 'email', 'name' => self::CFG_NOTIFY_EMAIL, 'label' => $this->trans('Notification e-mail', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('Every request from the form is sent here. Empty means no e-mail; requests are still listed in the back office.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (string) Configuration::get(self::CFG_NOTIFY_EMAIL)],
                    ['type' => 'number', 'name' => self::CFG_RETENTION_DAYS, 'label' => $this->trans('Keep submissions for', [], 'Modules.M4pcontactwidget.Admin'), 'unit' => $this->trans('days', [], 'Modules.M4pcontactwidget.Admin'), 'min' => 0, 'help' => $retentionHelp, 'value' => (int) Configuration::get(self::CFG_RETENTION_DAYS)],
                ],
            ],
            [
                'title' => $this->trans('Display on the page', [], 'Modules.M4pcontactwidget.Admin'),
                'desc' => $this->trans('For themes in which the button collides with other elements.', [], 'Modules.M4pcontactwidget.Admin'),
                'fields' => [
                    ['type' => 'text', 'name' => self::CFG_AVOID, 'label' => $this->trans('Elements the button does not cover', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('CSS selectors separated by commas, e.g. the slider controls or the cookie banner. While the button would cover one of them, it hides until the page is scrolled.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (string) Configuration::get(self::CFG_AVOID)],
                    ['type' => 'switch', 'name' => self::CFG_MODULE_CSS, 'label' => $this->trans('Module stylesheet', [], 'Modules.M4pcontactwidget.Admin'), 'on_label' => $this->trans('Loaded', [], 'Modules.M4pcontactwidget.Admin'), 'off_label' => $this->trans('Off', [], 'Modules.M4pcontactwidget.Admin'), 'help' => $this->trans('Turn it off when the theme styles the widget itself.', [], 'Modules.M4pcontactwidget.Admin'), 'value' => (int) Configuration::get(self::CFG_MODULE_CSS)],
                ],
            ],
        ];
    }

    /**
     * The table of places: the floating button first, then one row per hook.
     *
     * @return array<string, mixed>
     */
    private function placesField(): array
    {
        $labels = [
            'floating' => [$this->trans('Floating button', [], 'Modules.M4pcontactwidget.Admin'), $this->trans('In the corner of every page, except the pages hidden in the Behaviour tab', [], 'Modules.M4pcontactwidget.Admin')],
            'product_buy' => [$this->trans('Product page – under the "Add to cart" button', [], 'Modules.M4pcontactwidget.Admin'), ''],
            'product_help' => [$this->trans('Product page – in the help box', [], 'Modules.M4pcontactwidget.Admin'), $this->trans('Under the buy box; the help box module may already show a phone there', [], 'Modules.M4pcontactwidget.Admin')],
            'cart' => [$this->trans('Cart – under the summary', [], 'Modules.M4pcontactwidget.Admin'), $this->trans('Only where the theme shows the modules of this place', [], 'Modules.M4pcontactwidget.Admin')],
            'account' => [$this->trans('Customer account', [], 'Modules.M4pcontactwidget.Admin'), $this->trans('Only where the theme shows the modules of this place', [], 'Modules.M4pcontactwidget.Admin')],
            'not_found' => [$this->trans('Page not found (404)', [], 'Modules.M4pcontactwidget.Admin'), $this->trans('Also an empty search or category', [], 'Modules.M4pcontactwidget.Admin')],
            'footer' => [$this->trans('Above the footer', [], 'Modules.M4pcontactwidget.Admin'), ''],
            'banner' => [$this->trans('Strip above the header', [], 'Modules.M4pcontactwidget.Admin'), ''],
        ];
        $styles = [
            ['value' => 'button', 'label' => $this->trans('Button', [], 'Modules.M4pcontactwidget.Admin')],
            ['value' => 'line', 'label' => $this->trans('Line', [], 'Modules.M4pcontactwidget.Admin')],
            ['value' => 'card', 'label' => $this->trans('Card', [], 'Modules.M4pcontactwidget.Admin')],
        ];
        $rows = [];
        foreach ($this->places() as $place => $settings) {
            $row = [
                'id' => $place,
                'label' => $labels[$place][0],
                'values' => ['on' => $settings['on'], 'style' => $settings['style']],
                'static' => ['place' => $labels[$place][0]],
                'sub' => $labels[$place][1],
            ];
            if ($place === 'floating') {
                $row['static']['style'] = $this->trans('Button in the corner', [], 'Modules.M4pcontactwidget.Admin');
                $row['hidden'] = ['style' => 'button'];
            }
            $rows[] = $row;
        }

        return [
            'type' => 'table',
            'name' => self::CFG_PLACES,
            'label' => $this->trans('Places', [], 'Modules.M4pcontactwidget.Admin'),
            'help' => $this->trans('Button: opens the contact window. Line: phone, today\'s hours and a link to the form. Card: heading, phone, hours and a button to the form. Themes can also place a block with {widget name=\'m4p_contactwidget\' style=\'card\'} (style: button, line or card) or with the displayM4pContact hook.', [], 'Modules.M4pcontactwidget.Admin'),
            'columns' => [
                ['key' => 'place', 'label' => $this->trans('Place', [], 'Modules.M4pcontactwidget.Admin'), 'type' => 'static'],
                ['key' => 'on', 'label' => $this->trans('Show', [], 'Modules.M4pcontactwidget.Admin'), 'type' => 'switch'],
                ['key' => 'style', 'label' => $this->trans('Look', [], 'Modules.M4pcontactwidget.Admin'), 'type' => 'select', 'options' => $styles],
            ],
            'rows' => $rows,
        ];
    }

    /**
     * The position editor: the widths of m4p_core (read-only here) with the module's extra widths, or the module's
     * own list without m4p_core.
     *
     * @return array<string, mixed>
     */
    private function positionField(): array
    {
        $core = M4pContactPositions::coreWidths() !== null;
        $rows = M4pContactPositions::rows();
        $widths = [];
        foreach ($rows as $i => $row) {
            $next = isset($rows[$i + 1]) ? (int) $rows[$i + 1]['min'] : null;
            $widths[] = $this->positionWidth((string) $row['key'], $row, $next, $core);
        }
        $newWidth = $this->positionWidth('__ROW__', [
            'key' => '',
            'label' => $this->trans('New width', [], 'Modules.M4pcontactwidget.Admin'),
            'min' => 1600,
            'source' => 'own',
            'extra' => 1,
        ] + M4pContactPositions::defaultPosition(1600), null, $core);

        return [
            'type' => 'position',
            'name' => M4pContactPositions::CFG_POSITIONS,
            'label' => $this->trans('Screen width', [], 'Modules.M4pcontactwidget.Admin'),
            'help' => $this->trans('Each width applies from its starting width up to the next one. Hiding the button at a width keeps the blocks on the page working.', [], 'Modules.M4pcontactwidget.Admin'),
            'target_label' => $this->trans('Contact button', [], 'Modules.M4pcontactwidget.Admin'),
            'max_y' => M4pContactPositions::MAX_Y_PX,
            'max_x' => M4pContactPositions::MAX_X_PX,
            'label_max' => M4pContactPositions::LABEL_MAX_CHARS,
            'width_max' => M4pContactPositions::WIDTH_MAX_PX,
            'widths' => $widths,
            'add' => [
                'label' => $this->trans('Add a width', [], 'Modules.M4pcontactwidget.Admin'),
                'max' => M4pContactPositions::MAX_WIDTHS,
                'width' => $newWidth,
            ],
            'link' => $core ? ['label' => $this->trans('Change the widths in M4P Core', [], 'Modules.M4pcontactwidget.Admin'), 'url' => $this->context->link->getAdminLink('AdminM4pCoreSettings') . '&section=breakpoints'] : null,
            'on_label' => $this->trans('Shown', [], 'Modules.M4pcontactwidget.Admin'),
            'off_label' => $this->trans('Hidden', [], 'Modules.M4pcontactwidget.Admin'),
            'i18n' => [
                'top' => $this->trans('Top', [], 'Modules.M4pcontactwidget.Admin'),
                'right' => $this->trans('Right', [], 'Modules.M4pcontactwidget.Admin'),
                'bottom' => $this->trans('Bottom', [], 'Modules.M4pcontactwidget.Admin'),
                'left' => $this->trans('Left', [], 'Modules.M4pcontactwidget.Admin'),
                'auto' => 'auto',
                'corner' => $this->trans('Corner', [], 'Modules.M4pcontactwidget.Admin'),
                'corners' => [
                    'top-left' => $this->trans('Top left corner', [], 'Modules.M4pcontactwidget.Admin'),
                    'top-right' => $this->trans('Top right corner', [], 'Modules.M4pcontactwidget.Admin'),
                    'bottom-left' => $this->trans('Bottom left corner', [], 'Modules.M4pcontactwidget.Admin'),
                    'bottom-right' => $this->trans('Bottom right corner', [], 'Modules.M4pcontactwidget.Admin'),
                ],
                'show' => $this->trans('Show the button at this width', [], 'Modules.M4pcontactwidget.Admin'),
                'name' => $this->trans('Name', [], 'Modules.M4pcontactwidget.Admin'),
                'from' => $this->trans('From width', [], 'Modules.M4pcontactwidget.Admin'),
                'remove' => $this->trans('Delete width', [], 'Modules.M4pcontactwidget.Admin'),
            ],
        ];
    }

    /**
     * @param array<string, mixed> $row a row of M4pContactPositions::rows()
     *
     * @return array<string, mixed>
     */
    private function positionWidth(string $index, array $row, ?int $nextMinPx, bool $core): array
    {
        [$vSide, $hSide] = explode('-', (string) $row['corner']);
        $fromCore = $row['source'] === 'core';

        return [
            'index' => $index,
            'label' => (string) $row['label'],
            'min' => (int) $row['min'],
            'own' => !$fromCore,
            'note' => $this->trans('From %width% px – a width of M4P Core', ['%width%' => (int) $row['min']], 'Modules.M4pcontactwidget.Admin'),
            'corner' => (string) $row['corner'],
            'v_side' => $vSide,
            'h_side' => $hSide,
            'y' => (int) $row['y'],
            'x' => (int) $row['x'],
            'show' => (bool) $row['show'],
            'viewport' => M4pContactPositions::viewport((int) $row['min'], $nextMinPx),
            'target' => M4pContactPositions::targetSize((int) $row['min']),
            'hidden' => ['key' => (string) $row['key'], 'source' => $fromCore ? 'core' : 'own', 'extra' => $core ? 1 : (int) $row['extra']],
        ];
    }

    /**
     * @return array<int, array{id: string, name: string}>
     */
    private function pageGroupOptions(): array
    {
        $labels = [
            'index' => $this->trans('Home page', [], 'Modules.M4pcontactwidget.Admin'),
            'category' => $this->trans('Category pages', [], 'Modules.M4pcontactwidget.Admin'),
            'product' => $this->trans('Product pages', [], 'Modules.M4pcontactwidget.Admin'),
            'cms' => $this->trans('Content pages (CMS)', [], 'Modules.M4pcontactwidget.Admin'),
            'search' => $this->trans('Search results', [], 'Modules.M4pcontactwidget.Admin'),
            'brands' => $this->trans('Brands and suppliers', [], 'Modules.M4pcontactwidget.Admin'),
            'listings' => $this->trans('New products, best sellers and price drops', [], 'Modules.M4pcontactwidget.Admin'),
            'contact' => $this->trans('Contact page and our stores', [], 'Modules.M4pcontactwidget.Admin'),
            'cart' => $this->trans('Cart', [], 'Modules.M4pcontactwidget.Admin'),
            'order' => $this->trans('Checkout', [], 'Modules.M4pcontactwidget.Admin'),
            'order_confirmation' => $this->trans('Order confirmation', [], 'Modules.M4pcontactwidget.Admin'),
            'login' => $this->trans('Log in, registration and password reset', [], 'Modules.M4pcontactwidget.Admin'),
            'account' => $this->trans('Customer account', [], 'Modules.M4pcontactwidget.Admin'),
            'other' => $this->trans('Other pages (e.g. blog, 404 page, sitemap)', [], 'Modules.M4pcontactwidget.Admin'),
        ];
        $options = [];
        foreach (array_keys(self::PAGE_GROUPS) as $group) {
            $options[] = ['id' => $group, 'name' => $labels[$group]];
        }

        return $options;
    }
}
