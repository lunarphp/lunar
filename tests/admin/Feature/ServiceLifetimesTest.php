<?php

use Filament\Forms\Components\RichEditor;
use Filament\Schemas\Components\Component;
use Illuminate\Support\Facades\Facade;
use Livewire\Livewire;
use Lunar\Admin\Filament\Resources\CustomerResource\Pages\EditCustomer;
use Lunar\Admin\Support\Extending\EditPageExtension;
use Lunar\Admin\Support\Facades\ActivityLog;
use Lunar\Admin\Support\Facades\AttributeData;
use Lunar\Admin\Support\Facades\LunarAccessControl;
use Lunar\Admin\Support\Facades\LunarPanel;
use Lunar\Admin\Support\FieldTypes\TextField;
use Lunar\FieldTypes\Text;
use Lunar\Models\Attribute;
use Lunar\Models\Customer;
use Lunar\Models\Language;
use Lunar\Models\Order;
use Lunar\Tests\Admin\Feature\Filament\TestCase;
use Spatie\Permission\Models\Role;

uses(TestCase::class)
    ->group('lunar.panel.lifetimes');

/**
 * Octane (after each request) and queue workers (before each job) forget
 * scoped instances and facade caches. Configuration an app registers at
 * boot must survive that; per-request caches must not.
 */
function endScope(): void
{
    app()->forgetScopedInstances();
    Facade::clearResolvedInstances();
}

class LifetimeTestFieldType extends Text {}

class LifetimeTestPanelFieldType extends TextField
{
    public static function getFilamentComponent(Attribute $attribute): Component
    {
        return RichEditor::make($attribute->handle);
    }
}

it('keeps panel extensions applying after the scope ends', function () {
    $extension = new class extends EditPageExtension
    {
        public function beforeFill(array $data): array
        {
            $data['first_name'] = 'Extended';

            return $data;
        }
    };

    LunarPanel::extensions([EditCustomer::class => $extension::class]);

    endScope();

    $this->asStaff(admin: true);

    Livewire::test(EditCustomer::class, [
        'record' => Customer::factory()->create(['first_name' => 'Geoff'])->getRouteKey(),
    ])->assertFormSet(['first_name' => 'Extended']);
});

it('keeps registered attribute field types after the scope ends', function () {
    Language::factory()->create(['default' => true]);

    AttributeData::registerFieldType(LifetimeTestFieldType::class, LifetimeTestPanelFieldType::class);

    endScope();

    $attribute = Attribute::factory()->create(['type' => LifetimeTestFieldType::class]);

    expect(AttributeData::getFilamentComponent($attribute))->toBeInstanceOf(RichEditor::class);
});

it('keeps activity log renderers after the scope ends', function () {
    ActivityLog::addRender(Order::class, 'App\\ActivityLog\\CustomRenderer');

    endScope();

    expect(app('lunar-activity-log')->events[Order::morphName()])
        ->toContain('App\\ActivityLog\\CustomRenderer');
});

it('keeps admin roles but reloads roles from the database after the scope ends', function () {
    LunarPanel::useRoleAsAdmin('super-admin');
    LunarAccessControl::getRoles();

    Role::create(['name' => 'editor', 'guard_name' => LunarPanel::getPanel()->getAuthGuard()]);

    endScope();

    expect(LunarAccessControl::getAdmin()->all())->toBe(['super-admin'])
        ->and(LunarAccessControl::getRoles()->pluck('handle'))->toContain('editor');
});
