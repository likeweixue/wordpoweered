<?php
/**
 * 易文本（YiText / 易文本）解析器
 * 基于中文拼音首字母的轻量标记语言，行首「拼音首字母 + 空格 + 内容」触发。
 * 语法参考：https://github.com/likeweixue/yiwenben
 */

declare(strict_types=1);

namespace App\Core;

class YiText
{
    public static function parse(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $lines = explode("\n", $text);

        $html = [];
        $i = 0;
        $n = count($lines);
        $footnotes = [];

        while ($i < $n) {
            $line = rtrim($lines[$i]);
            $i++;

            // 空行
            if (trim($line) === '') {
                $html[] = '';
                continue;
            }

            // 代码块 dmk / dm
            if (preg_match('/^(dmk|dm)(?:\s+([a-z0-9]+))?\s*$/i', trim($line), $m)) {
                $lang = $m[2] ?? '';
                $code = [];
                while ($i < $n && !preg_match('/^(dmk|dm)\s*$/i', trim($lines[$i]))) {
                    $code[] = $lines[$i];
                    $i++;
                }
                $i++; // 跳过闭合标记
                $html[] = '<pre><code class="language-' . e($lang) . '">' . e(implode("\n", $code)) . '</code></pre>';
                continue;
            }

            // 折叠 zd 标题 / zd
            if (preg_match('/^zd(?:\s+(.+))?\s*$/i', trim($line), $m)) {
                $title = $m[1] ?? '展开';
                $body = [];
                while ($i < $n && !preg_match('/^zd\s*$/i', trim($lines[$i]))) {
                    $body[] = self::inline($lines[$i]);
                    $i++;
                }
                $i++; // 跳过闭合
                $html[] = '<details><summary>' . e($title) . '</summary>' . implode('<br>', $body) . '</details>';
                continue;
            }

            // 分割线类
            $first = trim($line);
            if ($first === 'fgx' || preg_match('/^(-{3,}|={3,}|·{3,}|~{3,})$/u', $first)) {
                $html[] = '<hr>';
                continue;
            }
            if ($first === 'hh') { $html[] = '<br>'; continue; }
            if ($first === 'fy') { $html[] = '<div class="page-break"></div>'; continue; }
            if ($first === 'sj') { $html[] = '<span class="timestamp">' . date('Y-m-d H:i:s') . '</span>'; continue; }

            // 标题 yi/er/san/si/wu/liu/qi/ba/jiu/shi
            if (preg_match('/^(yi|er|san|si|wu|liu|qi|ba|jiu|shi)\s+(.+)$/i', $line, $m)) {
                $level = self::titleLevel($m[1]);
                $html[] = '<h' . $level . ' id="yit-' . count($html) . '">' . self::inline($m[2]) . '</h' . $level . '>';
                continue;
            }

            // 无序列表 wxlb / d
            if (preg_match('/^(wxlb|d)\s+(.+)$/i', $line, $m)) {
                $html[] = '<ul><li>' . self::inline($m[2]) . '</li></ul>';
                continue;
            }
            // 有序列表 yxlb
            if (preg_match('/^yxlb\s+(.+)$/i', $line, $m)) {
                $html[] = '<ol><li>' . self::inline($m[1]) . '</li></ol>';
                continue;
            }
            // 任务列表 rw
            if (preg_match('/^rw\s+(.+)$/i', $line, $m)) {
                $html[] = '<div class="task-item"><input type="checkbox" disabled> ' . self::inline($m[1]) . '</div>';
                continue;
            }

            // 表格（Markdown 管道语法）
            if (str_starts_with(trim($line), '|')) {
                $tableLines = [];
                $tableLines[] = $line;
                while ($i < $n && str_starts_with(trim($lines[$i]), '|')) {
                    $tableLines[] = $lines[$i];
                    $i++;
                }
                $html[] = self::parseTable($tableLines);
                continue;
            }

            // 提示框 tsk
            if (preg_match('/^tsk(?:\s+(info|success|warn|danger))?\s*(.*)$/i', $line, $m)) {
                $type = $m[1] ?: 'info';
                $content = $m[2] ?? '';
                $html[] = '<div class="alert-box alert-' . e($type) . '">' . self::inline($content) . '</div>';
                continue;
            }

            // 引用 yy
            if (preg_match('/^yy\s+(.+)$/i', $line, $m)) {
                $html[] = '<blockquote>' . self::inline($m[1]) . '</blockquote>';
                continue;
            }

            // 目录 ml
            if (preg_match('/^ml\s*$/i', trim($line))) {
                $html[] = '<div class="yit-toc">（目录）</div>';
                continue;
            }

            // 竖排 shu / heng（简化为普通段落）
            if (preg_match('/^(shu|heng)(?:\s+(.+))?$/i', trim($line))) {
                continue;
            }

            // 颜色 ys
            if (preg_match('/^ys(#?[0-9a-fA-F]{3,8}|rgb\([^)]+\)|\d+,\d+,\d+)\s+(.+)$/i', $line, $m)) {
                $color = self::parseColor($m[1]);
                if ($color !== null) {
                    $html[] = '<p style="color:' . $color . '">' . self::inline($m[2]) . '</p>';
                    continue;
                }
            }

            // 字号 zh
            if (preg_match('/^zh([0-9]+)\s+(.+)$/i', $line, $m)) {
                $em = 1 + 0.35 * (int)$m[1];
                $html[] = '<p style="font-size:' . $em . 'em">' . self::inline($m[2]) . '</p>';
                continue;
            }

            // 对齐 jzuo/jzong/jyou（别名 kz/zj/ky）
            if (preg_match('/^(jzuo|kz)\s+(.+)$/i', $line, $m)) { $html[] = '<p style="text-align:left">' . self::inline($m[2]) . '</p>'; continue; }
            if (preg_match('/^(jzong|zj)\s+(.+)$/i', $line, $m)) { $html[] = '<p style="text-align:center">' . self::inline($m[2]) . '</p>'; continue; }
            if (preg_match('/^(jyou|ky)\s+(.+)$/i', $line, $m)) { $html[] = '<p style="text-align:right">' . self::inline($m[2]) . '</p>'; continue; }

            // 图片/视频/音频/附件链接（整行）
            if (preg_match('/^(tplj|tclj|zplj)\s+(.+)$/i', $line, $m)) {
                $parts = explode('|', $m[2], 2);
                $alt = count($parts) === 2 ? $parts[0] : '';
                $src = count($parts) === 2 ? $parts[1] : $parts[0];
                $html[] = '<img src="' . e(trim($src)) . '" alt="' . e(trim($alt)) . '">';
                continue;
            }
            if (preg_match('/^splj\s+(.+)$/i', $line, $m)) {
                $parts = explode('|', $m[1], 2);
                $src = count($parts) === 2 ? $parts[1] : $parts[0];
                $html[] = '<video controls src="' . e(trim($src)) . '"></video>';
                continue;
            }
            if (preg_match('/^yplj\s+(.+)$/i', $line, $m)) {
                $parts = explode('|', $m[1], 2);
                $src = count($parts) === 2 ? $parts[1] : $parts[0];
                $html[] = '<audio controls src="' . e(trim($src)) . '"></audio>';
                continue;
            }
            if (preg_match('/^fjlj\s+(.+)$/i', $line, $m)) {
                $parts = explode('|', $m[1], 2);
                $name = count($parts) === 2 ? $parts[0] : '附件';
                $src = count($parts) === 2 ? $parts[1] : $parts[0];
                $html[] = '<a href="' . e(trim($src)) . '" class="attachment-link">📎 ' . e(trim($name)) . '</a>';
                continue;
            }

            // 脚注 jz
            if (preg_match('/^jz\s+(.+)$/i', $line, $m)) {
                $footnotes[] = $m[1];
                $html[] = '<sup class="footnote-ref">[' . count($footnotes) . ']</sup>';
                continue;
            }

            // 普通段落
            $html[] = '<p>' . self::inline($line) . '</p>';
        }

        $result = implode("\n", $html);

        // 脚注汇总
        if ($footnotes) {
            $result .= '<div class="footnotes"><hr><ol>';
            foreach ($footnotes as $fn) {
                $result .= '<li>' . self::inline($fn) . '</li>';
            }
            $result .= '</ol></div>';
        }

        return $result;
    }

