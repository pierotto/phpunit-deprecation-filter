<?php

declare(strict_types=1);

namespace Vendor\Theme;

use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Vendor\Database\QueryBuilder;

final class Renderer
{
    private Environment $twig;

    public function __construct(string $project, bool $cached = false)
    {
        $loader = new FilesystemLoader($project . '/templates');
        $loader->addPath(__DIR__ . '/../templates', 'Theme');
        $loader->addPath($project . '/vendor/acme/shared/templates', 'Acme');

        $this->twig = new Environment($loader, ['cache' => $cached ? $project . '/var/cache' : false]);
        $this->twig->addTokenParser(new ThemeTokenParser());
        $this->twig->addTokenParser(new OldTokenParser());
        $this->twig->addTokenParser(new OldNodeTokenParser());
        $this->twig->addFunction(new TwigFunction('old_function', [new QueryBuilder(), 'oldThroughHelper']));
        $this->twig->addFilter(new TwigFilter('old_php', 'utf8_encode'));
    }

    public function render(string $template): void
    {
        $this->twig->render($template);
    }

    public function renderString(string $template): void
    {
        $this->twig->createTemplate($template)->render();
    }
}
