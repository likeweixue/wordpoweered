<?php
/**
 * 视图渲染器
 */

declare(strict_types=1);

namespace App\Core;

class View
{
    /**
     * 渲染视图
     * @param string $view 视图路径（相对 views 目录，不含 .php）
     * @param array $data 传入变量
     */
    public static function render(string $view, array $data = [], ?string $layout = null): void
    {
        extract($data, EXTR_SKIP);
        $viewFile = $view . '.php';

        if ($layout !== null) {
            $layoutFile = $layout . '.php';
            ob_start();
            require $viewFile;
            $content = ob_get_clean();
            require $layoutFile;
        } else {
            require $viewFile;
        }
    }
}
