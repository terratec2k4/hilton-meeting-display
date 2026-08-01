<?php
namespace HMD\Modules\Templates;

defined('ABSPATH') || exit;

final class TemplateRepository {
    private const OPTION_KEY = 'hmd_templates';

    public static function all(): array {
        $templates = get_option(self::OPTION_KEY, []);
        if (!is_array($templates)) return [];
        $out = [];
        foreach ($templates as $key => $template) {
            if (!is_array($template)) continue;
            $id = (string)($template['id'] ?? $key);
            if ($id === '') continue;
            $template['id'] = $id;
            $out[$id] = $template;
        }
        return $out;
    }

    public static function find(string $id): ?array {
        $all = self::all();
        return $all[$id] ?? null;
    }

    public static function put(array $template): void {
        $all = self::all();
        $all[(string)$template['id']] = $template;
        update_option(self::OPTION_KEY, $all, false);
    }

    public static function delete(string $id): bool {
        $all = self::all();
        if (!isset($all[$id])) return false;
        unset($all[$id]);
        update_option(self::OPTION_KEY, $all, false);
        return true;
    }
}
