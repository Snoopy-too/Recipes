<?php
declare(strict_types=1);

namespace App\Application;

use App\Domain\RecipeRepositoryInterface;

final class RecipeService
{
    private RecipeRepositoryInterface $repository;

    public function __construct(RecipeRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @return array{
     *     recipes: array<int, array<string, mixed>>,
     *     categories: array<string, array{id: string, label: string, count: int}>,
     *     tags: array<int, array{id: string, label: string, count: int}>,
     *     total: int
     * }
     */
    public function getCatalog(): array
    {
        $recipes = $this->repository->findAll();
        $categories = [];
        $tagsMap = [];

        foreach ($recipes as $recipe) {
            $catId = (string) ($recipe['category'] ?? 'uncategorized');
            $catLabel = (string) ($recipe['categoryLabel'] ?? 'Uncategorized');

            if (!isset($categories[$catId])) {
                $categories[$catId] = [
                    'id' => $catId,
                    'label' => $catLabel,
                    'count' => 0,
                ];
            }
            $categories[$catId]['count']++;

            if (isset($recipe['tags']) && is_array($recipe['tags'])) {
                foreach ($recipe['tags'] as $rawTag) {
                    if (!is_string($rawTag)) {
                        continue;
                    }
                    $label = trim($rawTag);
                    if ($label === '') {
                        continue;
                    }
                    $tagId = strtolower($label);
                    if (!isset($tagsMap[$tagId])) {
                        $tagsMap[$tagId] = [
                            'id' => $label,
                            'label' => $label,
                            'count' => 0,
                        ];
                    }
                    $tagsMap[$tagId]['count']++;
                }
            }
        }

        $tags = array_values($tagsMap);
        usort($tags, static function (array $a, array $b): int {
            if ($a['count'] !== $b['count']) {
                return $b['count'] <=> $a['count'];
            }
            return strcmp($a['label'], $b['label']);
        });

        return [
            'recipes' => $recipes,
            'categories' => $categories,
            'tags' => $tags,
            'total' => count($recipes),
        ];
    }

    public function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
