<?php
class View
{
    public static function render(string $template, array $data = [], string $layout = 'main'): void
    {
        extract($data);

        ob_start();
        $templateFile = __DIR__ . '/../../views/' . $template . '.php';
        if (file_exists($templateFile)) {
            require $templateFile;
        } else {
            throw new Exception("View template not found: $template");
        }
        $content = ob_get_clean();

        require __DIR__ . '/../../views/layouts/' . $layout . '.php';
    }

    public static function partial(string $name, array $data = []): void
    {
        extract($data);
        $file = __DIR__ . '/../../views/partials/' . $name . '.php';
        if (file_exists($file)) {
            require $file;
        }
    }
}
