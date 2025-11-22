<?php
// frontend/php-helpers.php
// Small, safe helper functions used by frontend templates.
// Drop this file into your frontend/ folder and `require_once 'php-helpers.php'` near the top of pages.

// --- HTML escape helper (safe) ---


if (!function_exists('e')) {
    /**
     * Escape string for HTML output.
     * @param mixed $s
     * @return string
     */
    function e($s) {
        return htmlspecialchars($s ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

// --- Short text / excerpt helper ---
if (!function_exists('short_text')) {
    /**
     * Strip tags and shorten text safely, preserving multibyte characters.
     * @param string $html
     * @param int $len
     * @return string
     */
    function short_text($html, $len = 140) {
        $text = trim(strip_tags($html ?? ''));
        if (mb_strlen($text) <= $len) return $text;
        return mb_substr($text, 0, $len - 1) . '…';
    }
}

// --- Slug generator (safe, ASCII transliteration) ---
if (!function_exists('make_slug')) {
    /**
     * Generate a URL-friendly slug from a string.
     * Uses iconv for transliteration if available.
     * @param string $text
     * @return string
     */
    function make_slug($text) {
        $text = (string)$text;
        // transliterate if possible
        if (function_exists('iconv')) {
            $trans = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if ($trans !== false) $text = $trans;
        }
        // remove unwanted characters
        $text = preg_replace('/[^A-Za-z0-9\/ _-]/', '', $text);
        $text = trim($text);
        // replace spaces and slashes with dash
        $text = preg_replace('/[\/ _]+/', '-', $text);
        $text = strtolower($text);
        $text = preg_replace('/-+/', '-', $text);
        $text = trim($text, '-');
        return $text === '' ? 'article-' . time() : $text;
    }
}

// --- Ensure unique slug (requires PDO $pdo) ---
if (!function_exists('unique_slug')) {
    /**
     * Ensure slug is unique in the articles table. Appends -2, -3 etc as needed.
     * Requires a PDO instance in scope (passed or global).
     *
     * @param PDO $pdo
     * @param string $baseSlug
     * @param int|null $excludeId optional article id to exclude (when editing)
     * @return string unique slug
     */
    function unique_slug(PDO $pdo, $baseSlug, $excludeId = null) {
        $slug = $baseSlug;
        $i = 1;
        while (true) {
            if ($excludeId) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE slug = :slug AND id != :id");
                $stmt->execute([':slug' => $slug, ':id' => $excludeId]);
            } else {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM articles WHERE slug = :slug");
                $stmt->execute([':slug' => $slug]);
            }
            $count = (int)$stmt->fetchColumn();
            if ($count === 0) return $slug;
            $i++;
            $slug = $baseSlug . '-' . $i;
        }
    }
}

// --- Section URL helper ---
if (!function_exists('section_url')) {
    /**
     * Return frontend URL for a section slug.
     * Adjust the base path if your front-end lives elsewhere.
     * @param string $sectionSlug
     * @return string
     */
    function section_url($sectionSlug) {
        // if your frontend lives under /frontend/, keep that prefix; adjust if needed
        $prefix = '/frontend/';
        return rtrim($prefix, '/') . '/' . ltrim($sectionSlug, '/') . '.php';
    }
}

// --- Flash helper (simple session flash) ---
if (!function_exists('flash')) {
    /**
     * Simple session flash message helper.
     * flash('set', 'Message here') to set, flash('get') to retrieve and clear.
     */
    function flash($op, $msg = null) {
        if (session_status() === PHP_SESSION_NONE) @session_start();
        if ($op === 'set' && $msg !== null) {
            $_SESSION['_flash_message'] = $msg;
            return true;
        }
        if ($op === 'get') {
            $m = $_SESSION['_flash_message'] ?? null;
            if (isset($_SESSION['_flash_message'])) unset($_SESSION['_flash_message']);
            return $m;
        }
        return null;
    }
}

// --- Optional debug helper (prints arrays nicely; no output if DEBUG constant not true) ---
if (!function_exists('debug_print')) {
    /**
     * Prints debug data only when APP_DEBUG constant is defined and true.
     * Defensive: checks defined() first to avoid undefined constant errors.
     */
    function debug_print($var) {
        if (!defined('APP_DEBUG') || !APP_DEBUG) {
            return;
        }
        echo '<pre style="background:#f4f4f4;border:1px solid #ddd;padding:8px;">';
        print_r($var);
        echo '</pre>';
    }
}

