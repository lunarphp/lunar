<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Lunar\Facades\ModelManifest;
use Lunar\FieldTypes\Text;
use Lunar\Models\Collection;
use Lunar\Models\CollectionGroup;
use Lunar\Models\Contracts\Collection as CollectionContract;
use Lunar\Tests\Core\Stubs\Models\Collection as ExtendedCollection;
use Lunar\Tests\Core\TestCase;

uses(TestCase::class);

uses(RefreshDatabase::class);

test('can make a collection', function () {
    $collection = Collection::factory()
        ->create([
            'attribute_data' => collect([
                'name' => new Text('Red Products'),
            ]),
        ]);

    expect('Red Products')->toEqual($collection->translateAttribute('name'));
});

// Replaces the model in the test, because pull request CI only runs without
// LUNAR_TESTING_REPLACE_MODELS.
test('deleting a child keeps the tree valid when the collection model is replaced', function () {
    ModelManifest::replace(CollectionContract::class, ExtendedCollection::class);

    $group = CollectionGroup::factory()->create();
    $parent = Collection::factory()->create(['collection_group_id' => $group->id]);

    $children = collect(range(1, 4))->map(function () use ($parent, $group) {
        $child = Collection::factory()->create(['collection_group_id' => $group->id]);
        $parent->appendNode($child);

        return $child;
    });

    $child = Collection::find($children[1]->id);

    expect($child)->toBeInstanceOf(ExtendedCollection::class);

    $child->delete();

    expect(Collection::scoped(['collection_group_id' => $group->id])->countErrors())
        ->toBe(['oddness' => 0, 'duplicates' => 0, 'wrong_parent' => 0, 'missing_parent' => 0])
        ->and($parent->fresh()->children()->defaultOrder()->pluck('_lft')->all())
        ->toBe([2, 4, 6]);
});

test('appending a new collection to a parent keeps it a child when the collection model is replaced', function () {
    ModelManifest::replace(CollectionContract::class, ExtendedCollection::class);

    $group = CollectionGroup::factory()->create();
    $parent = Collection::factory()->create(['collection_group_id' => $group->id]);

    $child = Collection::factory()->make(['collection_group_id' => $group->id]);
    $child->appendToNode($parent)->save();

    expect($child->fresh()->parent_id)->toBe($parent->id)
        ->and(Collection::scoped(['collection_group_id' => $group->id])->countErrors())
        ->toBe(['oddness' => 0, 'duplicates' => 0, 'wrong_parent' => 0, 'missing_parent' => 0]);
});
