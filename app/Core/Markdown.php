<?php
/**
 * Markdown 解析器（轻量实现，无外部依赖）
 * 支持：标题、粗体、斜体、删除线、行内代码、代码块、链接、图片、列表、引用、表格、分隔线
 */

declare(strict_types=1);

namespace App\Core;

class Markdown
{
    public static function parse(string $text): string
    {
        $text = self::normalize($text);

        // 提取代码块，防止内部内容被后续规则干扰
        $codeBlocks = [];
        $text = preg_replace_callback('/```(\w*)\n?(.*?)```/s', function ($m) use (&$codeBlocks) {
            $lang = $m[1] ?: '';
            $codeBlocks[] = '<pre><code class="language-' . $lang . '">' . e(trim($m[2])) . '</code></pre>';
            return "\n\x1ACODEBLOCK" . (count($codeBlocks) - 1) . "\x1A\n";
        }, $text);

        // 行内代码（先于其它行内规则处理）
        $text = preg_replace_callback('/`([^`]+)`/', function ($m) {
            return '<code>' . e($m[1]) . '</code>';
        }, $text);

        // 标题
        $text = preg_replace('/^######\s+(.+)$/m', '<h6>$1</h6>', $text);
        $text = preg_replace('/^#####\s+(.+)$/m', '<h5>$1</h5>', $text);
        $text = preg_replace('/^####\s+(.+)$/m', '<h4>$1</h4>', $text);
        $text = preg_replace('/^###\s+(.+)$/m', '<h3>$1</h3>', $text);
        $text = preg_replace('/^##\s+(.+)$/m', '<h2>$1</h2>', $text);
        $text = preg_replace('/^#\s+(.+)$/m', '<h1>$1</h1>', $text);

        // 分隔线
        $text = preg_replace('/^\s*([-*_])\s*(?:\1\s*){2,}$/m', '<hr>', $text);

        // 图片（先于链接处理）
        $text = preg_replace('/!\[([^\]]*)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/', '<img src="$2" alt="$1" title="$3">', $text);

        // 链接
        $text = preg_replace('/\[([^\]]+)\]\(([^)\s]+)(?:\s+"([^"]*)")?\)/', '<a href="$2" title="$3">$1</a>', $text);

        // 粗体、斜体、删除线
        $text = preg_replace('/\*\*([^*]+)\*\*/', '<strong>$1</strong>', $text);
        $text = preg_replace('/__([^_]+)__/', '<strong>$1</strong>', $text);
        $text = preg_replace('/(?<!\*)\*([^*]+)\*(?!\*)/', '<em>$1</em>', $text);
        $text = preg_replace('/(?<!_)_([^_]+)_(?!_)/', '<em>$1</em>', $text);
        $text = preg_replace('/~~([^~]+)~~/', '<del>$1</del>', $text);

        // 表格
        $text = self::parseTable($text);

        // 引用
        $text = preg_replace_callback('/(^|\n)((?:>\s?.+\n?)+)/', function ($m) {
            $lines = explode("\n", trim($m[2]));
            $content = '';
            foreach ($lines as $line) {
                $content .= preg_replace('/^>\s?/', '', $line) . "\n";
            }
            return $m[1] . '<blockquote>' . trim($content) . '</blockquote>';
        }, $text);

        // 无序列表
        $text = preg_replace_callback('/(^|\n)((?:[ \t]*[-*+]\s+.+\n?)+)/', function ($m) {
            return $m[1] . self::parseList($m[2], 'ul');
        }, $text);

        // 有序列表
        $text = preg_replace_callback('/(^|\n)((?:\s*\d+\.\s+.+\n?)+)/', function ($m) {
            return $m[1] . self::parseList($m[2], 'ol');
        }, $text);

        // 段落
        $text = preg_replace('/\n{2,}/', "\n\n", $text);
        $blocks = preg_split('/\n\n+/', trim($text));
        $result = [];
        foreach ($blocks as $block) {
            $block = trim($block);
            if ($block === '') {
                continue;
            }
            if (preg_match('/^<(h[1-6]|hr|ul|ol|blockquote|pre|table|div)/', $block)) {
                $result[] = $block;
            } else {
                // 单个换行转 <br>
                $result[] = '<p>' . str_replace("\n", '<br>', $block) . '</p>';
            }
        }

        $text = implode("\n", $result);

        // 还原代码块
        $text = preg_replace_callback('/\x1ACODEBLOCK(\d+)\x1A/', function ($m) use ($codeBlocks) {
            return $codeBlocks[(int)$m[1]];
        }, $text);

        return $text;
    }

    private static function normalize(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        return $text;
    }

    private static function parseList(string $list, string $type): string
    {
        $lines = explode("\n", trim($list));
        $items = [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }
            $content = preg_replace('/^([-*+]|\d+\.)\s+/', '', $line);
            $items[] = '<li>' . $content . '</li>';
        }
        return '<' . $type . '>' . implode('', $items) . '</' . $type . '>';
    }

    private static function parseTable(string $text): string
    {
        return preg_replace_callback('/(^\s*\|.+\|\s*$\n)(^\s*\|[\s:|-]+\|\s*$\n)((?:\s*\|.+\|\s*$\n?)+)/m', function ($m) {
            $headerLine = trim($m[1]);
            $bodyLines = trim($m[3]);

            $cells = explode('|', trim($headerLine, '|'));
            $header = '<tr><th>' . implode('</th><th>', array_map('trim', $cells)) . '</th></tr>';

            $rows = '';
            foreach (explode("\n", $bodyLines) as $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $c = explode('|', trim($line, '|'));
                $rows .= '<tr><td>' . implode('</td><td>', array_map('trim', $c)) . '</td></tr>';
            }
            return '<table><thead>' . $header . '</thead><tbody>' . $rows . '</tbody></table>';
        }, $text);
    }
}
