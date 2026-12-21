<?php

use Lunar\Exceptions\FieldTypeException;
use Lunar\FieldTypes\ListField;
use Lunar\Tests\Core\TestCase;

uses(TestCase::class);

test('can set value', function () {
    $field = new ListField;
    $field->setValue([
        'Foo',
    ]);

    expect($field->getValue())->toEqual(['Foo']);
});

test('can set value in constructor', function () {
    $field = new ListField([
        'Foo',
    ]);

    expect($field->getValue())->toEqual(['Foo']);
});

test('check does not allow non arrays', function () {
    $this->expectException(FieldTypeException::class);

    new ListField('Not an array');
});

test('toArray returns associative array for keyed values', function () {
    $field = new ListField([
        'foo' => 'bar',
        'baz' => 'qux',
    ]);

    expect($field->toArray())->toBe([
        'foo' => 'bar',
        'baz' => 'qux',
    ]);
});

test('rejects a value that cannot be encoded and keeps the previous one', function () {
    $field = new ListField(['Cotton']);

    // One byte from a feed that is not UTF-8: 'ä' as Latin-1 encodes it.
    expect(fn () => $field->setValue(['Cotton', "Sh\xE4mpoo"]))->toThrow(JsonException::class);

    expect($field->getValue())->toBe(['Cotton']);
});
