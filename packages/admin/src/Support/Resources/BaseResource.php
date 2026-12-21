<?php

namespace Lunar\Admin\Support\Resources;

use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Database\Connection;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Lunar\Admin\Support\Concerns\CallsHooks;
use Lunar\Admin\Support\Resources\Concerns\ExtendsForms;
use Lunar\Admin\Support\Resources\Concerns\ExtendsPages;
use Lunar\Admin\Support\Resources\Concerns\ExtendsRelationManagers;
use Lunar\Admin\Support\Resources\Concerns\ExtendsSubnavigation;
use Lunar\Admin\Support\Resources\Concerns\ExtendsTables;
use Lunar\Base\Traits\Searchable;
use Lunar\FieldTypes\TranslatedText;
use Lunar\Models\Attribute;
use ReflectionClass;

class BaseResource extends Resource
{
    use CallsHooks;
    use ExtendsForms;
    use ExtendsPages;
    use ExtendsRelationManagers;
    use ExtendsSubnavigation;
    use ExtendsTables;

    protected static ?string $permission = null;

    public static function registerNavigationItems(): void
    {
        if (! static::hasPermission()) {
            return;
        }

        parent::registerNavigationItems();
    }

    public static function can(string $action, ?Model $record = null): bool
    {
        return static::hasPermission();
    }

    protected static function hasPermission(): bool
    {
        if (! static::$permission) {
            return true;
        }

        $user = Filament::auth()->user();

        return $user->can(static::$permission);
    }

    public static function getModel(): string
    {
        $class = new ReflectionClass(static::$model);

        if ($class->isInterface()) {
            return app()->get(static::$model)::class;
        }

        return parent::getModel();
    }

    /**
     * Override filament query builder
     */
    protected static function applyGlobalSearchAttributeConstraints(Builder $query, string $search): void
    {
        $scoutEnabled = config('lunar.panel.scout_enabled', false);
        $isScoutSearchable = in_array(Searchable::class, class_uses_recursive(static::getModel()));

        if (
            $scoutEnabled &&
            $isScoutSearchable
        ) {
            $ids = collect(static::getModel()::search($search)->keys())->map(
                fn ($result) => str_replace(static::getModel().'::', '', $result)
            );

            $query
                ->whereIn('id', $ids)
                ->orderBySequence($ids);
        } else {
            /** @var Connection $databaseConnection */
            $databaseConnection = $query->getConnection();

            // Filament before 4.17.5 expects a lowercased search when the search is forced case insensitive.
            // Later versions also lowercase it in the query, so lowercasing it here is harmless.
            if (static::isGlobalSearchForcedCaseInsensitive() ?? ($databaseConnection->getDriverName() === 'pgsql')) {
                $search = Str::lower($search);
            }

            foreach (explode(' ', $search) as $searchWord) {
                $query->where(function (Builder $query) use ($searchWord) {
                    $isFirst = true;

                    $searchableAttributes = static::getGloballySearchableAttributes();

                    static::mapSearchableAttributes($searchableAttributes);

                    foreach ($searchableAttributes as $attributes) {
                        static::applyGlobalSearchAttributeConstraint(
                            query: $query,
                            search: $searchWord,
                            searchAttributes: Arr::wrap($attributes),
                            isFirst: $isFirst,
                        );
                    }
                });
            }
        }
    }

    /**
     * Return map hydrated with attributes
     *
     * @return array
     */
    protected static function mapSearchableAttributes(array &$map)
    {
        $attributes = Attribute::whereAttributeType(
            static::getModel()::morphName()
        )
            ->whereSearchable(true)
            ->get();

        foreach ($attributes as $attribute) {
            if ($attribute->type == TranslatedText::class) {
                array_push($map, 'attribute_data->'.$attribute->handle.'->value');
            }
        }

        return $map;
    }
}
