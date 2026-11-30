<?php
/**
 * BBCode 解析器（轻量实现，无外部依赖）
 * 支持常用 BBCode 标签。
 */

declare(strict_types=1);

namespace App\Core;

class Bbcode
{
    public static function parse(string $text): string
    {
        $text = e($text);

        // 代码块（先处理，避免内部标签被解析）
        $text = preg_replace_callback('/\[code(?:=([a-z0-9]+))?\](.*?)\[\/code\]/is', function ($m) {
            $lang = $m[1] ?? '';
            $code = html_entity_decode($m[2], ENT_QUOTES, 'UTF-8');
            return '<pre><code class="language-' . $lang . '">' . e($code) . '</code></pre>';
        }, $text);

        // 行内标签
        $replacements = [
            '/\[b\](.*?)\[\/b\]/is'        => '<strong>$1</strong>',
            '/\[i\](.*?)\[\/i\]/is'        => '<em>$1</em>',
            '/\[u\](.*?)\[\/u\]/is'        => '<u>$1</u>',
            '/\[s\](.*?)\[\/s\]/is'        => '<del>$1</del>',
            '/\[del\](.*?)\[\/del\]/is'    => '<del>$1</del>',
            '/\[color=([^\]]+)\](.*?)\[\/color\]/is' => '<span style="color:$1">$2</span>',
            '/\[size=([0-9]+)\](.*?)\[\/size\]/is'   => '<span style="font-size:$1px">$2</span>',
            '/\[quote\](.*?)\[\/quote\]/is' => '<blockquote>$1</blockquote>',
            '/\[center\](.*?)\[\/center\]/is' => '<div style="text-align:center">$1</div>',
            '/\[url\](.*?)\[\/url\]/is'    => '<a href="$1">$1</a>',
            '/\[url=([^\]]+)\](.*?)\[\/url\]/is' => '<a href="$1">$2</a>',
            '/\[img\](.*?)\[\/img\]/is'    => '<img src="$1">',
        ];
        $text = preg_replace(array_keys($replacements), array_values($replacements), $text);

        // 列表
        $text = self::parseList($text);

        // 换行
        $text = nl2br($text);

        return $text;
    }

    private static function parseList(string $text): string
    {
        // [list] ... [*] ... [/list]
        $text = preg_replace_callback('/\[list\](.*?)\[\/list\]/is', function ($m) {
            $content = $m[1];
            $items = preg_split('/\[\*\]/', $content);
            $html = '<ul>';
            foreach ($items as $item) {
                $item = trim($item);
                if ($item !== '') {
                    $html .= '<li>' . $item . '</li>';
                }
            }
            return $html . '</ul>';
        }, $text);

        // [list=1] 有序
        $text = preg_replace_callback('/\[list=1\](.*?)\[\/list\]/is', function ($m) {
            $content = $m[1];
            $items = preg_split('/\[\*\]/', $content);
            $html = '<ol>';
            foreach ($items as $item) {
                $item = trim($item);
                if ($item !== '') {
                    $html .= '<li>' . $item . '</li>';
                }
            }
            return $html . '</ol>';
        }, $text);

        return $text;
    }
}
