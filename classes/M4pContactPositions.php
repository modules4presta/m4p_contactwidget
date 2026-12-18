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

/**
 * Where the floating button sits at each screen width. The widths come from m4p_core (M4pCoreBreakpoints) when it
 * is enabled, plus the module's own extra widths; without it, from the module's own list. Each width stores its
 * corner, the two offsets of the anchored sides and whether the button shows there, keyed by the width's key.
 * The front reads them from a stylesheet generated from these values.
 */
class M4pContactPositions
{
    public const CFG_WIDTHS = 'M4P_CONTACTWIDGET_WIDTHS';
    public const CFG_POSITIONS = 'M4P_CONTACTWIDGET_POSITIONS';

    public const CORNERS = ['top-left', 'top-right', 'bottom-left', 'bottom-right'];
    public const MAX_Y_PX = 400;
    public const MAX_X_PX = 200;
    public const MAX_WIDTHS = 8;
    public const LABEL_MAX_CHARS = 32;
    public const WIDTH_MAX_PX = 3840;

    /** Below this width the module stylesheet draws the square button and the panel as a bottom sheet. */
    public const PHONE_LAYOUT_BELOW_PX = 576;

    /** The edge distance of the module stylesheet: 12 px on phones, 24 px from 576 px. */
    private const EDGE_PHONE_PX = 12;
    private const EDGE_PX = 24;

    public const ERROR_LABEL = 'label';
    public const ERROR_WIDTH = 'width';
    public const ERROR_UNIQUE = 'unique';
    public const ERROR_FIRST = 'first';
    public const ERROR_COUNT = 'count';
    public const ERROR_OFFSET = 'offset';
    public const ERROR_CORNER = 'corner';

    private const GENERATED_DIR = '/views/css/generated/';

    /**
     * The shared widths of m4p_core, or null when it is not enabled or too old to have them.
     *
     * @return array<int, array{key: string, label: string, min: int}>|null
     */
    public static function coreWidths(): ?array
    {
        if (!Module::isEnabled('m4p_core')) {
            return null;
        }
        Module::getInstanceByName('m4p_core');

        return class_exists('M4pCoreBreakpoints') ? M4pCoreBreakpoints::all() : null;
    }

    /**
     * Phone from 0, tablet from 720, computer from 1200 – the same as the defaults of m4p_core.
     *
     * @return array<int, array{key: string, label: string, min: int, extra: int}>
     */
    public static function defaultWidths(): array
    {
        $translator = Context::getContext()->getTranslator();

        return [
            ['key' => 'phone', 'label' => $translator->trans('Phone', [], 'Modules.M4pcontactwidget.Admin'), 'min' => 0, 'extra' => 0],
            ['key' => 'tablet', 'label' => $translator->trans('Tablet', [], 'Modules.M4pcontactwidget.Admin'), 'min' => 720, 'extra' => 0],
            ['key' => 'desktop', 'label' => $translator->trans('Computer', [], 'Modules.M4pcontactwidget.Admin'), 'min' => 1200, 'extra' => 0],
        ];
    }

    /**
     * The module's own widths: the whole list without m4p_core; with it, only those marked extra are used.
     *
     * @return array<int, array{key: string, label: string, min: int, extra: int}>
     */
    public static function ownWidths(): array
    {
        $stored = json_decode((string) Configuration::get(self::CFG_WIDTHS), true);
        if (!is_array($stored) || $stored === []) {
            return self::defaultWidths();
        }
        $widths = [];
        foreach ($stored as $row) {
            if (is_array($row) && isset($row['key'], $row['label'], $row['min'])) {
                $widths[] = ['key' => (string) $row['key'], 'label' => (string) $row['label'], 'min' => (int) $row['min'], 'extra' => (int) !empty($row['extra'])];
            }
        }

        return $widths ?: self::defaultWidths();
    }

    /**
     * @return array<string, array{corner: string, y: int, x: int, show: int}>
     */
    public static function storedPositions(): array
    {
        $stored = json_decode((string) Configuration::get(self::CFG_POSITIONS), true);

        return is_array($stored) ? $stored : [];
    }

