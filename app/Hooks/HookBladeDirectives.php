<?php

declare(strict_types=1);

namespace App\Hooks;

use Illuminate\View\Compilers\BladeCompiler;

/**
 * The two Blade directives modules use in their views.
 *
 * `@action('name', $arg)` runs a hook for its side effect and renders nothing.
 * `@filter('name', $value, $arg)` renders the filtered value, escaped, so a
 * listener never injects markup by accident; call Hook::filter() directly when
 * the result is meant to be HTML.
 */
final class HookBladeDirectives
{
    public function register(BladeCompiler $blade): void
    {
        $blade->directive('action', static fn (string $expression): string => $expression === ''
            ? '<?php \App\Hooks\Hook::action(); ?>'
            : '<?php \App\Hooks\Hook::action('.$expression.'); ?>');

        $blade->directive('filter', static fn (string $expression): string => $expression === ''
            ? ''
            : '<?php echo e(\App\Hooks\Hook::filter('.$expression.')); ?>');
    }
}
