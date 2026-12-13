<?php

declare(strict_types=1);

namespace MarsBattle\View;

use RuntimeException;

/**
 * Rendert PHP-Templates aus /templates. Templates erhalten ihre Daten als
 * Variablen und geben Werte ausschließlich über e() bzw. BbCode::render() aus.
 */
final class View
{
    /** @var array<string, mixed> Daten, die jedem Template zur Verfügung stehen */
    private array $shared = [];

    public function __construct(private readonly string $directory) {}

    public function share(string $key, mixed $value): void
    {
        $this->shared[$key] = $value;
    }

    /** @param array<string, mixed> $data */
    public function render(string $template, array $data = [], ?string $layout = null): string
    {
        $content = $this->renderFile($template, $data);
        if ($layout === null) {
            return $content;
        }

        return $this->renderFile('layout/' . $layout, [...$data, 'content' => $content]);
    }

    /** @param array<string, mixed> $data */
    public function partial(string $template, array $data = []): string
    {
        return $this->renderFile($template, $data);
    }

    /** @param array<string, mixed> $data */
    private function renderFile(string $template, array $data): string
    {
        if (preg_match('#^[a-z0-9_/\-]+$#', $template) !== 1) {
            throw new RuntimeException('Ungültiger Templatename: ' . $template);
        }
        // Längere Texte (Regeln, Impressum, Wiki-Prosa) gibt es als eigene Sprachfassung: vorlage.en.php.
        $file = $this->directory . '/' . $template . '.' . \MarsBattle\I18n\Translator::current()->locale() . '.php';
        if (!is_file($file)) {
            $file = $this->directory . '/' . $template . '.php';
        }
        if (!is_file($file)) {
            throw new RuntimeException('Template nicht gefunden: ' . $template);
        }

        $view = $this;
        $render = static function (string $__file, array $__data) use ($view): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                include $__file;
            } catch (\Throwable $exception) {
                ob_end_clean();
                throw $exception;
            }

            return (string) ob_get_clean();
        };

        return $render($file, [...$this->shared, ...$data, 'view' => $view]);
    }
}
