<?php
class View
{
    public static function render(string $view, array $vars = [], string $layout = 'main'): void
    {
        $content = self::fetch($view, $vars);
        if ($layout === '') { echo $content; return; }
        extract($vars, EXTR_SKIP);
        include APP . '/views/layout/' . $layout . '.php';
    }

    public static function fetch(string $view, array $vars = []): string
    {
        $file = APP . '/views/' . $view . '.php';
        if (!is_file($file)) throw new RuntimeException('View not found: ' . $view);
        extract($vars, EXTR_SKIP);
        ob_start();
        include $file;
        return ob_get_clean();
    }

    public static function partial(string $view, array $vars = []): void { echo self::fetch('partials/' . $view, $vars); }
}

abstract class Controller
{
    protected function render(string $view, array $vars = []): void { View::render($view, $vars); }

    protected function project(int $id, string $perm = 'projects.view'): array
    {
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$id]);
        if (!$p) { http_response_code(404); View::render('partials/notfound', ['title' => '404']); exit; }
        require_perm($perm, $id);
        return $p;
    }

    /** Collect whitelisted fields from POST */
    protected function fields(array $names): array
    {
        $o = [];
        foreach ($names as $n) {
            $v = $_POST[$n] ?? null;
            if (is_string($v)) $v = trim($v);
            $o[$n] = ($v === '' ? null : $v);
        }
        return $o;
    }
}
