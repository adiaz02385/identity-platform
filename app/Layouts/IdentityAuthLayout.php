<?php

declare(strict_types=1);

namespace App\Layouts;

use App\Models\PlatformSetting;
use Illuminate\Http\Request;
use Illuminate\Support\ViewErrorBag;
use Lattice\Core\Attributes\AsLayout;
use Lattice\Core\Enums\PageLayout;
use Lattice\Layouts\Components\Outlet;
use Lattice\Layouts\LayoutDefinition;
use Lattice\Ui\Components\Heading;
use Lattice\Ui\Components\Icon;
use Lattice\Ui\Components\Image;
use Lattice\Ui\Components\Callouts;
use Lattice\Ui\Components\Stack;
use Lattice\Ui\Components\Text;
use Lattice\Ui\Enums\Align;
use Lattice\Ui\Enums\Gap;
use Lattice\Ui\Enums\Height;
use Lattice\Ui\Enums\Orientation;
use Lattice\Ui\Enums\Size;
use Lattice\Ui\Enums\Width;
use Lattice\Ui\PageSchema;

#[AsLayout('auth')]
class IdentityAuthLayout extends LayoutDefinition
{
    public function schema(PageSchema $schema, Request $request): PageSchema
    {
        $branding = PlatformSetting::current();
        $errorBag = $request->session()->get('errors');
        $errors = $errorBag instanceof ViewErrorBag ? $errorBag->all() : [];
        return $schema->schema([
            Stack::make('identity-auth-shell')
                ->height(Height::Screen)
                ->align(Align::Center)
                ->class('identity-auth-shell min-h-screen bg-slate-950 p-4 sm:p-8')
                ->schema([
                    Stack::make('identity-auth-frame')
                        ->direction(Orientation::Horizontal)
                        ->width(Width::Full)
                        ->align(Align::Stretch)
                        ->class('identity-auth-frame mx-auto w-full max-w-6xl overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl shadow-slate-950/20 dark:border-slate-800 dark:bg-slate-900')
                        ->schema([
                            Stack::make('identity-auth-brand')
                                ->align(Align::Start)
                                ->justify(\Lattice\Ui\Enums\Justify::Between)
                                ->class('hidden w-1/2 bg-gradient-to-br from-blue-950 via-slate-900 to-slate-950 p-12 text-white lg:flex')
                                ->schema([
                                    Stack::make('identity-auth-brand-top')->gap(Gap::Large)->schema([
                                        $branding->logoUrl()
                                            ? Image::make($branding->logoUrl())->size(72)->alt($branding->name)->previewable(false)
                                            : Icon::make((string) config('oidc-ui.brand_icon', 'logo'))->size(Size::Xl3),
                                        Heading::make($branding->name, 2)->class('text-white'),
                                        Text::make('Un acceso seguro y centralizado para las aplicaciones de tu organización.'),
                                    ]),
                                    Stack::make('identity-auth-brand-bottom')->gap(Gap::Small)->schema([
                                        Text::make('Protegemos cada acceso con controles de seguridad modernos.'),
                                        Text::make('Autenticación multifactor · Identidad corporativa'),
                                    ]),
                                ]),
                            Stack::make('identity-auth-content')
                                ->width(Width::Fill)
                                ->align(Align::Center)
                                ->justify(\Lattice\Ui\Enums\Justify::Center)
                                ->gap(Gap::Large)
                                ->class('identity-auth-content min-h-[38rem] w-full px-6 py-12 sm:px-12 lg:w-1/2')
                                ->schema([
                                    Stack::make('identity-auth-mobile-brand')->align(Align::Center)->gap(Gap::Small)->class('mb-3 lg:hidden')->schema([
                                        $branding->logoUrl()
                                            ? Image::make($branding->logoUrl())->size(56)->alt($branding->name)->previewable(false)
                                            : Icon::make((string) config('oidc-ui.brand_icon', 'logo'))->size(Size::Xl2),
                                        Text::make($branding->name),
                                    ]),
                                    Callouts::make('identity-auth-callouts'),
                                    ...($errors === [] ? [] : [
                                        Stack::make('identity-auth-errors')->gap(Gap::Small)->class('w-full rounded-xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200')->schema(
                                            array_map(static fn (string $message): Text => Text::make($message), $errors),
                                        ),
                                    ]),
                                    Outlet::make(),
                                ]),
                        ]),
                ]),
        ]);
    }
}
