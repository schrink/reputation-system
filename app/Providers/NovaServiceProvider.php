<?php

namespace App\Providers;

use Aiman\NestTool\NestTool;
use App\Nova\Feedback;
use App\Nova\Partner;
use App\Nova\PendingQuestStepCompletion;
use App\Nova\RepSysFAQ;
use App\Nova\TVItem;
use App\Nova\Activity;
use App\Nova\BadgeElement;
use App\Nova\Quest;
use App\Nova\QuestActivity;
use App\Nova\QuestType;

use App\Nova\QuestActivityLog;
use App\Nova\QuestLabel;
use App\Nova\QuestStep;
use App\Nova\QuestStepCompletion;
use App\Nova\QuestUserCompletion;
use App\Nova\ReputationScoreCategory;
use App\Nova\ReputationUser;
use App\Nova\Service;
use App\Nova\App;
use App\Nova\AppCategory;
use App\Nova\Dashboards\Main;
use App\Nova\DelegationRequest;
use App\Nova\Documentation;
use App\Nova\FaucetRequest;
use App\Nova\ServiceType;
use App\Nova\Tool;
use App\Nova\ToolCategory;
use App\Nova\ToolTag;
use App\Nova\TVPlaylist;
use App\Nova\TVPlaylistItem;
use App\Nova\User;
use App\Nova\Version;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Laravel\Nova\Menu\MenuItem;
use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Nova;
use Laravel\Nova\NovaApplicationServiceProvider;


class NovaServiceProvider extends NovaApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        parent::boot();

        Nova::style('nova-custom', Vite::asset('resources/css/nova-custom.css'));

        Nova::footer(function ($request) {
            return Blade::render('
            @env(\'prod\')
              ApexFusion Admin Panel
            @endenv
        ');
        });

        Nova::mainMenu(function (Request $request) {
            return [
                MenuSection::dashboard(Main::class)->icon('chart-bar'),

                MenuSection::make('Tools', [
                    MenuItem::resource(Tool::class),
                    MenuItem::resource(ToolCategory::class),
                    MenuItem::resource(ToolTag::class),
                ])->icon('user')->collapsable()->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
                }),

                MenuSection::make('Content', [
                    MenuItem::resource(Documentation::class),
                    MenuItem::resource(Version::class),
                    MenuItem::link('Sidebar', 'resources/nova-menus/2')
                ])->icon('document-text')->collapsable()->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin() || $request->user()->hasRole('docs-editor');
                }),

                MenuSection::make('App Store', [
                    MenuItem::resource(App::class),
                    MenuItem::resource(AppCategory::class),
                    MenuItem::resource(Service::class),
                    MenuItem::resource(ServiceType::class)
                ])->icon('document-text')->collapsable()->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
                }),

                MenuSection::make('Rep System', [
                    MenuItem::resource(PendingQuestStepCompletion::class),
                    MenuItem::resource(ReputationScoreCategory::class),
                    MenuItem::resource(QuestActivity::class),
                    MenuItem::resource(Quest::class),
                    MenuItem::resource(QuestType::class),
                    MenuItem::resource(QuestStep::class),
                    MenuItem::resource(Activity::class),
                    MenuItem::resource(QuestLabel::class),
                    MenuItem::resource(QuestUserCompletion::class),
                    MenuItem::resource(QuestStepCompletion::class),
                    MenuItem::resource(BadgeElement::class),
                    MenuItem::resource(QuestActivityLog::class),
                    MenuItem::resource(ReputationUser::class),
                    MenuItem::resource(RepSysFAQ::class),
                    MenuItem::resource(Partner::class),
                ])->icon('document-text')->collapsable()->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
                }),

                MenuSection::make('TV ApexFusion', [
                    MenuItem::resource(TVItem::class),
                    MenuItem::resource(TVPlaylist::class),
                    MenuItem::resource(TVPlaylistItem::class),

                ])->icon('document-text')->collapsable()->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
                }),

                MenuSection::make('Faucet', [
                    MenuItem::resource(FaucetRequest::class),
                    MenuItem::resource(DelegationRequest::class),
                ])->icon('document-text')->collapsable()->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
                }),

                MenuSection::make('Settings', [
                    MenuItem::link('Menus', 'menus')
                ])->icon('cog')->collapsable()->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
                }),

                MenuSection::make('Admin', [
                    MenuItem::resource(User::class),
                    MenuItem::link('Backups', 'backups'),
                    MenuItem::resource(Feedback::class),
                    MenuItem::link('Roles', 'resources/roles'),
                    MenuItem::link('Permissions', 'resources/permissions')
                ])->icon('adjustments')->collapsable()->canSee(function ($request) {
                    return $request->user()->hasRole('admin') || $request->user()->isSuperAdmin();
                })
            ];
        });
    }

    /**
     * Register the Nova routes.
     *
     * @return void
     */
    protected function routes()
    {
        Nova::routes()
            ->withAuthenticationRoutes()
            ->withPasswordResetRoutes()
            ->register();
    }

    /**
     * Register the Nova gate.
     *
     * This gate determines who can access Nova in non-local environments.
     *
     * @return void
     */
    protected function gate()
    {
        Gate::define('viewNova', function ($user) {
            return $user->isSuperAdmin() || $user->hasRole('admin') || $user->hasRole('docs-editor');
        });
    }

    /**
     * Get the dashboards that should be listed in the Nova sidebar.
     *
     * @return array
     */
    protected function dashboards()
    {
        return [
            new \App\Nova\Dashboards\Main,
        ];
    }

    /**
     * Get the tools that should be listed in the Nova sidebar.
     *
     * @return array
     */
    public function tools()
    {
        return [
            \Outl1ne\MenuBuilder\MenuBuilder::make(),

            (new \Sereny\NovaPermissions\NovaPermissions())->canSee(function ($request) {
                return $request->user()->isSuperAdmin();
            }),
            (new \Spatie\BackupTool\BackupTool())->canSee(function ($request) {
                return $request->user()->isSuperAdmin();
            }),

        ];
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}
