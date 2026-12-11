<?php

declare(strict_types=1);

namespace Futuraweb\ContaoBackendSuite\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Routing\ScopeMatcher;
use Futuraweb\ContaoBackendSuite\UserFeatures\UserFeatureRegistry;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Adds a live character counter below the pageTitle and description fields,
 * color-coded against the length Google typically shows before truncating
 * a search result title or snippet.
 */
#[AsHook('loadDataContainer')]
class PageSeoLengthAssetsInjector
{
    public function __construct(
        private readonly UserFeatureRegistry $features,
        private readonly RequestStack $requestStack,
        private readonly ScopeMatcher $scopeMatcher,
    ) {
    }

    public function __invoke(string $table): void
    {
        if ('tl_page' !== $table) {
            return;
        }

        $request = $this->requestStack->getCurrentRequest();

        // loadDataContainer('tl_page') also fires on the frontend (e.g. page
        // model lookups) and in the CLI, not just in the backend edit form -
        // without this guard the backend-only script/style end up in every
        // public page's <head> and crash there for lack of the form field.
        if (null === $request || !$this->scopeMatcher->isBackendRequest($request)) {
            return;
        }

        if (!$this->features->isEnabledForCurrentUser(UserFeatureRegistry::SEO_LENGTH)) {
            return;
        }

        $GLOBALS['TL_CSS'][] = 'bundles/contaobackendsuite/seo-length.css';
        $GLOBALS['TL_JAVASCRIPT'][] = 'bundles/contaobackendsuite/seo-length.js';
    }
}
