<?php

use Livewire\Livewire;
use Lunar\Admin\Filament\Resources\AttributeGroupResource\Pages\CreateAttributeGroup;
use Lunar\Models\AttributeGroup;
use Lunar\Models\Language;
use Lunar\Tests\Admin\Feature\Filament\TestCase;

uses(TestCase::class)
    ->group('resource.attribute-group');

it('can create attribute group with translated name', function () {
    Language::factory()->create([
        'code' => 'pt',
        'default' => true,
    ]);

    Language::factory()->create([
        'code' => 'en',
        'default' => false,
    ]);

    $this->asStaff(admin: true);

    Livewire::test(CreateAttributeGroup::class)
        ->fillForm([
            'attributable_type' => 'product',
            'name' => [
                'pt' => 'SEO PT',
                'en' => 'SEO EN',
            ],
            'handle' => 'seo',
            'position' => 5,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $attributeGroup = AttributeGroup::where('handle', 'seo')->sole();

    expect($attributeGroup->translate('name', 'pt'))->toBe('SEO PT')
        ->and($attributeGroup->translate('name', 'en'))->toBe('SEO EN');
});
