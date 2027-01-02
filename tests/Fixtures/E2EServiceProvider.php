<?php

namespace Jiannius\Atom\Tests\Fixtures;

use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Jiannius\Atom\Services\Carbon;
use Jiannius\Atom\Services\JobProgress;
use Jiannius\Atom\Services\JobProgressStore;
use Livewire\Livewire;

class E2EServiceProvider extends ServiceProvider
{
    /**
     * Give the served e2e app an App\Actions\GetOptions to point remote selects at.
     */
    public function register(): void
    {
        // A remote select always POSTs to `get-options`, which resolves the host's
        // App\Actions\GetOptions first. The served e2e app has no such class, so
        // give it one for the xss page. Deliberately NOT a file under
        // tests/Fixtures/Actions: that directory is autoloaded as App\Actions in
        // the Pest process too, and the class would shadow the package's there.
        if (! class_exists('App\Actions\GetOptions', false)) {
            class_alias(XssOptions::class, 'App\Actions\GetOptions');
        }
    }

    /**
     * Wire the Livewire-backed E2E fixtures into the `testbench serve` app only —
     * they are dev scaffolding and must not reach consuming apps, so this provider
     * is registered in testbench.yaml rather than in the package's own routes.
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__, 'atom-test');

        Livewire::component('atom-e2e-select-morph', SelectMorphFixture::class);
        Livewire::component('atom-e2e-breadcrumbs', BreadcrumbsFixture::class);
        Livewire::component('atom-e2e-breadcrumbs-untrailed', BreadcrumbsUntrailedFixture::class);
        Livewire::component('atom-e2e-breadcrumbs-back', BreadcrumbsBackFixture::class);
        Livewire::component('atom-e2e-breadcrumbs-header', BreadcrumbsHeaderFixture::class);
        Livewire::component('atom-e2e-breadcrumbs-trail', BreadcrumbsTrailFixture::class);
        Livewire::component('atom-e2e-breadcrumbs-static', BreadcrumbsStaticFixture::class);
        Livewire::component('atom-e2e-sticky-selection', StickySelectionFixture::class);
        Livewire::component('atom-e2e-table-checked', TableCheckedFixture::class);
        Livewire::component('atom-e2e-table-row-href', TableRowHrefFixture::class);
        Livewire::component('atom-e2e-table-row-toggle', TableRowToggleFixture::class);
        Livewire::component('atom-e2e-table-server-slots', TableServerSlotsFixture::class);
        Livewire::component('atom-e2e-table-columns', TableColumnsFixture::class);
        Livewire::component('atom-e2e-table-totals', TableTotalsFixture::class);
        Livewire::component('atom-e2e-table-cell-morph', TableCellMorphFixture::class);
        Livewire::component('atom-e2e-pager-morph', PagerMorphFixture::class);
        Livewire::component('atom-e2e-input-morph', InputMorphFixture::class);
        Livewire::component('atom-e2e-stable-ids', StableIdsFixture::class);
        Livewire::component('atom-e2e-clearable-input', ClearableInputFixture::class);
        Livewire::component('atom-e2e-select-placeholder', SelectPlaceholderFixture::class);
        Livewire::component('atom-e2e-table-loading', TableLoadingFixture::class);
        Livewire::component('atom-e2e-table-only', TableOnlyFixture::class);
        Livewire::component('atom-e2e-input-loader', InputLoaderFixture::class);
        Livewire::component('atom-e2e-table-search-chip', TableSearchChipFixture::class);
        Livewire::component('atom-e2e-table-search-chip-live', TableSearchChipLiveFixture::class);
        Livewire::component('atom-e2e-date-range-morph', DateRangeMorphFixture::class);
        Livewire::component('atom-e2e-date-picker-time-morph', DatePickerTimeMorphFixture::class);
        Livewire::component('atom-e2e-dropdown-morph', DropdownMorphFixture::class);
        Livewire::component('atom-e2e-chart-morph', ChartMorphFixture::class);
        Livewire::component('atom-e2e-date-picker-typed', DatePickerTypedFixture::class);
        Livewire::component('atom-e2e-confirm-passphrase', ConfirmPassphraseFixture::class);
        Livewire::component('atom-e2e-confirm-prop', ConfirmPropFixture::class);
        Livewire::component('atom-e2e-menu-keys', MenuKeysFixture::class);
        Livewire::component('atom-e2e-actions', ActionsFixture::class);
        Livewire::component('atom-e2e-action-rows', ActionRowsFixture::class);
        Livewire::component('atom-e2e-action-table', ActionTableFixture::class);
        Livewire::component('atom-e2e-actions-card-panel', ActionsCardPanelFixture::class);
        Livewire::component('atom-e2e-select-sibling-sync', SelectSiblingSyncFixture::class);
        Livewire::component('atom-e2e-select-stay-open', SelectStayOpenFixture::class);
        Livewire::component('atom-e2e-modal-escape', ModalEscapeFixture::class);
        Livewire::component('atom-e2e-modal-navigate', ModalNavigateFixture::class);
        Livewire::component('atom-e2e-modal-navigate-fields', ModalNavigateFieldsFixture::class);
        Livewire::component('atom-e2e-safe-url-breadcrumbs', SafeUrlBreadcrumbsFixture::class);
        Livewire::component('atom-e2e-form-error-toast', FormErrorToastFixture::class);
        Livewire::component('atom-e2e-form-toast-bar', FormToastBarFixture::class);
        Livewire::component('atom-e2e-form-dirty', FormDirtyFixture::class);
        Livewire::component('atom-e2e-form-dirty-child', FormDirtyChildFixture::class);
        Livewire::component('atom-e2e-url-filters', UrlFiltersFixture::class);
        Livewire::component('atom-e2e-shell-actions', ShellActionsFixture::class);
        Livewire::component('atom-e2e-settings-page', SettingsPageFixture::class);
        Livewire::component('atom-e2e-account-menu', AccountMenuFixture::class);
        Livewire::component('atom-e2e-page-header-slide', PageHeaderSlideFixture::class);
        Livewire::component('atom-e2e-card-panel', CardPanelFixture::class);
        Livewire::component('atom-e2e-tiles', TilesFixture::class);
        Livewire::component('atom-e2e-table-views', TableViewsFixture::class);
        Livewire::component('atom-e2e-table-filter-bar', TableFilterBarFixture::class);
        Livewire::component('atom-e2e-timeline', TimelineFixture::class);
        Livewire::component('atom-e2e-slide-over-form', SlideOverFormFixture::class);
        Livewire::component('atom-e2e-editor-writeback', EditorWritebackFixture::class);
        Livewire::component('atom-e2e-calendar', CalendarFixture::class);
        Livewire::component('atom-e2e-calendar-parent', CalendarParentFixture::class);
        Livewire::component('atom-e2e-calendar-look', CalendarLookFixture::class);
        Livewire::component('atom-e2e-job-progress', JobProgressFixture::class);
        Livewire::component('atom-e2e-disabled-behaviour', DisabledBehaviourFixture::class);
        Livewire::component('atom-e2e-disabled-child', DisabledChildFixture::class);

        // Job progress (#115): the served app has the array cache store, which cannot carry an entry from one request to the next
        // (and the page polls), so its entries live in the file store, under one tenant.
        config(['atom.job_progress.store' => 'file']);
        JobProgress::scopeUsing(fn () => 'e2e');

        Route::middleware('web')->get('/atom/e2e/select-morph', fn () => view('atom::e2e.select-morph'));
        Route::middleware('web')->get('/atom/e2e/attr-sweep', fn () => view('atom::e2e.attr-sweep'));
        Route::middleware('web')->get('/atom/e2e/select-xss', fn () => view('atom::e2e.select-xss'));
        Route::middleware('web')->get('/atom/e2e/select-sibling-sync', fn () => view('atom::e2e.select-sibling-sync'));
        Route::middleware('web')->get('/atom/e2e/select-stay-open', fn () => view('atom::e2e.select-stay-open'));
        Route::middleware('web')->get('/atom/e2e/modal-focus', fn () => view('atom::e2e.modal-focus'));
        Route::middleware('web')->get('/atom/e2e/command-label', fn () => view('atom::e2e.command-label'));
        Route::middleware('web')->get('/atom/e2e/modal-escape', fn () => view('atom::e2e.modal-escape'));
        Route::middleware('web')->get('/atom/e2e/modal-escape-layers', fn () => view('atom::e2e.modal-escape-layers'));
        Route::middleware('web')->get('/atom/e2e/modal-close-form', fn () => view('atom::e2e.modal-close-form'));
        Route::middleware('web')->get('/atom/e2e/modal-backdrop-drag', fn () => view('atom::e2e.modal-backdrop-drag'));
        Route::middleware('web')->get('/atom/e2e/modal-navigate/{page?}', fn () => view('atom::e2e.modal-navigate'))->where('page', 'next|wired|redirect|script|task|dialogs|plain|fields|held|landing');
        Route::middleware('web')->get('/atom/e2e/select-native-reopen', fn () => view('atom::e2e.select-native-reopen'));
        Route::middleware('web')->get('/atom/e2e/input-morph', fn () => view('atom::e2e.input-morph'));
        Route::middleware('web')->get('/atom/e2e/stable-ids', fn () => view('atom::e2e.stable-ids'));
        Route::middleware('web')->get('/atom/e2e/clearable-input', fn () => view('atom::e2e.clearable-input'));
        Route::middleware('web')->get('/atom/e2e/select-placeholder', fn () => view('atom::e2e.select-placeholder'));
        Route::middleware('web')->get('/atom/e2e/date-range-morph', fn () => view('atom::e2e.date-range-morph'));
        Route::middleware('web')->get('/atom/e2e/date-picker-time-morph', fn () => view('atom::e2e.date-picker-time-morph'));
        Route::middleware('web')->get('/atom/e2e/date-picker-typed', fn () => view('atom::e2e.date-picker-typed'));
        Route::middleware('web')->get('/atom/e2e/date-picker-timezone', fn () => view('atom::e2e.date-picker-timezone'));
        Route::middleware('web')->get('/atom/e2e/dropdown-morph', fn () => view('atom::e2e.dropdown-morph'));
        Route::middleware('web')->get('/atom/e2e/chart-morph', fn () => view('atom::e2e.chart-morph'));
        Route::middleware('web')->get('/atom/e2e/dropdown-trigger', fn () => view('atom::e2e.dropdown-trigger'));
        Route::middleware('web')->get('/atom/e2e/floating-panel-height', fn () => view('atom::e2e.floating-panel-height'));
        Route::middleware('web')->get('/atom/e2e/navlist-persist', fn () => view('atom::e2e.navlist-persist'));
        Route::middleware('web')->get('/atom/e2e/sticky-selection', fn () => view('atom::e2e.sticky-selection'));
        Route::middleware('web')->get('/atom/e2e/table-checked', fn () => view('atom::e2e.table-checked'));
        Route::middleware('web')->get('/atom/e2e/table-row-href', fn () => view('atom::e2e.table-row-href'));
        Route::middleware('web')->get('/atom/e2e/table-row-toggle', fn () => view('atom::e2e.table-row-toggle'));
        Route::middleware('web')->get('/atom/e2e/table-search-width', fn () => view('atom::e2e.table-search-width'));
        Route::middleware('web')->get('/atom/e2e/table-columns', fn () => view('atom::e2e.table-columns'));
        Route::middleware('web')->get('/atom/e2e/table-columns-pair', fn () => view('atom::e2e.table-columns-pair'));
        Route::middleware('web')->get('/atom/e2e/table-column-picker', fn () => view('atom::e2e.table-column-picker'));
        Route::middleware('web')->get('/atom/e2e/table-columns-other', fn () => view('atom::e2e.table-columns-other'));
        Route::middleware('web')->get('/atom/e2e/table-server-slots', fn () => view('atom::e2e.table-server-slots'));
        Route::middleware('web')->get('/atom/e2e/table-filters-more', fn () => view('atom::e2e.table-filters-more'));
        Route::middleware('web')->get('/atom/e2e/table-filter-bar', fn () => view('atom::e2e.table-filter-bar'));
        Route::middleware('web')->get('/atom/e2e/card-panel', fn () => view('atom::e2e.card-panel'));
        Route::middleware('web')->get('/atom/e2e/tiles', fn () => view('atom::e2e.tiles'));
        Route::middleware('web')->get('/atom/e2e/table-filters-inline', fn () => view('atom::e2e.table-filters-inline'));
        Route::middleware('web')->get('/atom/e2e/table-filters-disabled', fn () => view('atom::e2e.table-filters-disabled'));
        Route::middleware('web')->get('/atom/e2e/table-loading', fn () => view('atom::e2e.table-loading'));
        Route::middleware('web')->get('/atom/e2e/table-only', fn () => view('atom::e2e.table-only'));
        Route::middleware('web')->get('/atom/e2e/table-layout', fn () => view('atom::e2e.table-layout'));
        // totals under a lines table, on the consumer's Tailwind: ?tw, ?density, ?dark=1
        Route::middleware('web')->get('/atom/e2e/table-totals', fn () => view('atom::e2e.table-totals'));
        Route::middleware('web')->get('/atom/e2e/table-totals-livewire', fn () => view('atom::e2e.table-totals-livewire'));
        Route::middleware('web')->get('/atom/e2e/table-cell-morph', fn () => view('atom::e2e.table-cell-morph'));
        Route::middleware('web')->get('/atom/e2e/pager-morph', fn () => view('atom::e2e.pager-morph'));
        // In-field loader and icons, standard height and taller, on the consumer's Tailwind: ?tw=floor|latest, ?density=compact|comfortable
        Route::middleware('web')->get('/atom/e2e/input-loader', fn () => view('atom::e2e.input-loader'));
        Route::middleware('web')->get('/atom/e2e/table-search-chip', fn () => view('atom::e2e.table-search-chip'));
        Route::middleware('web')->get('/atom/e2e/table-search-chip-live', fn () => view('atom::e2e.table-search-chip-live'));
        Route::middleware('web')->get('/atom/e2e/breadcrumbs', fn () => view('atom::e2e.breadcrumbs'));
        Route::middleware('web')->get('/atom/e2e/breadcrumbs-wrapped', fn () => view('atom::e2e.breadcrumbs-wrapped'));
        Route::middleware('web')->get('/atom/e2e/breadcrumbs-untrailed', fn () => view('atom::e2e.breadcrumbs-untrailed'));
        Route::middleware('web')->get('/atom/e2e/breadcrumbs-back', fn () => view('atom::e2e.breadcrumbs-back'));
        Route::middleware('web')->get('/atom/e2e/breadcrumbs-back/record', fn () => view('atom::e2e.breadcrumbs-back'));
        Route::middleware('web')->get('/atom/e2e/breadcrumbs-header/{page}/{detail?}', fn () => view('atom::e2e.breadcrumbs-header'))->where('page', 'old|new|plain|deep|late');
        Route::middleware('web')->get('/atom/e2e/breadcrumbs-trail/{page}', fn () => view('atom::e2e.breadcrumbs-trail'))->where('page', '[a-z-]+');
        Route::middleware('web')->get('/atom/e2e/breadcrumbs-static/{page}', fn () => view('atom::e2e.breadcrumbs-static'))->where('page', 'one|new|two|other|deep|hostile|hostile-parent|nolink|nolink-all|unlinked-mid|morph');
        Route::middleware('web')->get('/atom/e2e/url-filters', fn () => view('atom::e2e.url-filters'));
        Route::middleware('web')->get('/atom/e2e/url-filters/record', fn () => view('atom::e2e.url-filters'));
        Route::middleware('web')->get('/atom/e2e/consumer-tailwind', fn () => view('atom::e2e.consumer-tailwind'));
        Route::middleware('web')->get('/atom/e2e/tooltip-scroll', fn () => view('atom::e2e.tooltip-scroll'));
        Route::middleware('web')->get('/atom/e2e/chip-fit', fn () => view('atom::e2e.chip-fit'));
        Route::middleware('web')->get('/atom/e2e/button-label', fn () => view('atom::e2e.button-label'));
        Route::middleware('web')->get('/atom/e2e/button-tooltip', fn () => view('atom::e2e.button-tooltip'));
        Route::middleware('web')->get('/atom/e2e/copy-confirm', fn () => view('atom::e2e.copy-confirm'));
        Route::middleware('web')->get('/atom/e2e/confirm-prop', fn () => view('atom::e2e.confirm-prop'));
        Route::middleware('web')->get('/atom/e2e/menu-keys', fn () => view('atom::e2e.menu-keys'));
        Route::middleware('web')->get('/atom/e2e/menu-keys/landing', fn () => '<!doctype html><title>Landing</title><h1 data-testid="landing">Landing page</h1>');
        Route::middleware('web')->get('/atom/e2e/actions', fn () => view('atom::e2e.actions'));
        Route::middleware('web')->get('/atom/e2e/action-table', fn () => view('atom::e2e.action-table'));
        Route::middleware('web')->get('/atom/e2e/actions-card-panel', fn () => view('atom::e2e.actions-card-panel'));
        Route::middleware('web')->get('/atom/e2e/actions/landing', fn () => '<!doctype html><title>Landing</title><h1 data-testid="landing">Landing page</h1>');
        Route::middleware('web')->get('/atom/e2e/action-rows', fn () => view('atom::e2e.action-rows'));
        Route::middleware('web')->get('/atom/e2e/action-rows/landing', fn () => '<!doctype html><title>Landing</title><h1 data-testid="landing">Landing page</h1>');
        Route::middleware('web')->get('/atom/e2e/confirm-prop/landing', fn () => '<!doctype html><title>Landing</title><h1 data-testid="landing">Landing page</h1>');
        // The two shell pattern pages (resources/views/docs/patterns), on the consumer's Tailwind: ?tw=floor|latest, ?dark=1.
        // header-wide is the worst case for the bar: long labels, a count on each, a context switcher and a search field.
        foreach (['sidebar' => 'docs.patterns.app-shell-sidebar', 'header' => 'docs.patterns.app-shell-header', 'header-wide' => 'e2e.shell-header-wide', 'account' => 'e2e.shell-account', 'record' => 'docs.patterns.record-page', 'list' => 'docs.patterns.list-page', 'document' => 'docs.patterns.document-page', 'form' => 'docs.patterns.form-page', 'slide-over' => 'docs.patterns.slide-over-form'] as $shell => $pattern) {
            Route::middleware('web')->get('/atom/e2e/shell-'.$shell, function (Request $request) use ($pattern) {
                Auth::setUser(new class(['id' => 1, 'name' => 'Alex Doe', 'email' => 'alex@example.com', 'avatar' => null]) extends GenericUser {
                    public function initials(): string
                    {
                        return 'AD';
                    }
                });

                $tw = in_array($request->query('tw'), ['floor', 'latest'], true) ? $request->query('tw') : null;

                return view('atom::'.$pattern, [
                    'styles' => $tw ? ['/atom/e2e/consumer-css/'.$tw] : [],
                    'dark' => $request->query('dark') === '1',
                    // the record pattern is drawn in either shell: ?shell=header
                    'shell' => $request->query('shell'),
                ]);
            });
        }
        // V4-2c: saved views, the toolbar and the bulk bar; the three timeline kinds; a form.modal slide-over. On the consumer's Tailwind.
        Route::middleware('web')->get('/atom/e2e/save-bar-context', fn () => view('atom::e2e.save-bar-context'));
        Route::middleware('web')->get('/atom/e2e/table-wide-page', fn () => view('atom::e2e.table-wide-page'));
        Route::middleware('web')->get('/atom/e2e/table-views', fn () => view('atom::e2e.table-views'));
        Route::middleware('web')->get('/atom/e2e/timeline', fn () => view('atom::e2e.timeline'));
        Route::middleware('web')->get('/atom/e2e/form-extras', fn () => view('atom::e2e.form-extras'));
        Route::middleware('web')->get('/atom/e2e/tabs-overflow', fn () => view('atom::e2e.tabs-overflow'));
        Route::middleware('web')->get('/atom/e2e/table-toolbar-end', fn () => view('atom::e2e.table-toolbar-end'));
        Route::middleware('web')->get('/atom/e2e/slide-over-short', fn () => view('atom::e2e.slide-over-short'));
        Route::middleware('web')->get('/atom/e2e/form-modal-width', fn () => view('atom::e2e.form-modal-width'));
        Route::middleware('web')->get('/atom/e2e/timeline-wrap', fn () => view('atom::e2e.timeline-wrap'));
        Route::middleware('web')->get('/atom/e2e/slide-over-form', fn () => view('atom::e2e.slide-over-form'));
        Route::middleware('web')->get('/atom/e2e/page-width', fn () => view('atom::e2e.page-width'));
        // <atom:page.columns> in both shells: ?shell=sidebar|header, ?tw, ?rail=0, ?sticky=1, ?wide=1, ?tall=1
        Route::middleware('web')->get('/atom/e2e/page-columns', fn () => view('atom::e2e.page-columns'));
        Route::middleware('web')->get('/atom/e2e/page-header-container', fn () => view('atom::e2e.page-header-container'));
        Route::middleware('web')->get('/atom/e2e/page-header-slide', fn () => view('atom::e2e.page-header-slide'));
        // status tones, stats and the empty states, on the consumer's Tailwind: ?tw=floor|latest, ?dark=1, ?accent=#rrggbb
        Route::middleware('web')->get('/atom/e2e/page-parts', fn () => view('atom::e2e.page-parts'));
        // The sidebar shell's collapse button, over two pages that wire:navigate to each other: ?tw=floor|latest, ?crumbs=1, ?actions=1, ?dark=1
        Route::middleware('web')->get('/atom/e2e/shell-collapse/{page}', fn (Request $request, string $page) => view('atom::e2e.shell-collapse', [
            'page' => $page === 'two' ? 'two' : 'one',
            'styles' => in_array($request->query('tw'), ['floor', 'latest'], true) ? ['/atom/e2e/consumer-css/'.$request->query('tw')] : [],
        ]));
        Route::middleware('web')->get('/atom/e2e/shell-editor', fn () => view('atom::e2e.shell-editor'));
        // The settings screen (page.columns with a nav slot), a Livewire component in the sidebar shell: ?tw=floor|latest, ?section=<key>
        Route::middleware('web')->get('/atom/e2e/shell-settings', fn () => view('atom::e2e.shell-settings'));
        Route::middleware('web')->get('/atom/e2e/tokens', fn () => view('atom::e2e.tokens'));
        // The restyled controls (V4-3a), on the consumer's Tailwind: ?tw, ?density, ?dark=1, ?accent, ?section
        Route::middleware('web')->get('/atom/e2e/controls', fn () => view('atom::e2e.controls'));
        // Every form control's disabled state beside its enabled one (issue #178), on the consumer's Tailwind: ?tw, ?dark=1
        Route::middleware('web')->get('/atom/e2e/disabled-controls', fn () => view('atom::e2e.disabled-controls'));
        // One corpus case per page, to drive its gestures enabled and then disabled (tests/e2e/disabled-behaviour.spec.js): ?case=<id>, ?route=prop|form, ?off=1, ?bind=x, ?value=<json>
        Route::middleware('web')->get('/atom/e2e/disabled-behaviour', fn () => view('atom-test::disabled-behaviour-page'));
        // The restyled data display (V4-3b), on the consumer's Tailwind: ?tw, ?density, ?dark=1, ?accent, ?section
        Route::middleware('web')->get('/atom/e2e/display', fn () => view('atom::e2e.display'));
        // The restyled overlays and navigation (V4-3c), on the consumer's Tailwind: ?tw, ?density, ?dark=1, ?accent, ?section
        Route::middleware('web')->get('/atom/e2e/layers', fn () => view('atom::e2e.layers'));
        // The restyled text, editor and chart (V4-3d), on the consumer's Tailwind: ?tw, ?density, ?dark=1, ?accent, ?section
        Route::middleware('web')->get('/atom/e2e/content', fn () => view('atom::e2e.content'));
        // <atom:prose> over markdown that tries to run script, on the consumer's Tailwind: ?tw, ?dark=1
        Route::middleware('web')->get('/atom/e2e/prose', fn () => view('atom::e2e.prose'));
        // a picture for the lightbox: an SVG, so nothing is fetched from the network
        Route::get('/atom/e2e/photo.svg', fn () => response('<svg xmlns="http://www.w3.org/2000/svg" width="480" height="320" viewBox="0 0 480 320"><rect width="480" height="320" fill="#d9c9a3"/><circle cx="240" cy="140" r="70" fill="#8a6a2f"/><rect x="120" y="220" width="240" height="60" rx="30" fill="#8a6a2f"/></svg>', 200, ['Content-Type' => 'image/svg+xml']));
        Route::middleware('web')->get('/atom/e2e/editor-writeback', fn () => view('atom::e2e.editor-writeback'));
        // where EditorWritebackModel says it stored an image: a 1x1 png
        Route::get('/atom/e2e/editor-writeback/stored.png', fn () => response(base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='), 200, ['Content-Type' => 'image/png']));
        // The stylesheet tests/consumer/build.mjs compiled with a consumer's Tailwind (floor or latest), for a page
        // that opts in through <atom:html :styles>. 404 when it has not been built, so a missing build is loud.
        Route::get('/atom/e2e/consumer-css/{name}', function (string $name) {
            $file = dirname(__DIR__).'/consumer/build/'.$name.'.css';

            abort_unless(in_array($name, ['floor', 'latest'], true) && is_file($file), 404);

            return response()->file($file, ['Content-Type' => 'text/css']);
        });
        Route::middleware('web')->get('/atom/e2e/safe-url', fn () => view('atom::e2e.safe-url'));
        Route::middleware('web')->get('/atom/e2e/safe-url-breadcrumbs', fn () => view('atom::e2e.safe-url-breadcrumbs'));
        Route::middleware('web')->get('/atom/e2e/form-error-toast', fn () => view('atom::e2e.form-error-toast'));
        Route::middleware('web')->get('/atom/e2e/form-toast-bar', fn () => view('atom::e2e.form-toast-bar'));
        Route::middleware('web')->get('/atom/e2e/form-dirty', fn () => view('atom::e2e.form-dirty'));
        // The Livewire page that shows a job's progress: ?second=1 adds a second job, ?modal=1 one in a closed modal
        Route::middleware('web')->get('/atom/e2e/job-progress', fn () => view('atom::e2e.job-progress'));
        // Sets what the fixture user's entry for ?name= says, standing in for a worker: ?status=queued|running|finished|failed,
        // ?done, ?total, ?run, ?file=1 (with a file), ?errors=n; with no status it forgets the entry. Replies with what is stored.
        Route::middleware('web')->get('/atom/e2e/job-progress/state', function (Request $request) {
            Auth::setUser(new GenericUser(['id' => 7]));

            $name = 'export:'.preg_replace('/[^a-z]/', '', (string) $request->query('name', 'invoice'));
            $status = $request->query('status');

            if (! in_array($status, ['queued', 'running', 'finished', 'failed'], true)) {
                JobProgress::forget($name);

                return response()->json(['forgotten' => $name]);
            }

            JobProgressStore::write(JobProgressStore::key($name), JobProgressStore::entry((string) $request->query('run', 'run-1'), $status, array_filter([
                'done' => (int) $request->query('done', 0),
                'total' => $request->query('total') !== null ? (int) $request->query('total') : null,
                'file' => $request->boolean('file') ? '/srv/data/exports/secret-7.xlsx' : null,
                'file_name' => $request->boolean('file') ? 'journal.xlsx' : null,
                'errors' => array_map(fn ($i) => "row {$i}: no line items", range(1, (int) $request->query('errors', 0))),
                'error_count' => (int) $request->query('errors', 0),
            ], fn ($v) => $v !== null)));

            return response()->json(JobProgress::for($name));
        });
        Route::middleware('web')->get('/atom/e2e/calendar', fn () => view('atom::e2e.calendar'));
        Route::middleware('web')->get('/atom/e2e/calendar-static', fn () => view('atom::e2e.calendar-static'));
        Route::middleware('web')->get('/atom/e2e/calendar-twin', fn () => view('atom::e2e.calendar-twin'));
        Route::middleware('web')->get('/atom/e2e/calendar-look', function (Request $request) {
            // the viewer's language, for the titles written differently in it
            app()->setLocale(in_array($request->query('locale'), ['en', 'zh', 'ms'], true) ? $request->query('locale') : 'en');

            return view('atom::e2e.calendar-look');
        });
        Route::middleware('web')->get('/atom/e2e/calendar-grid', function (Request $request) {
            // the viewer's timezone and the moment it is now, so the week and day views can be looked at on a day the clocks change
            $timezone = (string) $request->query('tz', 'Asia/Kuala_Lumpur');

            Auth::setUser(new GenericUser(['id' => 1, 'timezone' => in_array($timezone, timezone_identifiers_list(), true) ? $timezone : 'Asia/Kuala_Lumpur']));
            Carbon::setTestNow(Carbon::parse((string) $request->query('now', '2026-10-09T02:30:00Z')));

            // the viewer's language, for the titles that are written differently in it
            app()->setLocale(in_array($request->query('locale'), ['en', 'zh', 'ms'], true) ? $request->query('locale') : 'en');

            return view('atom::e2e.calendar-grid');
        });
    }
}