    /**
     * The values the module stylesheet had before positions per width: bottom-right, 12 px on phones, 24 px wider.
     *
     * @return array{corner: string, y: int, x: int, show: int}
     */
    public static function defaultPosition(int $minWidthPx): array
    {
        $edge = $minWidthPx < self::PHONE_LAYOUT_BELOW_PX ? self::EDGE_PHONE_PX : self::EDGE_PX;

        return ['corner' => 'bottom-right', 'y' => $edge, 'x' => $edge, 'show' => 1];
    }

    /**
     * Every width in order with its position: source `core` (read-only here) or `own`.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function rows(): array
    {
        $core = self::coreWidths();
        $own = self::ownWidths();
        $rows = [];
        if ($core !== null) {
            $coreMins = array_column($core, 'min');
            foreach ($core as $width) {
                $rows[] = $width + ['source' => 'core', 'extra' => 0];
            }
            foreach ($own as $width) {
                if ($width['extra'] && !in_array($width['min'], $coreMins, true)) {
                    $rows[] = $width + ['source' => 'own'];
                }
            }
        } else {
            foreach ($own as $width) {
                $rows[] = $width + ['source' => 'own'];
            }
        }
        usort($rows, static function (array $a, array $b): int {
            return $a['min'] <=> $b['min'];
        });

        $positions = self::storedPositions();
        foreach ($rows as $i => $row) {
            $rows[$i] += self::cleanPosition($positions[$row['key']] ?? null, (int) $row['min']);
        }

        return $rows;
    }

    /**
     * @param mixed $position
     *
     * @return array{corner: string, y: int, x: int, show: int}
     */
    private static function cleanPosition($position, int $minWidthPx): array
    {
        $default = self::defaultPosition($minWidthPx);
        if (!is_array($position)) {
            return $default;
        }

        return [
            'corner' => in_array($position['corner'] ?? '', self::CORNERS, true) ? (string) $position['corner'] : $default['corner'],
            'y' => max(0, min(self::MAX_Y_PX, (int) ($position['y'] ?? $default['y']))),
            'x' => max(0, min(self::MAX_X_PX, (int) ($position['x'] ?? $default['x']))),
            'show' => isset($position['show']) ? (int) (bool) $position['show'] : 1,
        ];
    }

    /**
     * Reads the posted position editor and saves it; a form cut short before the marker after the widths changes
     * nothing.
     *
     * @param array<int|string, mixed> $raw name[<index>][key|source|extra|label|min|corner|top|right|bottom|left|show]
     *
     * @return string '' when saved or left alone, otherwise one of the ERROR_* codes
     */
    public static function saveInput(array $raw): string
    {
        $result = self::parse($raw);
        if ($result === null || $result['error'] !== '') {
            return $result['error'] ?? '';
        }
        Configuration::updateValue(self::CFG_WIDTHS, (string) json_encode($result['widths'], JSON_UNESCAPED_UNICODE));
        Configuration::updateValue(self::CFG_POSITIONS, (string) json_encode($result['positions'] + self::storedPositions()));

        return '';
    }

    /**
     * @param array<int|string, mixed> $raw
     *
     * @return string '' when the posted editor can be saved (or did not arrive), otherwise one of the ERROR_* codes
     */
    public static function check(array $raw): string
    {
        $result = self::parse($raw);

        return $result === null ? '' : $result['error'];
    }