    /** 行内样式 */
    private static function inline(string $text): string
    {
        $text = e($text);
        // 链接 lj 文字|地址
        $text = preg_replace('/\blj\s+([^|]+)\|(\S+)/u', '<a href="$2">$1</a>', $text);
        // 行内样式（jc 加粗、xt 斜体、xhx 下划线、scx/sc 删除线、gl 高亮、sb 上标、xb 下标）
        $text = preg_replace('/\bscx\s+([^\s]+)/u', '<del>$1</del>', $text);
        $text = preg_replace('/\bsc\s+([^\s]+)/u', '<del>$1</del>', $text);
        $text = preg_replace('/\bjc\s+([^\s]+)/u', '<strong>$1</strong>', $text);
        $text = preg_replace('/\bxt\s+([^\s]+)/u', '<em>$1</em>', $text);
        $text = preg_replace('/\bxhx\s+([^\s]+)/u', '<u>$1</u>', $text);
        $text = preg_replace('/\bgl\s+([^\s]+)/u', '<mark>$1</mark>', $text);
        $text = preg_replace('/\bsb\s+([^\s]+)/u', '<sup>$1</sup>', $text);
        $text = preg_replace('/\bxb\s+([^\s]+)/u', '<sub>$1</sub>', $text);
        return $text;
    }

    private static function titleLevel(string $pinyin): int
    {
        $map = ['yi' => 1, 'er' => 2, 'san' => 3, 'si' => 4, 'wu' => 5, 'liu' => 6, 'qi' => 6, 'ba' => 6, 'jiu' => 6, 'shi' => 6];
        return $map[strtolower($pinyin)] ?? 1;
    }

    private static function parseTable(array $lines): string
    {
        if (count($lines) < 2) {
            return '<p>' . self::inline(implode(' ', $lines)) . '</p>';
        }
        $header = explode('|', trim($lines[0], '|'));
        $header = array_map('trim', $header);
        $html = '<table><thead><tr>';
        foreach ($header as $h) {
            $html .= '<th>' . self::inline($h) . '</th>';
        }
        $html .= '</tr></thead><tbody>';
        for ($i = 2; $i < count($lines); $i++) {
            $cells = explode('|', trim($lines[$i], '|'));
            $cells = array_map('trim', $cells);
            $html .= '<tr>';
            foreach ($cells as $c) {
                $html .= '<td>' . self::inline($c) . '</td>';
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';
        return $html;
    }

    private static function parseColor(string $v): ?string
    {
        if (str_starts_with($v, '#')) {
            return $v;
        }
        if (preg_match('/^rgb/', $v)) {
            return $v;
        }
        if (preg_match('/^\d+,\d+,\d+$/', $v)) {
            return 'rgb(' . $v . ')';
        }
        return null;
    }
}
