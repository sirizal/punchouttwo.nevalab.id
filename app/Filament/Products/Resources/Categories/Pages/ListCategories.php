<?php

namespace App\Filament\Products\Resources\Categories\Pages;

use App\Filament\Products\Pages\ImportCatalog;
use App\Filament\Products\Resources\Categories\CategoryResource;
use App\Models\Category;
use App\Support\CategoryHierarchy;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ListCategories extends ListRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('import')
                ->label('Import CSV')
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('gray')
                ->url(fn (): string => ImportCatalog::getUrl(['type' => 'category'])),
            Action::make('updateUnspsc')
                ->label('Update UNSPSC')
                ->icon(Heroicon::OutlinedHashtag)
                ->color('gray')
                ->modalHeading('Update UNSPSC code')
                ->modalDescription('Choose a category and enter its UNSPSC code. The code is also applied to every descendant category.')
                ->modalSubmitActionLabel('Update')
                ->schema([
                    Select::make('category_id')
                        ->label('Category')
                        ->options(fn (): array => CategoryHierarchy::options())
                        ->searchable()
                        ->required(),
                    TextInput::make('unspsc')
                        ->label('UNSPSC code')
                        ->numeric()
                        ->maxLength(12)
                        ->required()
                        ->helperText('United Nations Standard Products and Services Code'),
                ])
                ->action(function (array $data): void {
                    $category = Category::query()->findOrFail($data['category_id']);

                    $ids = $this->categoryAndDescendantIds($category);

                    $updated = Category::query()
                        ->whereIn('id', $ids)
                        ->update(['unspsc' => $data['unspsc']]);

                    Notification::make()
                        ->title('UNSPSC code updated')
                        ->body("{$updated} ".Str::plural('category', $updated).' updated.')
                        ->success()
                        ->send();
                }),
        ];
    }

    /**
     * Get the selected category ID plus all of its descendant IDs.
     *
     * @return array<int, int>
     */
    private function categoryAndDescendantIds(Category $category): array
    {
        $ids = [$category->getKey()];
        $frontier = [$category->getKey()];

        while ($frontier !== []) {
            $childIds = Category::query()
                ->whereIn('parent_id', $frontier)
                ->whereNotIn('id', $ids)
                ->pluck('id')
                ->all();

            if ($childIds === []) {
                break;
            }

            $ids = array_merge($ids, $childIds);
            $frontier = $childIds;
        }

        return $ids;
    }
}