    /**
     * @param array<int|string, mixed> $raw
     *
     * @return array{error: string, widths: array<int, array<string, mixed>>, positions: array<string, array<string, mixed>>}|null
     *         null when the marker after the widths did not arrive
     */
    private static function parse(array $raw): ?array
    {
        if (!isset($raw['_sent'])) {
            return null;
        }
        unset($raw['_sent']);
        $fail = static function (string $code): array {
            return ['error' => $code, 'widths' => [], 'positions' => []];
        };

        $core = self::coreWidths();
        $coreKeys = $core !== null ? array_column($core, 'key') : [];
        $taken = $coreKeys;
        if ($core !== null) {
            foreach (self::ownWidths() as $width) {
                if (!$width['extra']) {
                    $taken[] = $width['key'];
                }
            }
        }
        $own = [];
        $positions = [];
        $mins = $core !== null ? array_column($core, 'min') : [];

        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $corner = (string) ($row['corner'] ?? '');
            if (!in_array($corner, self::CORNERS, true)) {
                return $fail(self::ERROR_CORNER);
            }
            [$vSide, $hSide] = explode('-', $corner);
            $y = trim((string) ($row[$vSide] ?? ''));
            $x = trim((string) ($row[$hSide] ?? ''));
            if (!preg_match('/^\d+$/', $y) || !preg_match('/^\d+$/', $x) || (int) $y > self::MAX_Y_PX || (int) $x > self::MAX_X_PX) {
                return $fail(self::ERROR_OFFSET);
            }
            $position = ['corner' => $corner, 'y' => (int) $y, 'x' => (int) $x, 'show' => (int) !empty($row['show'])];

            $key = (string) ($row['key'] ?? '');
            if (($row['source'] ?? '') === 'core' && in_array($key, $coreKeys, true)) {
                $positions[$key] = $position;
                continue;
            }

            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '' || Tools::strlen($label) > self::LABEL_MAX_CHARS || !Validate::isGenericName($label)) {
                return $fail(self::ERROR_LABEL);
            }
            $min = trim((string) ($row['min'] ?? ''));
            if (!preg_match('/^\d+$/', $min) || (int) $min > self::WIDTH_MAX_PX) {
                return $fail(self::ERROR_WIDTH);
            }
            if (in_array((int) $min, $mins, true)) {
                return $fail(self::ERROR_UNIQUE);
            }
            $mins[] = (int) $min;
            $key = self::uniqueKey(self::isKey($key) ? $key : self::slug($label), $taken);
            $taken[] = $key;
            $own[] = ['key' => $key, 'label' => $label, 'min' => (int) $min, 'extra' => $core !== null ? 1 : (int) !empty($row['extra'])];
            $positions[$key] = $position;
        }

        if (!in_array(0, $mins, true)) {
            return $fail(self::ERROR_FIRST);
        }
        if (count($mins) > self::MAX_WIDTHS) {
            return $fail(self::ERROR_COUNT);
        }

        if ($core !== null) {
            // The base widths stay for the day m4p_core is switched off; only the extra ones come from the form.
            foreach (self::ownWidths() as $width) {
                if (!$width['extra']) {
                    array_unshift($own, $width);
                }
            }
        }
        usort($own, static function (array $a, array $b): int {
            return $a['min'] <=> $b['min'];
        });

        return ['error' => '', 'widths' => $own, 'positions' => $positions];
    }

    /**
     * Writes the positions of the first width (the phone) from the old setting "distance from the bottom on phones".
     */
    public static function migrateOffsetMobile(int $offsetPx): void
    {
        if (Configuration::hasKey(self::CFG_POSITIONS)) {
            return;
        }
        $rows = self::rows();
        $first = $rows[0];
        $position = self::defaultPosition((int) $first['min']);
        $position['y'] = max(0, min(self::MAX_Y_PX, $position['y'] + $offsetPx));
        Configuration::updateValue(self::CFG_POSITIONS, (string) json_encode([$first['key'] => $position]));
    }

    /**
     * One media range per width, so a width never inherits from the previous one.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public static function css(array $rows): string
    {
        $css = '';
        foreach (array_values($rows) as $i => $row) {
            $conditions = [];
            if ((int) $row['min'] > 0) {
                $conditions[] = '(min-width: ' . (int) $row['min'] . 'px)';
            }
            if (isset($rows[$i + 1])) {
                $conditions[] = '(max-width: ' . ((int) $rows[$i + 1]['min'] - 0.02) . 'px)';
            }
            [$vSide, $hSide] = explode('-', (string) $row['corner']);
            $y = (int) $row['y'];
            $x = (int) $row['x'];
            $rules = '.m4p-contact-widget{'
                . 'top:' . ($vSide === 'top' ? 'calc(' . $y . 'px + env(safe-area-inset-top, 0px))' : 'auto') . ';'
                . 'bottom:' . ($vSide === 'bottom' ? 'calc(' . $y . 'px + var(--m4p-contact-offset, 0px) + env(safe-area-inset-bottom, 0px))' : 'auto') . ';'
                . 'left:' . ($hSide === 'left' ? $x . 'px' : 'auto') . ';'
                . 'right:' . ($hSide === 'right' ? $x . 'px' : 'auto') . ';'
                . 'justify-items:' . ($hSide === 'left' ? 'start' : 'end') . '}'
                . '.m4p-contact-widget .m4p-contact-widget__fab{order:' . ($vSide === 'top' ? '-1' : '0') . '}';
            if (!(int) $row['show']) {
                $rules .= '.m4p-contact-widget .m4p-contact-widget__fab,.m4p-contact-widget .m4p-contact-widget__bubble{display:none}';
            }
            $css .= $conditions ? '@media ' . implode(' and ', $conditions) . '{' . $rules . '}' . "\n" : $rules . "\n";
        }

        return $css;
    }

    /**
     * The stylesheet of the current values for the shop, written when it is missing (after a save the values and so
     * the name change); null when it cannot be written.
     *
     * @return string|null path relative to the shop root
     */
    public static function stylesheet(string $moduleName, string $moduleDir, int $idShop): ?string
    {
        $css = self::css(self::rows());
        $name = 'positions-' . $idShop . '-' . Tools::substr(md5($css), 0, 12) . '.css';
        $dir = $moduleDir . self::GENERATED_DIR;
        if (!is_file($dir . $name)) {
            if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
                return null;
            }
            if (@file_put_contents($dir . $name, "/* m4p_contactwidget – generated from the button positions, do not edit */\n" . $css, LOCK_EX) === false) {
                PrestaShopLogger::addLog('m4p_contactwidget: cannot write ' . $dir . $name, 2);

                return null;
            }
            foreach (glob($dir . 'positions-' . $idShop . '-*.css') ?: [] as $old) {
                if (basename($old) !== $name) {
                    @unlink($old);
                }
            }
        }

        return 'modules/' . $moduleName . self::GENERATED_DIR . $name;
    }

    /**
     * Proportions of the page sketch in the back office: a phone, a tablet or a computer screen.
     *
     * @return array{0: int, 1: int}
     */
    public static function viewport(int $minWidthPx, ?int $nextMinWidthPx): array
    {
        if ($minWidthPx === 0) {
            return [390, 844];
        }
        $width = $nextMinWidthPx !== null ? (int) (($minWidthPx + $nextMinWidthPx) / 2) : max($minWidthPx + 240, 1440);

        return $width < 1100 ? [$width, (int) ($width * 1.33)] : [$width, (int) ($width * 0.625)];
    }

    /**
     * Size of the button at a width: the square phone button, or the labelled one.
     *
     * @return array{0: int, 1: int}
     */
    public static function targetSize(int $minWidthPx): array
    {
        return $minWidthPx < self::PHONE_LAYOUT_BELOW_PX ? [52, 52] : [150, 52];
    }

    private static function isKey(string $key): bool
    {
        return (bool) preg_match('/^[a-z0-9][a-z0-9-]{0,31}$/', $key);
    }

    private static function slug(string $text): string
    {
        $slug = trim((string) preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) Tools::str2url($text))), '-');

        return Tools::substr($slug, 0, 32) ?: 'width';
    }

    /**
     * @param string[] $taken
     */
    private static function uniqueKey(string $key, array $taken): string
    {
        $candidate = $key;
        for ($suffix = 2; in_array($candidate, $taken, true); ++$suffix) {
            $candidate = $key . '-' . $suffix;
        }

        return $candidate;
    }
}
